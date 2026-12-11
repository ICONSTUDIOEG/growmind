<?php
require __DIR__.'/common.php';
header('Content-Type: application/json; charset=utf-8');
function fail(int $code): void { http_response_code($code); echo '{}'; exit; }
if (!authorized()) fail(401);
try {
    // Store the SQLite database above the web site's public document root.
    $private=dirname(realpath($_SERVER['DOCUMENT_ROOT'])).'/growmind-private-'.substr(hash('sha256',__DIR__),0,12);
    if (!is_dir($private) && !@mkdir($private,0700) && !is_dir($private)) fail(503);
    $db=new PDO('sqlite:'.$private.'/missions.sqlite',null,null,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec("CREATE TABLE IF NOT EXISTS studio (id INTEGER PRIMARY KEY, revision INTEGER NOT NULL, body TEXT NOT NULL)");
    $db->exec("INSERT OR IGNORE INTO studio VALUES(1,0,'{}')");
    if ($_SERVER['REQUEST_METHOD']==='GET') {
        $row=$db->query('SELECT revision,body FROM studio WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['revision'=>(int)$row['revision'],'missions'=>json_decode($row['body'])]); exit;
    }
    if ($_SERVER['REQUEST_METHOD']!=='POST') fail(405);
    if (!hash_equals($_SESSION['csrf'],$_SERVER['HTTP_X_GROWMIND_TOKEN']??'')) fail(403);
    $raw=file_get_contents('php://input',false,null,0,8000001);
    if (strlen($raw)>8000000) fail(413);
    $data=json_decode($raw);
    if (!is_object($data)||!is_int($data->revision??null)||!is_object($data->missions??null)) fail(422);
    foreach ($data->missions as $id=>$mission) {
        if (!preg_match('/^(FREE|S0[1-8]|INTRO|M0[1-9]|M1[01])$/D',$id)||!is_object($mission)) fail(422);
        foreach ($mission as $field=>$value)
            if (!in_array($field,['objective','mechanism','child','evidence','runtime','status','notes','versions'],true)||!is_string($value)||strlen($value)>1500000) fail(422);
    }
    $update=$db->prepare('UPDATE studio SET body=?,revision=revision+1 WHERE id=1 AND revision=?');
    $update->execute([json_encode($data->missions,JSON_UNESCAPED_UNICODE),$data->revision]);
    if (!$update->rowCount()) fail(409);
    echo json_encode(['revision'=>$data->revision+1]);
} catch(Throwable $e) {error_log('GrowMind storage: '.$e->getMessage());fail(503);}
