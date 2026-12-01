<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/core.php';
date_default_timezone_set('America/Sao_Paulo');
session_start();
function check(bool $condition,string $message): void { if(!$condition) throw new RuntimeException($message); }
$dir=sys_get_temp_dir().'/pcmg-test-'.uid();
$config=['storage'=>$dir,'setup_key'=>str_repeat('x',24)];
try {
    [$s]=transaction($config,fn(&$state)=>null);
    check(count($s['topics'])===186,'Carga do edital');
    check(array_sum(weights())===70,'Peso da prova');
    check(count(array_unique(array_column($s['plan'],'week')))===12,'Semanas');
    check((new DateTimeImmutable($s['settings']['start']))->format('N')==='1','Segunda-feira inicial');
    $run=function(string $action,array $fields=[]) use($config): array {
        $_POST=$fields+['csrf'=>csrf(),'action'=>$action];
        return transaction($config,fn(&$state)=>mutate($state,$config))[0];
    };
    $s=$run('setup',['key'=>$config['setup_key'],'name'=>'Teste','password'=>'Senha de teste 123']);
    check(authenticated($s),'Login inicial');
    $s=$run('topic_flag',['id'=>'POR-1','flag'=>'theory']);
    check($s['topics']['POR-1']['next']===dayAdd(today(),1),'Revisão inicial');
    $s=$run('topic_review',['id'=>'POR-1']);
    check($s['topics']['POR-1']['next']===dayAdd(today(),7),'Revisão seguinte');
    $s=$run('log_save',['subject'=>'POR','topic'=>'POR-1','task'=>'w1-d0-1','type'=>'Misto','date'=>today(),'minutes'=>'60','total'=>'20','correct'=>'16','update_topic'=>'1','complete_task'=>'1']);
    check(stats($s['logs'])['accuracy']===80 && $s['plan']['w1-d0-1']['done'],'Sessão e vínculo');
    check(checkedTopic($s['topics']['POR-1']),'Tópico completo');
    $fields=['title'=>'Simulado','date'=>today()];foreach(weights() as $sub=>$max)$fields['score_'.$sub]=(string)$max;
    $s=$run('mock_save',$fields);
    check(array_sum(array_values($s['mocks'])[0]['scores'])===70,'Simulado');
    $s=$run('error_save',['subject'=>'POR','title'=>'Questão','note'=>'Revisar regra','topic'=>'POR-1']);
    check(count($s['errors'])===1,'Caderno de erros');
    $_POST=['csrf'=>'invalid','action'=>'plan_toggle','id'=>'w1-d0-1'];
    try{transaction($config,fn(&$state)=>mutate($state,$config));throw new RuntimeException('CSRF aceito');}catch(DomainException){}
    [$persisted]=transaction($config,fn(&$state)=>null);
    check($persisted['plan']['w1-d0-1']['done']&&count($persisted['logs'])===1,'Persistência');
    $s=$run('logout');
    check(!authenticated($s),'Logout');
    $s=$run('login',['password'=>'Senha de teste 123']);
    check(authenticated($s),'Login posterior');
    echo "Smoke test OK\n";
} finally {
    foreach(glob($dir.'/*')?:[] as $file) unlink($file);
    if(is_dir($dir))rmdir($dir);
}
