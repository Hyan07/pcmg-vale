<?php
declare(strict_types=1);
require __DIR__.'/app/core.php';
date_default_timezone_set('America/Sao_Paulo');
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
session_name('PCMGESTUDOS');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
$tabs=['dashboard'=>'Visão geral','plan'=>'Cronograma','topics'=>'Edital verticalizado','study'=>'Registrar estudo','reviews'=>'Revisões','errors'=>'Caderno de erros','mocks'=>'Simulados','reports'=>'Relatórios','settings'=>'Configurações'];
$tab=getq('tab','dashboard');if(!isset($tabs[$tab]))$tab='dashboard';
try {
    $cfg=config();
    if($_SERVER['REQUEST_METHOD']==='POST'){
        try{[$s,$message]=transaction($cfg,fn(&$state)=>mutate($state,$cfg));}
        catch(DomainException $ex){$message=$ex->getMessage();}
        $_SESSION['flash']=$message;
        $dest=post('tab','dashboard');if(!isset($tabs[$dest]))$dest='dashboard';
        $query=['tab'=>$dest];
        foreach(['week','subject','status','q'] as $k)if(getq($k)!=='')$query[$k]=getq($k);
        header('Location: ?'.http_build_query($query),true,303);exit;
    }
    [$s]=transaction($cfg,fn(&$state)=>null);
}catch(Throwable $ex){
    error_log('PCMG Estudos: '.$ex->getMessage());
    http_response_code(500);
    exit('Não foi possível abrir o sistema. Verifique a configuração e as permissões da pasta privada conforme o README.');
}
$logged=authenticated($s);
$flash=$_SESSION['flash']??'';unset($_SESSION['flash']);
if($logged && getq('export')==='json'){
    $backup=$s;unset($backup['auth'],$backup['attempts']);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="pcmg-progresso-'.today().'.json"');
    echo json_encode($backup,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);exit;
}
if($logged && getq('export')==='csv'){
    header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="pcmg-estudos-'.today().'.csv"');
    $f=fopen('php://output','w');fwrite($f,chr(239).chr(187).chr(191));
    fputcsv($f,['Data','Disciplina','Tipo','Minutos','Questões','Acertos','Tópico','Observações'],';','"','');
    foreach(ordered($s['logs']) as $l){
        $row=[$l['date'],subjectName($l['subject']),$l['type'],$l['minutes'],$l['total'],$l['correct'],$s['topics'][$l['topic']]['title']??'',$l['note']];
        $row=array_map(fn($v)=>is_string($v)&&preg_match('/^[\s]*[=+@-]|^[\t\r\n]/u',$v)?"'".$v:$v,$row);
        fputcsv($f,$row,';','"','');
    }fclose($f);exit;
}
$days=['Segunda','Terça','Quarta','Quinta','Sexta','Sábado','Domingo'];
$week=filter_var(getq('week',(string)weekNow($s)),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>12]])?:weekNow($s);
$sub=getq('subject');$status=getq('status');$search=getq('q');
$edit=getq('edit');
$due=array_filter($s['topics'],fn($t)=>$t['next']!==null && $t['next']<=today());
$pending=array_filter($s['plan'],fn($t)=>!$t['done'] && taskDate($t,$s)<today());
$todayTasks=array_filter($s['plan'],fn($t)=>!$t['done'] && taskDate($t,$s)===today());
$allStats=stats($s['logs']);
$dailyStats=stats(array_filter($s['logs'],fn($l)=>$l['date']===today()));
[$pd,$pt,$pp]=taskCounts($s);[$td,$tt,$tp]=topicCounts($s['topics']);
$icons=['dashboard'=>'◫','plan'=>'▦','topics'=>'☷','study'=>'＋','reviews'=>'↻','errors'=>'✎','mocks'=>'◎','reports'=>'▥','settings'=>'⚙'];
function taskLine(array $t,array $s,string $tab): void { ?>
<div class="task <?= $t['done']?'complete':'' ?>">
    <?=formStart('plan_toggle',$tab,$t['id'],'class="inline"')?><button class="check" aria-label="<?= $t['done']?'Desmarcar':'Concluir' ?> <?=e($t['title'])?>"><?= $t['done']?'✓':'○' ?></button></form>
    <div class="task-body"><span class="tag"><?=e($t['subject'])?></span> <small><?=e(date('d/m',strtotime(taskDate($t,$s))))?> · S<?=e($t['week'])?></small><div class="task-title"><?=e($t['title'])?></div>
    <?php if($t['topic'] && isset($s['topics'][$t['topic']])): ?><small>Vínculo: <?=e($s['topics'][$t['topic']]['title'])?></small><?php endif; ?></div>
    <a class="quiet" href="?tab=study&amp;task=<?=e($t['id'])?>">Registrar</a>
    <a class="quiet" href="?tab=plan&amp;week=<?=e($t['week'])?>&amp;edit=<?=e($t['id'])?>">Editar</a>
</div><?php }
function filterSubjects(string $sub,bool $general=true): void { ?><select name="subject" aria-label="Disciplina"><option value="">Todas as disciplinas</option><?=subjectOptions($sub,$general)?></select><?php }
function labelDate(string $d): string {return date('d/m/Y',strtotime($d));}
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>PCMG Estudos · <?=e($logged?$tabs[$tab]:'Entrar')?></title><link rel="stylesheet" href="assets/style.css"><script src="assets/app.js" defer></script></head>
<body>
<?php if(!$logged): ?>
<main class="auth"><div class="brand"><span class="logo">P</span><div><strong>PCMG Estudos</strong><small>Preparação estratégica</small></div></div>
<section class="panel auth-card"><p class="eyebrow">ÁREA PARTICULAR</p><h1><?=$s['auth']?'Bem-vindo de volta':'Configure seu acesso'?></h1><p>Planejamento, constância e evolução em um só lugar.</p>
<?php if($flash):?><div class="flash" role="status"><?=e($flash)?></div><?php endif;?>
<?php if(!$s['auth']):?>
<?=formStart('setup','dashboard')?><label>Chave privada de instalação<input name="key" type="password" required autocomplete="off"></label><label>Seu nome<input name="name" required maxlength="100" autocomplete="name"></label><label>Crie uma senha (mín. 12 caracteres)<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><button class="primary">Criar minha conta</button></form>
<p class="muted">Defina a chave de instalação no servidor. Consulte o README.</p>
<?php else: ?>
<?=formStart('login','dashboard')?><label>Senha<input type="password" name="password" required autocomplete="current-password"></label><button class="primary">Entrar</button></form>
<?php endif; ?></section></main>
<?php else: ?>
<div class="layout"><aside class="sidebar"><div class="brand"><span class="logo">P</span><div><strong>PCMG Estudos</strong><small>Investigador de Polícia I</small></div></div>
<p class="nav-label">PREPARAÇÃO</p><nav aria-label="Menu principal"><?php foreach($tabs as $k=>$title): ?><a href="?tab=<?=e($k)?>" class="<?= $tab===$k?'active':'' ?>" <?=$tab===$k?'aria-current="page"':''?>><span class="nav-icon"><?=e($icons[$k])?></span><?=e($title)?><?php if($k==='reviews' && count($due)):?><span class="nav-count"><?=count($due)?></span><?php endif;?></a><?php endforeach;?></nav>
<div class="sidebar-bottom"><small>Referência: edital 04/2024 · FGV</small><?=formStart('logout','dashboard')?><button class="quiet">Sair da conta</button></form></div></aside>
<main class="main"><header class="top"><div><p class="eyebrow">CONCURSO PCMG / PRÉ-EDITAL</p><h1><?=e($tabs[$tab])?></h1></div><div class="top-right"><span><?=e(labelDate(today()))?></span><a class="primary button" href="?tab=study">+ Registrar estudo</a></div></header>
<?php if($flash):?><div class="flash" role="status"><?=e($flash)?></div><?php endif;?>

<?php if($tab==='dashboard'): ?>
<section class="hero"><div><p class="eyebrow">SEU PLANO DE 12 SEMANAS</p><h2><?=e($s['settings']['name'])?></h2><p>Semana <?=weekNow($s)?> de 12 · <?=e($pd)?> de <?=e($pt)?> tarefas concluídas</p><?=bar($pp)?></div><div class="hero-num"><?=e($pp)?>%<small>Cronograma concluído</small></div></section>
<div class="metrics"><article><small>Edital verticalizado</small><strong><?=$tp?>%</strong><?=bar($tp)?><span><?=$td?>/<?=$tt?> tópicos com três etapas</span></article><article><small>Horas de estudo</small><strong><?=e(duration($allStats['minutes']))?></strong><span>Hoje: <?=e(duration($dailyStats['minutes']))?></span></article><article><small>Questões resolvidas</small><strong><?=$allStats['total']?></strong><span><?=$allStats['correct']?> acertos</span></article><article><small>Aproveitamento</small><strong><?=$allStats['total']?$allStats['accuracy'].'%':'—'?></strong><span>Meta: <?=$s['settings']['goal']?>%</span></article></div>
<div class="split"><section class="panel"><div class="section-head"><h2>Missões de hoje</h2><a href="?tab=plan">Cronograma →</a></div><p>Meta diária: <?=e(duration($s['settings']['daily']))?> · <?=pct($dailyStats['minutes'],$s['settings']['daily'])?>% cumprida</p><?=bar(pct($dailyStats['minutes'],$s['settings']['daily']))?>
<?php if(!$todayTasks):?><p class="empty">Nenhuma tarefa pendente para hoje. Aproveite para revisar ou antecipar conteúdos.</p><?php endif;?><?php foreach($todayTasks as $t)taskLine($t,$s,'dashboard');?>
</section><section class="panel"><div class="section-head"><h2>Atenção</h2></div><a class="alert-row" href="?tab=reviews"><span>Revisões vencidas ou de hoje</span><strong><?=count($due)?></strong></a><a class="alert-row" href="?tab=plan&amp;status=late"><span>Tarefas atrasadas</span><strong><?=count($pending)?></strong></a><a class="alert-row" href="?tab=errors"><span>Erros para revisar</span><strong><?=count(array_filter($s['errors'],fn($x)=>!$x['resolved']))?></strong></a><a class="alert-row" href="?tab=mocks"><span>Simulados registrados</span><strong><?=count($s['mocks'])?></strong></a></section></div>
<section class="panel"><div class="section-head"><h2>Progresso por disciplina</h2><a href="?tab=topics">Abrir edital →</a></div><div class="subject-grid"><?php foreach(weights() as $k=>$w):[$a,$b,$p]=topicCounts(array_filter($s['topics'],fn($t)=>$t['subject']===$k));?><a class="subject-card" href="?tab=topics&amp;subject=<?=e($k)?>"><span><?=e(subjectName($k))?></span><strong><?=$p?>%</strong><?=bar($p)?><small><?=$a?>/<?=$b?> tópicos completos · <?=$w?> questões na referência</small></a><?php endforeach;?></div></section>

<?php elseif($tab==='plan'): ?>
<section class="panel"><div class="section-head"><div><h2>Seu ciclo de estudos</h2><p>Segunda a sexta: conteúdo. Sábado: revisão e questões. Domingo: descanso.</p></div><a class="button" href="?tab=plan&amp;week=<?=$week?>&amp;edit=new">+ Tarefa</a></div>
<div class="week-grid"><?php for($i=1;$i<=12;$i++):$wt=array_filter($s['plan'],fn($t)=>$t['week']===$i);$wp=pct(count(array_filter($wt,fn($t)=>$t['done'])),count($wt));?><a class="week <?=$week===$i&&$status!=='late'?'selected':''?>" href="?tab=plan&amp;week=<?=$i?>"><small>SEM</small><strong><?=str_pad((string)$i,2,'0',STR_PAD_LEFT)?></strong><?=bar($wp)?><small><?=$wp?>%</small></a><?php endfor;?></div>
<form class="filters" method="get"><input type="hidden" name="tab" value="plan"><input type="hidden" name="week" value="<?=$week?>"><?php filterSubjects($sub);?><select name="status" aria-label="Estado"><option value="">Todas as tarefas da semana</option><option value="open" <?=$status==='open'?'selected':''?>>Pendentes da semana</option><option value="done" <?=$status==='done'?'selected':''?>>Concluídas da semana</option><option value="late" <?=$status==='late'?'selected':''?>>Atrasadas de todas as semanas</option></select><button>Filtrar</button></form></section>
<?php if($edit==='new'||isset($s['plan'][$edit])):$t=$s['plan'][$edit]??['subject'=>'POR','title'=>'','date'=>null,'topic'=>'','week'=>$week,'day'=>0];?>
<section class="panel"><h2><?=$edit==='new'?'Nova tarefa':'Editar tarefa'?></h2><?=formStart('plan_save','plan',$edit,'class="form-grid linked"')?><label>Disciplina<select name="subject"><?=subjectOptions($t['subject'])?></select></label><label>Título<input name="title" required maxlength="500" value="<?=e($t['title'])?>"></label>
<?php if($edit==='new'):?><label>Semana<select name="week"><?php for($i=1;$i<=12;$i++):?><option <?=$i===$week?'selected':''?>><?=$i?></option><?php endfor;?></select></label><label>Dia original<select name="day"><?php foreach($days as $i=>$d):?><option value="<?=$i?>"><?=e($d)?></option><?php endforeach;?></select></label><?php endif;?>
<label>Data alternativa (opcional)<input type="date" name="date" value="<?=e($t['date']??'')?>"></label><label>Tópico associado<select name="topic"><?=topicOptions($s,$t['topic'])?></select></label><div class="actions"><button class="primary">Salvar</button><a href="?tab=plan&amp;week=<?=$week?>">Cancelar</a></div></form>
<?php if($edit!=='new'):?><?=formStart('plan_delete','plan',$edit,'data-confirm="Excluir esta tarefa?"')?><button class="danger">Excluir tarefa</button></form><?php endif;?></section><?php endif;?>
<?php $items=array_filter($s['plan'],fn($t)=>($status==='late'?(!$t['done']&&taskDate($t,$s)<today()):$t['week']===$week)&&($sub===''||$t['subject']===$sub)&&($status!=='open'||!$t['done'])&&($status!=='done'||$t['done']));
if($status==='late'):?><section class="panel"><h2>Atrasadas · <?=count($items)?></h2><?php if(!$items):?><p class="empty">Tudo em dia.</p><?php endif;?><?php foreach($items as $t)taskLine($t,$s,'plan');?></section>
<?php else:foreach($days as $i=>$day):$tasks=array_filter($items,fn($t)=>$t['day']===$i);$date=dayAdd($s['settings']['start'],($week-1)*7+$i);?>
<section class="panel day-panel"><div class="section-head"><h2><?=e($day)?> <small><?=e(labelDate($date))?></small></h2><span><?=count(array_filter($tasks,fn($t)=>$t['done']))?>/<?=count($tasks)?></span></div><?php if(!$tasks):?><p class="empty"><?=$i===6?'Descanso programado.':'Nenhuma tarefa neste filtro.'?></p><?php endif;?><?php foreach($tasks as $t)taskLine($t,$s,'plan');?></section><?php endforeach;endif;?>

<?php elseif($tab==='topics'): ?>
<section class="panel"><div class="section-head"><div><h2><?=count($s['topics'])?> tópicos de referência</h2><p>Controle independente de teoria, questões e revisão. CTB integra Legislação Extravagante.</p></div><a class="button" href="?tab=topics&amp;edit=new">+ Tópico</a></div>
<form method="get" class="filters"><input type="hidden" name="tab" value="topics"><?php filterSubjects($sub,false);?><input name="q" placeholder="Buscar assunto..." value="<?=e($search)?>"><select name="status" aria-label="Estado"><option value="">Todos</option><option value="open" <?=$status==='open'?'selected':''?>>Pendentes</option><option value="done" <?=$status==='done'?'selected':''?>>Completos</option></select><button>Filtrar</button></form></section>
<?php if($edit==='new'||isset($s['topics'][$edit])):$t=$s['topics'][$edit]??['title'=>'','subject'=>'POR','note'=>''];?>
<section class="panel"><h2><?=$edit==='new'?'Novo tópico':'Editar tópico e anotações'?></h2><?=formStart('topic_save','topics',$edit,'class="form-grid"')?><label>Disciplina<select name="subject"><?=subjectOptions($t['subject'],false)?></select></label><label>Assunto<input name="title" required maxlength="500" value="<?=e($t['title'])?>"></label><label class="wide">Anotações<textarea name="note" rows="4"><?=e($t['note'])?></textarea></label><div class="actions"><button class="primary">Salvar</button><a href="?tab=topics">Cancelar</a></div></form><small>Para tópicos existentes, a disciplina é preservada para manter vínculos.</small></section><?php endif;?>
<?php foreach(weights() as $k=>$w): if($sub!==''&&$sub!==$k)continue;$group=array_filter($s['topics'],fn($t)=>$t['subject']===$k);[$a,$b,$p]=topicCounts($group);$visible=array_filter($group,fn($t)=>($search===''||stripos($t['title'],$search)!==false)&&($status!=='open'||!checkedTopic($t))&&($status!=='done'||checkedTopic($t)));if(!$visible)continue;?>
<section class="panel"><div class="section-head"><h2><?=e(subjectName($k))?> <small><?=$w?> questões</small></h2><strong><?=$p?>%</strong></div><?=bar($p)?><div class="table-wrap"><table><thead><tr><th>Assunto</th><th>Teoria</th><th>Questões</th><th>Revisão</th><th>Ações</th></tr></thead><tbody>
<?php foreach($visible as $t):?><tr><td><?=e($t['title'])?><?php if($t['next']):?><small class="block muted">Próxima revisão: <?=e(labelDate($t['next']))?></small><?php endif;?></td><?php foreach(['theory'=>'Teoria','questions'=>'Questões','review'=>'Revisão'] as $flag=>$name):?><td><?=formStart('topic_flag','topics',$t['id'],'class="inline"')?><input type="hidden" name="flag" value="<?=e($flag)?>"><button class="check <?=$t[$flag]?'marked':''?>" aria-label="<?=e($name.' '.$t['title'])?>" aria-pressed="<?=$t[$flag]?'true':'false'?>"><?=$t[$flag]?'✓':'○'?></button></form></td><?php endforeach;?><td><a href="?tab=topics&amp;subject=<?=e($k)?>&amp;edit=<?=e($t['id'])?>">Editar</a><br><a href="?tab=study&amp;topic=<?=e($t['id'])?>">Estudar</a></td></tr><?php endforeach;?></tbody></table></div></section><?php endforeach;?>

<?php elseif($tab==='study'): $presetTask=$s['plan'][getq('task')]??null;$presetTopic=$s['topics'][getq('topic')]??($presetTask?$s['topics'][$presetTask['topic']]??null:null);$chosen=$presetTask['subject']??$presetTopic['subject']??'POR';?>
<div class="split study-split"><section class="panel"><h2>Registrar sessão</h2><p>Registre tempo líquido, questões e acertos. Vincule ao edital e ao cronograma se desejar.</p>
<?=formStart('log_save','study','','class="form-grid linked" id="study-form"')?><label>Data<input name="date" type="date" max="<?=today()?>" value="<?=today()?>" required></label><label>Disciplina<select name="subject"><?=subjectOptions($chosen)?></select></label><label>Tipo<select name="type"><option>Teoria</option><option>Questões</option><option>Revisão</option><option>Misto</option></select></label><label>Minutos líquidos<input id="minutes" name="minutes" type="number" min="0" max="1440" value="0" required></label><label>Questões resolvidas<input name="total" type="number" min="0" max="10000" value="0" required></label><label>Acertos<input name="correct" type="number" min="0" max="10000" value="0" required></label><label class="wide">Tópico do edital<select name="topic"><?=topicOptions($s,$presetTopic['id']??'')?></select></label><label class="wide">Tarefa do cronograma<select name="task"><?=taskOptions($s,$presetTask['id']??'')?></select></label><label class="wide tick"><input type="checkbox" name="update_topic" value="1"> Atualizar etapas do tópico vinculado conforme o tipo e questões</label><label class="wide tick"><input type="checkbox" name="complete_task" value="1"> Marcar tarefa vinculada como concluída</label><label class="wide">Observações<textarea name="note" rows="3"></textarea></label><button class="primary">Salvar sessão</button></form></section>
<section class="panel timer"><p class="eyebrow">TEMPO LÍQUIDO</p><h2>Cronômetro</h2><div id="timer-display" class="timer-display">00:00:00</div><div class="actions"><button type="button" id="timer-start" class="primary">Iniciar</button><button type="button" id="timer-reset">Zerar</button></div><button type="button" id="timer-use" class="button">Usar minutos no registro</button><p>O cronômetro guarda o estado neste navegador. Pause durante intervalos e salve a sessão para contabilizar as horas.</p></section></div>
<section class="panel"><h2>Últimos registros</h2><?php if(!$s['logs']):?><p class="empty">Nenhuma sessão registrada.</p><?php endif;?><?php foreach(array_slice(ordered($s['logs']),0,20) as $l):?><div class="record"><div><strong><?=e(subjectName($l['subject']))?></strong><small class="block"><?=e(labelDate($l['date']))?> · <?=e($l['type'])?> · <?=e(duration($l['minutes']))?> · <?=$l['correct']?>/<?=$l['total']?> acertos</small><?php if($l['note']):?><p class="preserve"><?=e($l['note'])?></p><?php endif;?></div><?=formStart('log_delete','study',$l['id'],'data-confirm="Excluir registro?"')?><button class="danger">Excluir</button></form></div><?php endforeach;?></section>

<?php elseif($tab==='reviews'): $scheduled=array_values(array_filter($s['topics'],fn($t)=>$t['next']!==null));usort($scheduled,fn($a,$b)=>strcmp($a['next'],$b['next']));?>
<div class="metrics three"><article><small>Vencidas ou hoje</small><strong><?=count($due)?></strong></article><article><small>Agendadas</small><strong><?=count($scheduled)?></strong></article><article><small>Intervalos padrão</small><strong>1 · 7 · 30</strong><span>Dias entre etapas</span></article></div>
<section class="panel"><h2>Fila de revisões espaçadas</h2><p>A primeira revisão é agendada para o dia seguinte à teoria; depois, 7 e 30 dias após as revisões realizadas. Após a terceira etapa, repete a cada 30 dias.</p><?php if(!$scheduled):?><p class="empty">Marque teoria em um tópico para criar a fila automaticamente.</p><?php endif;?>
<?php foreach($scheduled as $t):?><div class="record review-row"><div><span class="tag"><?=e($t['subject'])?></span> <span class="<?=$t['next']<=today()?'overdue':'muted'?>"><?=e(labelDate($t['next']))?> <?=$t['next']<=today()?'· Pendente':''?></span><strong class="block"><?=e($t['title'])?></strong></div><div class="actions"><?=formStart('topic_review','reviews',$t['id'])?><button class="primary">Revisado</button></form><?=formStart('topic_due','reviews',$t['id'],'class="actions"')?><input aria-label="Nova data" type="date" name="date" value="<?=e($t['next'])?>"><button>Alterar</button></form></div></div><?php endforeach;?></section>

<?php elseif($tab==='errors'): $er=$s['errors'][$edit]??['subject'=>'POR','topic'=>'','title'=>'','note'=>''];?>
<section class="panel"><h2><?=isset($s['errors'][$edit])?'Editar aprendizado':'Adicionar ao caderno de erros'?></h2><?=formStart('error_save','errors',$edit,'class="form-grid linked"')?><label>Disciplina<select name="subject"><?=subjectOptions($er['subject'])?></select></label><label>Assunto ou identificação da questão<input name="title" required maxlength="500" value="<?=e($er['title'])?>"></label><label class="wide">Tópico relacionado<select name="topic"><?=topicOptions($s,$er['topic'])?></select></label><label class="wide">O que errei? Qual é a regra correta?<textarea name="note" required rows="4"><?=e($er['note'])?></textarea></label><button class="primary">Salvar aprendizado</button></form></section>
<section class="panel"><div class="section-head"><h2>Meus erros</h2><span><?=count($s['errors'])?> registros</span></div><form method="get" class="filters"><input type="hidden" name="tab" value="errors"><?php filterSubjects($sub);?><select name="status" aria-label="Estado"><option value="">Todos</option><option value="open" <?=$status==='open'?'selected':''?>>Pendentes</option><option value="done" <?=$status==='done'?'selected':''?>>Dominados</option></select><button>Filtrar</button></form>
<?php foreach(ordered($s['errors']) as $er):if(($sub!==''&&$er['subject']!==$sub)||($status==='open'&&$er['resolved'])||($status==='done'&&!$er['resolved']))continue;?><div class="record"><div><span class="tag"><?=e($er['subject'])?></span> <small><?=e(labelDate($er['date']))?> · <?=$er['resolved']?'Dominado':'A revisar'?></small><strong class="block"><?=e($er['title'])?></strong><p class="preserve"><?=e($er['note'])?></p></div><div class="actions"><?=formStart('error_toggle','errors',$er['id'])?><button><?=$er['resolved']?'Reabrir':'Dominei'?></button></form><a href="?tab=errors&amp;edit=<?=e($er['id'])?>">Editar</a><?=formStart('error_delete','errors',$er['id'],'data-confirm="Excluir este erro?"')?><button class="danger">Excluir</button></form></div></div><?php endforeach;?><?php if(!$s['errors']):?><p class="empty">Seu caderno está vazio.</p><?php endif;?></section>

<?php elseif($tab==='mocks'): ?>
<section class="panel"><h2>Registrar simulado completo</h2><p>Referência de 2024: 70 questões, mínimo de 35 acertos. Não equivale à classificação ou convocação.</p><?=formStart('mock_save','mocks','','class="form-grid" id="mock-form"')?><label>Nome<input name="title" required maxlength="200" placeholder="Simulado pré-edital 01"></label><label>Data<input name="date" type="date" max="<?=today()?>" value="<?=today()?>" required></label><div class="wide mock-grid"><?php foreach(weights() as $k=>$w):?><label><?=e(subjectName($k))?> (<?=$w?>)<input data-score name="score_<?=e($k)?>" type="number" min="0" max="<?=$w?>" value="0" required></label><?php endforeach;?></div><div class="wide mock-total">Resultado: <strong id="mock-total">0 / 70</strong></div><label class="wide">Observações<textarea name="note" rows="3"></textarea></label><button class="primary">Salvar resultado</button></form></section>
<section class="panel"><h2>Histórico de simulados</h2><?php if(!$s['mocks']):?><p class="empty">Nenhum simulado registrado.</p><?php endif;?><?php foreach(ordered($s['mocks']) as $m):$score=array_sum($m['scores']);?><article class="mock-card"><div class="section-head"><div><h3><?=e($m['title'])?></h3><small><?=e(labelDate($m['date']))?> · <?=$score>=35?'Atingiu o mínimo histórico':'Abaixo do mínimo histórico'?></small></div><strong class="score"><?=$score?>/70 · <?=pct($score,70)?>%</strong></div><?=bar(pct($score,70))?><details><summary>Desempenho por disciplina</summary><div class="subject-grid"><?php foreach(weights() as $k=>$w):?><div><small><?=e(subjectName($k))?></small><strong class="block"><?=$m['scores'][$k]?>/<?=$w?></strong><?=bar(pct($m['scores'][$k],$w))?></div><?php endforeach;?></div><p class="preserve"><?=e($m['note'])?></p></details><?=formStart('mock_delete','mocks',$m['id'],'data-confirm="Excluir simulado?"')?><button class="danger">Excluir</button></form></article><?php endforeach;?></section>

<?php elseif($tab==='reports'): $from=getq('from',dayAdd(today(),-29));$to=getq('to',today());if(!validDate($from))$from=dayAdd(today(),-29);if(!validDate($to))$to=today();$filtered=array_filter($s['logs'],fn($l)=>$l['date']>=$from&&$l['date']<=$to&&($sub===''||$sub===$l['subject']));$r=stats($filtered);?>
<section class="panel"><h2>Filtrar sessões de estudo</h2><form method="get" class="filters"><input type="hidden" name="tab" value="reports"><label>De<input name="from" type="date" value="<?=e($from)?>"></label><label>Até<input name="to" type="date" value="<?=e($to)?>"></label><?php filterSubjects($sub);?><button>Aplicar</button><a href="?export=csv" class="button">Exportar CSV completo</a></form></section>
<div class="metrics"><article><small>Tempo no período</small><strong><?=e(duration($r['minutes']))?></strong></article><article><small>Questões</small><strong><?=$r['total']?></strong></article><article><small>Acertos</small><strong><?=$r['correct']?></strong></article><article><small>Aproveitamento</small><strong><?=$r['total']?$r['accuracy'].'%':'—'?></strong></article></div>
<section class="panel"><h2>Últimos 7 dias (todos os registros)</h2><div class="chart"><?php for($i=6;$i>=0;$i--):$d=dayAdd(today(),-$i);$m=stats(array_filter($s['logs'],fn($l)=>$l['date']===$d))['minutes'];?><div><small><?=e(date('d/m',strtotime($d)))?></small><?=bar(pct($m,$s['settings']['daily']))?><strong><?=e(duration($m))?></strong></div><?php endfor;?></div></section>
<section class="panel"><h2>Desempenho por disciplina no período</h2><p>O CTB é agregado à legislação extravagante no peso histórico da prova. Não há estimativa de desempenho para disciplinas sem questões registradas.</p><div class="table-wrap"><table><thead><tr><th>Disciplina</th><th>Tempo</th><th>Questões</th><th>Acertos</th><th>Taxa</th><th>Questões da prova anterior</th></tr></thead><tbody><?php foreach(weights() as $k=>$w):$v=stats(array_filter($filtered,fn($l)=>$l['subject']===$k||($k==='LEX'&&$l['subject']==='CTB')));?><tr><td><?=e(subjectName($k))?></td><td><?=e(duration($v['minutes']))?></td><td><?=$v['total']?></td><td><?=$v['correct']?></td><td><?php if($v['total']):?><span class="<?=$v['accuracy']<$s['settings']['goal']?'overdue':''?>"><?=$v['accuracy']?>%</span><?=bar($v['accuracy'])?><?php else:?>—<?php endif;?></td><td><?=$w?></td></tr><?php endforeach;?></tbody></table></div></section>
<section class="panel"><h2>Sessões no período</h2><?php foreach(ordered($filtered) as $l):?><div class="record"><div><strong><?=e(subjectName($l['subject']))?> · <?=e($l['type'])?></strong><small class="block"><?=e(labelDate($l['date']))?> · <?=e(duration($l['minutes']))?> · <?=$l['correct']?>/<?=$l['total']?></small></div></div><?php endforeach;?><?php if(!$filtered):?><p class="empty">Sem dados no período.</p><?php endif;?></section>

<?php elseif($tab==='settings'): ?>
<div class="split"><section class="panel"><h2>Metas e calendário</h2><?=formStart('settings','settings','','class="form-grid"')?><label class="wide">Nome da preparação<input name="name" value="<?=e($s['settings']['name'])?>" required maxlength="100"></label><label>Início do ciclo (preferencialmente segunda-feira)<input name="start" type="date" required value="<?=e($s['settings']['start'])?>"></label><label>Meta diária em minutos<input name="daily" type="number" min="15" max="1440" required value="<?=$s['settings']['daily']?>"></label><label>Meta de acertos (%)<input name="goal" type="number" min="1" max="100" required value="<?=$s['settings']['goal']?>"></label><p class="wide muted">Alterar o início desloca as datas originais de todo o ciclo, sem apagar progresso. Datas alternativas individuais são mantidas.</p><button class="primary">Salvar configurações</button></form></section>
<section class="panel"><h2>Segurança e backup</h2><?=formStart('password','settings')?><label>Senha atual<input type="password" name="old" required autocomplete="current-password"></label><label>Nova senha<input type="password" name="password" minlength="12" maxlength="72" required autocomplete="new-password"></label><button>Alterar senha</button></form><hr><a class="button" href="?export=json">Baixar dados de progresso (JSON)</a><p>O arquivo exportado não inclui credenciais. Para backup restaurável do servidor, copie o state.json privado de forma segura.</p><a href="?export=csv">Baixar histórico CSV</a></section></div>
<section class="panel"><h2>Sobre a preparação</h2><p>Base de referência: edital 04/2024, Investigador de Polícia I, FGV. A taxonomia é uma adaptação pessoal dos materiais de preparação. O cronograma agrupa conteúdos em tarefas; uma tarefa pode incluir diversas aulas. Não representa um novo edital oficial. Revise e ajuste quando necessário.</p></section>
<?php endif;?>
<footer>PCMG Estudos · Controle pessoal de preparação · Horário de Brasília</footer>
</main></div>
<?php endif;?>
</body></html>
