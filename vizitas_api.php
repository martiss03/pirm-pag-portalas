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
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  echo json_encode(['ok' => false, 'error' => 'Blogas ID']);
  exit;
}

$stmt = db()->prepare("
  SELECT r.`id`, r.`naudotojas_id` AS pac_id, r.`specialistas_id` AS spec_id,
         r.`pradzia`, r.`pabaiga`, r.`busena`, r.`komentaras`,
         r.`apklausa_id`,
         p.`vardas` AS p_vardas, p.`pavarde` AS p_pavarde, p.`el_pastas` AS p_el,
         s.`vardas` AS s_vardas, s.`pavarde` AS s_pavarde, s.`el_pastas` AS s_el,
         sp.`pavadinimas` AS specialybe, s.`specialybe_id` AS s_spec_id
  FROM `registracija` r
  JOIN `naudotojas` p       ON p.`id` = r.`naudotojas_id`
  JOIN `naudotojas` s       ON s.`id` = r.`specialistas_id`
  LEFT JOIN `specialybe` sp ON sp.`id` = s.`specialybe_id`
  WHERE r.`id`=:id
  LIMIT 1
");
$stmt->execute([':id' => $id]);
$vis = $stmt->fetch();

if (!$vis) {
  echo json_encode(['ok' => false, 'error' => 'Vizitas nerastas']);
  exit;
}

if ($uid !== (int)$vis['pac_id'] && $uid !== (int)$vis['spec_id']) {
  echo json_encode(['ok' => false, 'error' => 'Prieiga draudžiama']);
  exit;
}

$startTS = strtotime($vis['pradzia']);
$endTS   = strtotime($vis['pabaiga']);
$durationMin = max(0, (int)round(($endTS - $startTS) / 60));
$status = trim((string)$vis['busena']);
$isSpecialist = ($uid === (int)$vis['spec_id']);
$isPending = ($status === '' || $status === '-' || mb_strtolower($status, 'UTF-8') === 'užsakyta');

$sympt = null;

if (!empty($vis['apklausa_id'])) {
  $qSym = db()->prepare("
    SELECT `simptomu_santrauka`
    FROM `apklausos_irasas`
    WHERE `id` = :id
    LIMIT 1
  ");
  $qSym->execute([':id' => $vis['apklausa_id']]);
  $row = $qSym->fetch(PDO::FETCH_ASSOC);

  if ($row && !empty($row['simptomu_santrauka'])) {
    $sympt = $row['simptomu_santrauka'];
  }
}

echo json_encode([
  'ok' => true,
  'isSpecialist' => $isSpecialist,
  'visit' => [
    'id' => (int)$vis['id'],
    'date' => date('Y-m-d', $startTS),
    'time_from' => date('H:i', $startTS),
    'time_to' => date('H:i', $endTS),
    'duration_min' => $durationMin,
    'status' => ($status === '' ? '-' : $status),
    'specialybe' => $vis['specialybe'],
    's_vardas' => $vis['s_vardas'],
    's_pavarde' => $vis['s_pavarde'],
    's_el' => $vis['s_el'],
    'p_vardas' => $vis['p_vardas'],
    'p_pavarde' => $vis['p_pavarde'],
    'p_el' => $vis['p_el'],
    'komentaras' => $vis['komentaras'] ?? null,
    'simptomai' => $sympt,
    'can_act' => ($isSpecialist && $isPending),
  ]
], JSON_UNESCAPED_UNICODE);
