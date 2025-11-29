<?php

declare(strict_types=1);
session_start();

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
  echo json_encode(['ok' => false, 'error' => 'Neautorizuota']);
  exit;
}

$DB_HOST = '';
$DB_NAME = '';
$DB_USER = '';
$DB_PASS = '';
$DSN = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

function db(): PDO
{
  static $pdo;
  global $DSN, $DB_USER, $DB_PASS;
  if (!$pdo) {
    $pdo = new PDO($DSN, $DB_USER, $DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ]);
  }
  return $pdo;
}

$uid = (int)$_SESSION['user_id'];
$regId = (int)($_POST['reg_id'] ?? 0);
$act   = $_POST['act'] ?? '';

if ($regId <= 0 || !in_array($act, ['approve', 'reject'], true)) {
  echo json_encode(['ok' => false, 'error' => 'Bloga užklausa']);
  exit;
}

$q = db()->prepare("SELECT `id`,`specialistas_id`,`busena` FROM `registracija` WHERE `id`=:id");
$q->execute([':id' => $regId]);
$row = $q->fetch();

if (!$row) {
  echo json_encode(['ok' => false, 'error' => 'Registracija nerasta']);
  exit;
}
if ((int)$row['specialistas_id'] !== $uid) {
  echo json_encode(['ok' => false, 'error' => 'Neturite teisių šiam veiksmui']);
  exit;
}

$cur = trim((string)$row['busena']);
if (mb_strtolower($cur, 'UTF-8') === 'patvirtinta' || mb_strtolower($cur, 'UTF-8') === 'atšaukta' || mb_strtolower($cur, 'UTF-8') === 'atsaukta') {
  echo json_encode(['ok' => false, 'error' => 'Šis vizitas jau apdorotas']);
  exit;
}

$new = ($act === 'approve') ? 'Patvirtinta' : 'Atšaukta';

$u = db()->prepare("UPDATE `registracija` SET `busena`=:b WHERE `id`=:id");
$u->execute([':b' => $new, ':id' => $regId]);

echo json_encode(['ok' => true, 'new_status' => $new], JSON_UNESCAPED_UNICODE);
