<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function reply(int $status, string $message): never { http_response_code($status); echo json_encode(['ok'=>$status===200,'message'=>$message], JSON_UNESCAPED_UNICODE); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(405,'Método no permitido');
// Configure an absolute private directory OUTSIDE the public document root.
$dir = getenv('RUTACERCA_PRIVATE_DIR') ?: '';
if ($dir === '' || !is_dir($dir) || !is_writable($dir)) reply(503,'Registro aún no habilitado');
$root = realpath($_SERVER['DOCUMENT_ROOT'] ?? ''); $private = realpath($dir);
if (!$root || !$private || $private === $root || str_starts_with($private, $root.DIRECTORY_SEPARATOR)) reply(503,'Almacenamiento no configurado');
if (($_SERVER['CONTENT_LENGTH'] ?? 0) > 12000) reply(413,'Solicitud demasiado grande');
if (!empty($_POST['website'])) reply(400,'Solicitud inválida');
$fields = ['role'=>40,'name'=>90,'town'=>100,'email'=>150,'phone'=>25,'message'=>500]; $data=[];
foreach ($fields as $k=>$limit) { $v=$_POST[$k] ?? ''; if (!is_string($v)) reply(400,'Datos inválidos'); $v=trim($v); if (strlen($v)>$limit*4) reply(400,'Campo demasiado largo'); $data[$k]=$v; }
if (!in_array($data['role'],['Pasajero','Transportista','Empresa o asociación','Solicitar localidad'],true) || !$data['name'] || !$data['town'] || ($_POST['consent'] ?? '') !== 'on') reply(400,'Completa los datos y el consentimiento');
if (!$data['email'] && !$data['phone']) reply(400,'Se requiere correo o teléfono');
if ($data['email'] && !filter_var($data['email'],FILTER_VALIDATE_EMAIL)) reply(400,'Correo inválido');
if ($data['phone'] && !preg_match('/^[+0-9 ()-]{6,25}$/D',$data['phone'])) reply(400,'Teléfono inválido');
$data['consent']=true; $data['created_at']=gmdate('c');
$json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
umask(0077); $file=$private.DIRECTORY_SEPARATOR.'interes.jsonl';
if (file_put_contents($file,$json.PHP_EOL,FILE_APPEND|LOCK_EX)===false) reply(500,'No se pudo registrar');
reply(200,'Solicitud recibida');
