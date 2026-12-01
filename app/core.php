<?php
declare(strict_types=1);
require_once __DIR__.'/seed.php';

function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function today(): string { return date('Y-m-d'); }
function dayAdd(string $date,int $days): string { return (new DateTimeImmutable($date))->modify(($days>=0?'+':'').$days.' days')->format('Y-m-d'); }
function validDate(string $s): bool { $d=DateTimeImmutable::createFromFormat('!Y-m-d',$s); return $d!==false && $d->format('Y-m-d')===$s; }
function post(string $key,string $default=''): string { return is_string($_POST[$key]??null)?trim($_POST[$key]):$default; }
function secret(string $key): string { return is_string($_POST[$key]??null)?$_POST[$key]:''; }
function getq(string $key,string $default=''): string { return is_string($_GET[$key]??null)?$_GET[$key]:$default; }
function number(string $key,int $min,int $max): int {
    $v=filter_var(post($key),FILTER_VALIDATE_INT);
    if($v===false || $v<$min || $v>$max) throw new DomainException('Valor inválido: '.$key);
    return $v;
}
function required(string $key,int $max=500): string {
    $v=post($key); if($v==='' || strlen($v)>$max) throw new DomainException('Preencha corretamente: '.$key);
    return $v;
}
function note(string $key='note'): string { $v=post($key); if(strlen($v)>12000) throw new DomainException('Texto muito longo.'); return $v; }
function dateField(string $key): string { $v=post($key); if(!validDate($v)) throw new DomainException('Data inválida.'); return $v; }
function uid(): string { return bin2hex(random_bytes(12)); }
function config(): array {
    $local=__DIR__.'/config.local.php';
    $settings=is_file($local)?require $local:[];
    if(!is_array($settings)) throw new RuntimeException('Configuração inválida.');
    return $settings+['setup_key'=>getenv('PCMG_SETUP_KEY')?:'', 'storage'=>getenv('PCMG_STORAGE')?:dirname(__DIR__,2).'/pcmg-estudos-data'];
}
function initialState(): array {
    return ['version'=>1,'auth'=>null,'attempts'=>[], 'settings'=>['start'=>(new DateTimeImmutable('monday this week'))->format('Y-m-d'),'daily'=>240,'goal'=>80,'name'=>'Minha preparação'], 'topics'=>initialTopics(),'plan'=>initialPlan(),'logs'=>[],'errors'=>[],'mocks'=>[]];
}
function storage(array $config): string {
    $path=(string)$config['storage'];
    if($path==='' || $path[0]!==DIRECTORY_SEPARATOR) throw new RuntimeException('Use um caminho de armazenamento absoluto.');
    // Verifica a árvore existente antes de criar diretórios.
    $parent=$path;
    while(!file_exists($parent) && dirname($parent)!==$parent) $parent=dirname($parent);
    $resolved=realpath($parent);
    $doc=realpath($_SERVER['DOCUMENT_ROOT']??dirname(__DIR__));
    $app=realpath(dirname(__DIR__));
    if(!$resolved || !$app) throw new RuntimeException('Caminho privado inválido.');
    foreach([$doc,$app] as $root){
        if($root && ($resolved===$root || str_starts_with($resolved,$root.DIRECTORY_SEPARATOR))) throw new RuntimeException('Armazenamento deve ficar fora da pasta pública.');
    }
    if(!is_dir($path) && !mkdir($path,0700,true) && !is_dir($path)) throw new RuntimeException('Não foi possível criar armazenamento.');
    $actual=realpath($path);
    foreach([$doc,$app] as $root){
        if($root && ($actual===$root || str_starts_with((string)$actual,$root.DIRECTORY_SEPARATOR))) throw new RuntimeException('Armazenamento público não permitido.');
    }
    return (string)$actual;
}
function saveState(string $dir,array $state): void {
    $json=json_encode($state,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);
    $tmp=tempnam($dir,'state-');
    if($tmp===false) throw new RuntimeException('Falha ao criar arquivo temporário.');
    try {
        chmod($tmp,0600);
        if(file_put_contents($tmp,$json)!==strlen($json) || !rename($tmp,$dir.'/state.json')) throw new RuntimeException('Falha ao salvar.');
    } finally { if(is_file($tmp)) unlink($tmp); }
}
function transaction(array $config,callable $callback): array {
    $dir=storage($config);
    $lock=fopen($dir.'/state.lock','c');
    if(!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException('Falha de bloqueio.');
    try{
        $file=$dir.'/state.json';
        $new=!is_file($file);
        $state=$new?initialState():json_decode((string)file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
        if(!is_array($state) || ($state['version']??null)!==1) throw new RuntimeException('Dados incompatíveis.');
        $before=$state;
        $result=$callback($state);
        if($new || $state!==$before) saveState($dir,$state);
        return [$state,$result];
    }finally{flock($lock,LOCK_UN);fclose($lock);}
}
function csrf(): string { return $_SESSION['csrf']??=bin2hex(random_bytes(32)); }
function token(): string { return '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function authenticated(array $s): bool { return isset($s['auth']['id'],$_SESSION['owner']) && hash_equals($s['auth']['id'],(string)$_SESSION['owner']); }
function enter(array $auth): void { session_regenerate_id(true); $_SESSION=['owner'=>$auth['id'],'csrf'=>bin2hex(random_bytes(32))]; }
function taskDate(array $task,array $s): string { return $task['date']?:dayAdd($s['settings']['start'],($task['week']-1)*7+$task['day']); }
function checkedTopic(array $t): bool { return $t['theory'] && $t['questions'] && $t['review']; }
function pct(int|float $n,int|float $d): int { return $d>0?(int)round(100*$n/$d):0; }
function stats(array $logs): array {
    $m=$q=$c=0;
    foreach($logs as $l){$m+=$l['minutes'];$q+=$l['total'];$c+=$l['correct'];}
    return ['minutes'=>$m,'total'=>$q,'correct'=>$c,'accuracy'=>pct($c,$q)];
}
function reviewTopic(array &$t): void {
    $t['review']=true;
    $t['stage']=min(3,$t['stage']+1);
    $t['next']=dayAdd(today(),$t['stage']===1?7:30);
}
function markTopic(array &$t,string $flag,bool $value): void {
    $t[$flag]=$value;
    if($flag==='theory'){
        if($value && !$t['next']){$t['stage']=0;$t['next']=dayAdd(today(),1);}
        if(!$value){$t['next']=null;$t['stage']=0;}
    }
}
function subjectField(string $key='subject'): string {
    $v=post($key);if(!isset(subjects()[$v])) throw new DomainException('Disciplina inválida.');return $v;
}
function topicField(array $s,string $subject): string {
    $v=post('topic');
    if($v!=='' && (!isset($s['topics'][$v]) || $s['topics'][$v]['subject']!==($subject==='CTB'?'LEX':$subject))) throw new DomainException('Selecione um tópico da disciplina.');
    return $v;
}
function mutate(array &$s,array $config): string {
    if(!hash_equals(csrf(),post('csrf'))) throw new DomainException('Sessão expirada. Recarregue a página.');
    $action=post('action');
    if($action==='setup'){
        if($s['auth']!==null) throw new DomainException('Conta já configurada.');
        $key=(string)$config['setup_key'];
        if(strlen($key)<16 || !hash_equals($key,secret('key'))) throw new DomainException('Chave de instalação inválida ou não configurada.');
        $pass=secret('password');
        if(strlen($pass)<12 || strlen($pass)>72) throw new DomainException('Use senha de 12 a 72 bytes.');
        $s['auth']=['id'=>uid(),'name'=>required('name',100),'password'=>password_hash($pass,PASSWORD_DEFAULT)];
        $s['settings']['name']=$s['auth']['name'];
        enter($s['auth']);
        return 'Conta criada com segurança.';
    }
    if($action==='login'){
        if(!$s['auth']) throw new DomainException('Configure a conta primeiro.');
        $now=time();$ip=hash('sha256',$_SERVER['REMOTE_ADDR']??'local');
        foreach($s['attempts'] as $k=>$a) if($a['until']<$now) unset($s['attempts'][$k]);
        $a=$s['attempts'][$ip]??['count'=>0,'until'=>$now+900];
        if($a['count']>=8) return 'Muitas tentativas. Aguarde 15 minutos.';
        if(!password_verify(secret('password'),$s['auth']['password'])){
            $a['count']++;$s['attempts'][$ip]=$a;return 'Senha incorreta.';
        }
        unset($s['attempts'][$ip]);enter($s['auth']);return 'Bem-vindo à preparação.';
    }
    if(!authenticated($s)) throw new DomainException('Entre na sua conta.');
    $id=post('id');
    switch($action){
        case 'logout': $_SESSION=[];session_regenerate_id(true);return 'Sessão encerrada.';
        case 'settings':
            $start=dateField('start');if((new DateTimeImmutable($start))->format('N')!=='1') throw new DomainException('Escolha uma segunda-feira como início do ciclo.');
            $s['settings']=['name'=>required('name',100),'start'=>$start,'daily'=>number('daily',15,1440),'goal'=>number('goal',1,100)];
            return 'Metas atualizadas.';
        case 'password':
            if(!password_verify(secret('old'),$s['auth']['password'])) throw new DomainException('Senha atual incorreta.');
            $p=secret('password');if(strlen($p)<12 || strlen($p)>72) throw new DomainException('Use senha de 12 a 72 bytes.');
            $s['auth']['password']=password_hash($p,PASSWORD_DEFAULT);$s['auth']['id']=uid();enter($s['auth']);return 'Senha alterada.';
        case 'plan_toggle':
            if(!isset($s['plan'][$id])) throw new DomainException('Tarefa não encontrada.');
            $s['plan'][$id]['done']=!$s['plan'][$id]['done'];return 'Cronograma atualizado.';
        case 'plan_save':
            $subject=subjectField();$topic=topicField($s,$subject);
            $new=['subject'=>$subject,'title'=>required('title',500),'date'=>post('date')===''?null:dateField('date'),'topic'=>$topic];
            if(isset($s['plan'][$id])){$s['plan'][$id]=array_replace($s['plan'][$id],$new);}
            else {
                $id=uid();$new+=['id'=>$id,'week'=>number('week',1,12),'day'=>number('day',0,6),'kind'=>'personalizada','done'=>false];
                $s['plan'][$id]=$new;
            }
            return 'Tarefa salva.';
        case 'plan_delete':
            if(!isset($s['plan'][$id])) throw new DomainException('Tarefa não encontrada.');
            unset($s['plan'][$id]);return 'Tarefa removida.';
        case 'topic_flag':
            $flag=post('flag');
            if(!isset($s['topics'][$id]) || !in_array($flag,['theory','questions','review'],true)) throw new DomainException('Tópico inválido.');
            markTopic($s['topics'][$id],$flag,!$s['topics'][$id][$flag]);return 'Edital atualizado.';
        case 'topic_review':
            if(!isset($s['topics'][$id])) throw new DomainException('Tópico inválido.');
            reviewTopic($s['topics'][$id]);return 'Revisão registrada; próxima data calculada.';
        case 'topic_save':
            $title=required('title',500);$n=note();$sub=subjectField();
            if(isset($s['topics'][$id])){
                $s['topics'][$id]['title']=$title;$s['topics'][$id]['note']=$n;
            }else{
                if($sub==='GER'||$sub==='CTB') throw new DomainException('Use Legislação Extravagante para tópicos do CTB.');
                $id=uid();$s['topics'][$id]=['id'=>$id,'subject'=>$sub,'title'=>$title,'theory'=>false,'questions'=>false,'review'=>false,'next'=>null,'stage'=>0,'note'=>$n];
            }
            return 'Tópico salvo.';
        case 'topic_due':
            if(!isset($s['topics'][$id])) throw new DomainException('Tópico inválido.');
            $s['topics'][$id]['next']=post('date')===''?null:dateField('date');return 'Data de revisão atualizada.';
        case 'log_save':
            $subject=subjectField();$total=number('total',0,10000);$correct=number('correct',0,$total);$minutes=number('minutes',0,1440);
            if($minutes===0 && $total===0) throw new DomainException('Informe tempo ou questões.');
            $date=dateField('date');if($date>today()) throw new DomainException('Não registre estudo futuro.');
            $topic=topicField($s,$subject);$task=post('task');
            if($task!=='' && (!isset($s['plan'][$task]) || $s['plan'][$task]['subject']!==$subject)) throw new DomainException('Tarefa incompatível com a disciplina.');
            $type=post('type');if(!in_array($type,['Teoria','Questões','Revisão','Misto'],true)) throw new DomainException('Tipo inválido.');
            $n=note();
            $id=uid();$s['logs'][$id]=compact('id','subject','date','minutes','total','correct','topic','task','type')+['note'=>$n];
            if($topic!=='' && post('update_topic')==='1'){
                if($type==='Teoria'||$type==='Misto') markTopic($s['topics'][$topic],'theory',true);
                if($total>0) markTopic($s['topics'][$topic],'questions',true);
                if($type==='Revisão') reviewTopic($s['topics'][$topic]);
            }
            if($task!=='' && post('complete_task')==='1') $s['plan'][$task]['done']=true;
            return 'Estudo registrado.';
        case 'log_delete':
            if(!isset($s['logs'][$id])) throw new DomainException('Registro não encontrado.');
            unset($s['logs'][$id]);return 'Registro excluído. Marcações de edital e cronograma permanecem.';
        case 'error_save':
            $subject=subjectField();$topic=topicField($s,$subject);$title=required('title',500);$n=note();
            if($n==='') throw new DomainException('Escreva a correção ou aprendizado.');
            $id=isset($s['errors'][$id])?$id:uid();
            $s['errors'][$id]=['id'=>$id,'subject'=>$subject,'topic'=>$topic,'title'=>$title,'note'=>$n,'date'=>$s['errors'][$id]['date']??today(),'resolved'=>$s['errors'][$id]['resolved']??false];
            return 'Erro salvo.';
        case 'error_toggle':
            if(!isset($s['errors'][$id])) throw new DomainException('Erro não encontrado.');
            $s['errors'][$id]['resolved']=!$s['errors'][$id]['resolved'];return 'Caderno atualizado.';
        case 'error_delete':
            if(!isset($s['errors'][$id])) throw new DomainException('Erro não encontrado.');
            unset($s['errors'][$id]);return 'Erro removido.';
        case 'mock_save':
            $date=dateField('date');if($date>today()) throw new DomainException('Data futura inválida.');
            $scores=[];foreach(weights() as $sub=>$w) $scores[$sub]=number('score_'.$sub,0,$w);
            $id=uid();$s['mocks'][$id]=['id'=>$id,'title'=>required('title',200),'date'=>$date,'scores'=>$scores,'note'=>note()];
            return 'Simulado registrado.';
        case 'mock_delete':
            if(!isset($s['mocks'][$id])) throw new DomainException('Simulado não encontrado.');
            unset($s['mocks'][$id]);return 'Simulado removido.';
        default: throw new DomainException('Ação desconhecida.');
    }
}
function taskCounts(array $s): array {
    $total=count($s['plan']);$done=count(array_filter($s['plan'],fn($t)=>$t['done']));
    return [$done,$total,pct($done,$total)];
}
function topicCounts(array $topics): array {
    $done=count(array_filter($topics,'checkedTopic'));$marks=0;
    foreach($topics as $t) $marks+=(int)$t['theory']+(int)$t['questions']+(int)$t['review'];
    return [$done,count($topics),pct($marks,count($topics)*3)];
}
function weekNow(array $s): int { return max(1,min(12,(int)floor((new DateTimeImmutable($s['settings']['start']))->diff(new DateTimeImmutable(today()))->format('%r%a')/7)+1)); }
function duration(int $m): string { return intdiv($m,60).'h '.str_pad((string)($m%60),2,'0',STR_PAD_LEFT).'m'; }
function subjectName(string $sub): string {return subjects()[$sub]??$sub;}
function formStart(string $action,string $tab,string $id='',string $extra=''): string {
    return '<form method="post" '.$extra.'>'.token().'<input type="hidden" name="action" value="'.e($action).'"><input type="hidden" name="tab" value="'.e($tab).'"><input type="hidden" name="id" value="'.e($id).'">';
}
function subjectOptions(string $selected='',bool $general=true): string {
    $out='';foreach(subjects() as $code=>$name){if(!$general && in_array($code,['GER','CTB'],true)) continue;$out.='<option value="'.e($code).'"'.($selected===$code?' selected':'').'>'.e($name).'</option>';}return $out;
}
function topicOptions(array $s,string $selected=''): string {
    $out='<option value="">Sem vínculo</option>';foreach($s['topics'] as $id=>$t) $out.='<option data-subject="'.e($t['subject']).'" value="'.e($id).'"'.($selected===$id?' selected':'').'>'.e($t['subject'].' · '.$t['title']).'</option>';return $out;
}
function taskOptions(array $s,string $selected=''): string {
    $out='<option value="">Sem vínculo</option>';foreach($s['plan'] as $id=>$t) $out.='<option data-subject="'.e($t['subject']).'" value="'.e($id).'"'.($selected===$id?' selected':'').'>'.e('S'.$t['week'].' · '.$t['title']).'</option>';return $out;
}
function bar(int $p): string {return '<progress value="'.max(0,min(100,$p)).'" max="100" aria-label="Progresso '.e($p).'%"></progress>';}
function ordered(array $rows): array {usort($rows,fn($a,$b)=>strcmp($b['date'],$a['date']));return $rows;}
