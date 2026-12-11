<?php
require __DIR__.'/common.php';
if (!authorized()){http_response_code(401);exit;}
session_write_close();
$types=json_decode('{"governor": "image/png", "strategist": "image/png", "instructor": "image/png", "aelos": "image/png", "youssef": "image/png", "malak": "image/png", "governorbook": "application/pdf", "strategistbook": "application/pdf", "instructorbook": "application/pdf", "aelosbook": "application/pdf", "master": "application/pdf", "script": "application/pdf", "guide": "text/plain"}',true);
$id=$_GET['id']??'';
if(!is_string($id)||!isset($types[$id])){http_response_code(404);exit;}
header('Content-Type: '.$types[$id].($id==='guide'?'; charset=utf-8':''));
if(!is_file(__DIR__.'/assets/'.$id.'.php')){http_response_code(404);exit;}
$handle=fopen(__DIR__.'/assets/'.$id.'.php','rb');
fgets($handle);
fpassthru($handle);
