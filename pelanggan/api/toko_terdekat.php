<?php
session_start(); require_once __DIR__.'/../../config/database.php';
header('Content-Type: application/json; charset=utf-8');
if(!isset($_SESSION['user_id'])||$_SESSION['role']!=='pelanggan'){http_response_code(401);echo json_encode(['ok'=>false,'message'=>'Unauthorized']);exit;}
$lat=filter_input(INPUT_GET,'lat',FILTER_VALIDATE_FLOAT);$lng=filter_input(INPUT_GET,'lng',FILTER_VALIDATE_FLOAT);
if($lat===false||$lng===false||$lat===null||$lng===null||$lat<-90||$lat>90||$lng<-180||$lng>180){http_response_code(422);echo json_encode(['ok'=>false,'message'=>'Koordinat tidak valid']);exit;}
$sql="SELECT t.toko_id,t.nama_toko,t.latitude,t.longitude,ROUND(ST_Distance_Sphere(t.lokasi,POINT(?,?))/1000,2) AS jarak_km FROM tokos t WHERE t.lokasi IS NOT NULL ORDER BY jarak_km ASC";
$stmt=mysqli_prepare($conn,$sql);mysqli_stmt_bind_param($stmt,'dd',$lng,$lat);mysqli_stmt_execute($stmt);$res=mysqli_stmt_get_result($stmt);$data=[];while($r=mysqli_fetch_assoc($res))$data[]=$r;mysqli_stmt_close($stmt);echo json_encode(['ok'=>true,'data'=>$data],JSON_UNESCAPED_UNICODE);
