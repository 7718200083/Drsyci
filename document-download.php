<?php
session_start();
require_once __DIR__.'/config/database.php';
if(($_SESSION['role']??null)!=='admin'){
    http_response_code(403);
    exit('Access denied.');
}
$documentId=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
if(!$documentId||$documentId<1){
    http_response_code(400);
    exit('Invalid document request.');
}
$pdo=database();
if(!$pdo){
    http_response_code(503);
    exit('Document storage is unavailable.');
}
$stmt=$pdo->prepare("SELECT stored_name,original_name,mime_type FROM center_documents WHERE id=?");
$stmt->execute([$documentId]);
$document=$stmt->fetch();
if(!$document||!preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/',$document['stored_name'])){
    http_response_code(404);
    exit('Document not found.');
}
$mimeTypes=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
if(!isset($mimeTypes[$document['mime_type']])||!str_ends_with($document['stored_name'],'.'.$mimeTypes[$document['mime_type']])){
    http_response_code(404);
    exit('Document not found.');
}
$filePath=dirname(__DIR__,2).DIRECTORY_SEPARATOR.'university_private'.DIRECTORY_SEPARATOR.
    'center-documents'.DIRECTORY_SEPARATOR.$document['stored_name'];
if(!is_file($filePath)||!is_readable($filePath)){
    http_response_code(404);
    exit('Document file not found.');
}
$safeName=trim(str_replace(["\r","\n"],'',$document['original_name']));
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="center-document"; filename*=UTF-8\'\''.rawurlencode($safeName));
header('Content-Length: '.filesize($filePath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');
readfile($filePath);
