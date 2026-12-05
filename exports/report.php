<?php
session_start();
require_once dirname(__DIR__).'/config/database.php';
if(($_SESSION['role']??null)!=='admin'){
    http_response_code(403);
    exit('Access denied.');
}
$type=$_GET['type']??'';
$start=$_GET['start']??'';
$end=$_GET['end']??'';
$validDate=static function($value){
    if(!is_string($value)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$value))return false;
    $date=DateTime::createFromFormat('!Y-m-d',$value);
    return $date&&$date->format('Y-m-d')===$value;
};
if(!in_array($type,['admissions','fees'],true)||!$validDate($start)||!$validDate($end)||$start>$end){
    http_response_code(400);
    exit('Invalid report request.');
}
$pdo=database();
if(!$pdo){
    http_response_code(503);
    exit('Report database is unavailable.');
}
if($type==='admissions'){
    $stmt=$pdo->prepare(
        "SELECT a.admission_date,a.approval_status,s.reg_no,s.name AS student_name,
         c.name AS center_name,a.fee_paid
         FROM admissions a JOIN students s ON s.id=a.student_id
         LEFT JOIN centers c ON c.id=a.center_id
         WHERE a.admission_date BETWEEN ? AND ?
         ORDER BY a.admission_date DESC,a.id DESC"
    );
    $stmt->execute([$start,$end]);
    $header=['Admission Date','Status','Registration No.','Student','Center','Admission Fee'];
}else{
    $stmt=$pdo->prepare(
        "SELECT f.paid_at,f.receipt_no,s.reg_no,s.name AS student_name,
         c.name AS center_name,f.amount,f.discount,f.fine,f.mode,f.txn_id
         FROM fee_payments f JOIN students s ON s.id=f.student_id
         LEFT JOIN centers c ON c.id=f.center_id
         WHERE f.status='paid' AND f.paid_at>=? AND f.paid_at<DATE_ADD(?,INTERVAL 1 DAY)
         ORDER BY f.paid_at DESC,f.id DESC"
    );
    $stmt->execute([$start,$end]);
    $header=['Paid At','Receipt No.','Registration No.','Student','Center','Amount','Discount','Fine','Net Collected','Mode','Transaction ID'];
}
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="ums-'.$type.'-'.$start.'-to-'.$end.'.csv"');
header('Cache-Control: no-store, private');
$output=fopen('php://output','w');
fwrite($output,"\xEF\xBB\xBF");
$writeRow=static function($row)use($output){
    $safe=array_map(static function($value){
        if(!is_string($value))return $value;
        if($value!==''&&!is_numeric($value)&&preg_match('/^[\s]*[=+\-@\t\r]/',$value))return "'".$value;
        return $value;
    },$row);
    fputcsv($output,$safe,',','"','\\');
};
$writeRow($header);
while($row=$stmt->fetch(PDO::FETCH_ASSOC)){
    if($type==='admissions'){
        $writeRow([$row['admission_date'],$row['approval_status'],$row['reg_no'],$row['student_name'],$row['center_name'],$row['fee_paid']]);
    }else{
        $net=(float)$row['amount']-(float)$row['discount']+(float)$row['fine'];
        $writeRow([$row['paid_at'],$row['receipt_no'],$row['reg_no'],$row['student_name'],$row['center_name'],$row['amount'],$row['discount'],$row['fine'],number_format($net,2,'.',''),$row['mode'],$row['txn_id']]);
    }
}
fclose($output);
