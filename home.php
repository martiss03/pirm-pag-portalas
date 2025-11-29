<?php

declare(strict_types=1);
session_start();

if (empty($_SESSION['user_id'])) {
  header('Location: index.php');
  exit;
}

$DB_HOST = '';
$DB_NAME = '';
$DB_USER = '';
$DB_PASS = '';
$DSN = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

$uid = (int)$_SESSION['user_id'];
$flash = ['ok' => null, 'err' => null];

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
function h(string $s): string
{
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
function normalize_status(string $s): string
{
  $t = mb_strtolower(trim($s), 'UTF-8');
  if ($t === 'atsaukta' || $t === 'atšaukta') return 'Atšaukta';
  if ($t === 'patvirtinta') return 'Patvirtinta';
  if ($t === 'užsakyta' || $t === 'uzsakyta' || $t === '-' || $t === '') return 'Užsakyta';
  return $s !== '' ? $s : '-';
}


/* Profilio info */
$meStmt = db()->prepare("
  SELECT `vardas`,`pavarde`,`el_pastas`,`telefono_numeris`,`specialybe_id`
  FROM `naudotojas` WHERE `id`=:id
");
$meStmt->execute([':id' => $uid]);
$me = $meStmt->fetch() ?: ['vardas' => '', 'pavarde' => '', 'el_pastas' => '', 'telefono_numeris' => '', 'specialybe_id' => null];

$isSpecialist = is_numeric($me['specialybe_id'] ?? null);

/* pirmines pagalbos formos pateikimas */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'apklausa') {
  $temperatura       = trim($_POST['temperatura'] ?? '');
  $pakiles_spaudimas = isset($_POST['pakiles_spaudimas']) ? 1 : 0;
  $prakaitavimas     = isset($_POST['prakaitavimas']) ? 1 : 0;
  $skauda_akis       = isset($_POST['skauda_akis']) ? 1 : 0;
  $skauda_pilva      = isset($_POST['skauda_pilva']) ? 1 : 0;
  $svaigsta_galva    = isset($_POST['svaigsta_galva']) ? 1 : 0;
  $skauda_gerkle     = isset($_POST['skauda_gerkle']) ? 1 : 0;
  $simptomu_santrauka = trim($_POST['simptomu_santrauka'] ?? '');
  $rekomenduojama_specialybe_id = (int)($_POST['rekomenduojama_specialybe_id'] ?? 0);

  $errors = [];
  if ($temperatura !== '' && !preg_match('/^\d{2}(\.\d)?$/', str_replace(',', '.', $temperatura))) {
    $errors[] = 'Temperatūra turi būti pvz. 36.6';
  }

  try {
    $pdo = db();
    if ($errors) {
      $flash['err'] = implode(' ', $errors);
    } else {
      $temp = ($temperatura === '' ? null : (float)str_replace(',', '.', $temperatura));
      $stmt = $pdo->prepare("
        INSERT INTO `apklausos_irasas`
          (`naudotojas_id`,`temperatura`,`pakiles_spaudimas`,`prakaitavimas`,
           `skauda_akis`,`skauda_pilva`,`svaigsta_galva`,`skauda_gerkle`,
           `rekomenduojama_specialybe_id`,`simptomu_santrauka`)
        VALUES (:uid,:t,:ps,:pr,:ak,:pi,:sv,:ge,:rid,:ss)
      ");
      $stmt->execute([
        ':uid' => $uid,
        ':t'   => $temp,
        ':ps'  => $pakiles_spaudimas,
        ':pr'  => $prakaitavimas,
        ':ak'  => $skauda_akis,
        ':pi'  => $skauda_pilva,
        ':sv'  => $svaigsta_galva,
        ':ge'  => $skauda_gerkle,
        ':rid' => $rekomenduojama_specialybe_id,
        ':ss'  => $simptomu_santrauka,
      ]);
      $flash['ok'] = 'Apklausa sėkmingai išsaugota.';
    }
  } catch (PDOException $e) {
    $flash['err'] = 'Serverio klaida: ' . $e->getMessage();
  }
}

/* Paslepti pasirinktus artimiausius vizitus */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'hide_upcoming') {

  $idsRaw = (string)($_POST['ids'] ?? '');
  $ids = array_filter(array_map('intval', explode(',', $idsRaw)));

  if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));

    $params = $ids;
    $params[] = $uid;
    $params[] = $uid;

    $sql = "
      UPDATE `registracija`
      SET `rodyti_artimiausiuose` = 0
      WHERE `id` IN ($in)
        AND (`naudotojas_id` = ? OR `specialistas_id` = ?)
    ";

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
  }

  if (!empty($_POST['ajax'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => true]);
    exit;
  }
}

/* specialisto veiksmai */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array(($_POST['act'] ?? ''), ['approve', 'reject'], true)) {
  if (!$isSpecialist) {
    $flash['err'] = 'Šis veiksmas galimas tik specialistams.';
  } else {
    $regId = (int)($_POST['reg_id'] ?? 0);
    if ($regId <= 0) {
      $flash['err'] = 'Neteisingas registracijos ID.';
    } else {
      $q = db()->prepare("SELECT `id`,`busena` FROM `registracija` WHERE `id`=:id AND `specialistas_id`=:sid");
      $q->execute([':id' => $regId, ':sid' => $uid]);
      $row = $q->fetch();
      if (!$row) {
        $flash['err'] = 'Registracija nerasta arba nepriklauso jums.';
      } else {
        $cur = trim((string)$row['busena']);
        if (mb_strtolower($cur, 'UTF-8') === 'patvirtinta' || mb_strtolower($cur, 'UTF-8') === 'atšaukta' || mb_strtolower($cur, 'UTF-8') === 'atsaukta') {
          $flash['err'] = 'Šis vizitas jau apdorotas.';
        } else {
          $new = ($_POST['act'] === 'approve') ? 'Patvirtinta' : 'Atšaukta';
          $u = db()->prepare("UPDATE `registracija` SET `busena`=:b WHERE `id`=:id");
          $u->execute([':b' => $new, ':id' => $regId]);
          $flash['ok'] = "Registracija $new.";
        }
      }
    }
  }
}

/* Artimiausi vizitai */
if ($isSpecialist) {
  $upStmt = db()->prepare("
    SELECT r.`id`, r.`pradzia`, r.`pabaiga`, r.`busena`,
           p.`vardas` AS p_vardas, p.`pavarde` AS p_pavarde,
           sp.`pavadinimas` AS spec
    FROM `registracija` r
    JOIN `naudotojas` p      ON p.`id` = r.`naudotojas_id`
    LEFT JOIN `naudotojas` s ON s.`id` = r.`specialistas_id`
    LEFT JOIN `specialybe` sp ON sp.`id` = s.`specialybe_id`
    WHERE r.`specialistas_id` = :sid
      AND r.`pradzia` >= NOW()
      AND r.`rodyti_artimiausiuose` = 1
    ORDER BY 
      CASE 
        WHEN (r.`busena` IS NULL OR r.`busena`='' OR r.`busena`='-' OR r.`busena`='Užsakyta') THEN 0
        ELSE 1 
      END ASC,
      r.`pradzia` ASC
    LIMIT 50
  ");
  $upStmt->execute([':sid' => $uid]);
  $upcoming = $upStmt->fetchAll();
} else {
  $upStmt = db()->prepare("
    SELECT r.`id`, r.`pradzia`, r.`pabaiga`, r.`busena`,
           s.`vardas` AS s_vardas, s.`pavarde` AS s_pavarde,
           sp.`pavadinimas` AS spec
    FROM `registracija` r
    JOIN `naudotojas` s      ON s.`id` = r.`specialistas_id`
    LEFT JOIN `specialybe` sp ON sp.`id` = s.`specialybe_id`
    WHERE r.`naudotojas_id` = :id
      AND r.`pradzia` >= NOW()
      AND r.`rodyti_artimiausiuose` = 1
    ORDER BY r.`pradzia` ASC
    LIMIT 50
  ");
  $upStmt->execute([':id' => $uid]);
  $upcoming = $upStmt->fetchAll();
}

$history = db()->prepare("
  SELECT r.`id`, r.`pradzia`, r.`pabaiga`, r.`busena`,
         s.`vardas` AS s_vardas, s.`pavarde` AS s_pavarde,
         sp.`pavadinimas` AS spec
  FROM `registracija` r
  JOIN `naudotojas` s    ON s.`id` = r.`specialistas_id`
  LEFT JOIN `specialybe` sp ON sp.`id` = s.`specialybe_id`
  WHERE r.`naudotojas_id` = :id AND r.`pradzia` < NOW()
  ORDER BY r.`pradzia` DESC
  LIMIT 10
");
$history->execute([':id' => $uid]);
$history = $history->fetchAll();

$userName = $_SESSION['user_name'] ?? ($me['vardas'] . ' ' . $me['pavarde']);
?>
<!doctype html>
<html lang="lt">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Portalas – Pagrindinis</title>
  <style>
    :root {
      --radius: 14px;
    }

    * {
      box-sizing: border-box;
    }

    body {
      margin: 0;
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      background: #f6f7fb;
      color: #111827;
    }

    header {
      background: #fff;
      border-bottom: 1px solid #e5e7eb;
      padding: 12px 18px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      position: sticky;
      top: 0;
    }

    .nav {
      display: flex;
      gap: 14px;
      align-items: center;
    }

    .nav a {
      text-decoration: none;
      color: #111827;
      padding: 8px 10px;
      border-radius: 10px;
      border: 3px solid #e5e7eb;
      background: #fff;
      font-weight: 600;
      align-items: center;
    }

    .nav a:hover {
      box-shadow: 0 0 0 3px rgba(59, 130, 246, .12);
      border-color: #3b82f6;
    }

    .container {
      max-width: 1100px;
      margin: 24px auto;
      padding: 0 16px;
    }

    .grid {
      display: grid;
      grid-template-columns: 1.2fr 1fr;
      gap: 20px;
    }

    .card {
      background: #fff;
      border-radius: var(--radius);
      box-shadow: 0 10px 30px rgba(0, 0, 0, .06);
      padding: 20px;
      border: 3px solid #d1d5db;
    }

    h2 {
      margin: 0 0 12px;
    }

    .row {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
    }

    label {
      display: block;
      font-weight: 600;
      margin: 8px 0 6px;
    }

    input[type="number"],
    input[type="text"],
    input[type="date"],
    input[type="time"],
    select,
    textarea {
      width: 100%;
      padding: 10px 12px;
      border: 2px solid #9ca3af;
      border-radius: 10px;
    }

    .btn {
      appearance: none;
      border: 0;
      padding: 10px 14px;
      border-radius: 10px;
      cursor: pointer;
      font-weight: 600;
    }

    .btn.primary {
      background: #3b82f6;
      color: #fff;
    }

    .btn.danger {
      background: #ef4444;
      color: #fff;
    }

    .pill {
      display: inline-block;
      font-size: .85rem;
      padding: 4px 8px;
      border-radius: 999px;
      background: #eef2ff;
      color: #3730a3;
      text-transform: uppercase;
      letter-spacing: .3px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      padding: 8px 10px;
      border-bottom: 3px solid #9ca3af;
      text-align: left;
      vertical-align: middle;
    }

    .alert {
      margin: 10px 0 0;
      padding: 12px 14px;
      border-radius: 10px;
    }

    .alert.ok {
      background: #ecfdf5;
      color: #065f46;
    }

    .alert.err {
      background: #fef2f2;
      color: #b91c1c;
    }

    .muted {
      color: #6b7280;
    }

    footer {
      text-align: center;
      padding: 24px;
      color: #6b7280;
    }

    .quick-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 20px;
    }

    .quick a {
      display: block;
      text-decoration: none;
      border: 4px solid #e5e7eb;
      border-radius: 12px;
      padding: 16px;
      font-weight: 700;
      color: #111827;
    }

    .quick a:hover {
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, .12);
    }

    /* === Modal (popup) === */
    .modal-backdrop {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, .35);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
      z-index: 1000;
    }

    .modal-backdrop.show {
      display: flex;
    }

    .modal {
      width: 100%;
      max-width: 720px;
      background: #fff;
      border-radius: 16px;
      box-shadow: 0 25px 60px rgba(0, 0, 0, .25);
      overflow: hidden;
      animation: pop .12s ease;
    }

    @keyframes pop {
      from {
        transform: scale(.98);
        opacity: .7;
      }

      to {
        transform: scale(1);
        opacity: 1;
      }
    }

    .modal-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 14px 18px;
      border-bottom: 1px solid #eef0f5;
    }

    .modal-title {
      font-weight: 800;
      font-size: 1.1rem;
    }

    .modal-close {
      background: transparent;
      border: 0;
      cursor: pointer;
      font-size: 20px;
      line-height: 1;
      color: #6b7280;
    }

    .modal-body {
      padding: 16px 18px;
    }

    .grid-2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 16px;
    }

    .rowx {
      display: flex;
      gap: 10px;
      align-items: center;
      margin: 8px 0;
    }

    .labelx {
      width: 170px;
      color: #6b7280;
    }

    .valx {
      font-weight: 600;
    }

    .note {
      background: #f9fafb;
      border: 1px solid #e5e7eb;
      border-radius: 12px;
      padding: 12px;
      white-space: pre-wrap;
    }

    .pill-ok {
      background: #ecfdf5;
      color: #065f46;
    }

    .pill-cancel {
      background: #fef2f2;
      color: #b91c1c;
    }

    .pill-wait {
      background: #fff7ed;
      color: #b45309;
    }

    #triage-yes:disabled,
    #triage-no:disabled {
      opacity: 0.5 !important;
      filter: grayscale(100%) !important;
      cursor: not-allowed !important;
      pointer-events: none !important;
    }

    .modal-actions {
      display: flex;
      gap: 10px;
      padding: 12px 18px 18px;
    }
  </style>
</head>

<body>
  <header>
    <nav class="nav" aria-label="Pagrindinė navigacija">
      <a href="home.php">Pagrindinis</a>
      <a href="data.php">Mano duomenys</a>
    </nav>

    <nav class="nav">
      <span class="muted">👤 <?= h($userName) ?></span>
      <a href="logout.php">Atsijungti</a>
    </nav>
  </header>

  <div class="container">
    <?php if ($flash['ok']): ?><div class="alert ok"><?= h($flash['ok']) ?></div><?php endif; ?>
    <?php if ($flash['err']): ?><div class="alert err"><?= h($flash['err']) ?></div><?php endif; ?>

    <section class="card quick" style="margin-bottom:20px">
      <h2>Greitos nuorodos</h2>
      <div class="quick-grid">
        <a href="registruotis_vizitui.php">📅 Registruotis vizitui</a>
        <a href="apklausos.php">📝 Mano apklausos</a>
      </div>
    </section>

    <div class="grid">
      <section class="card">
        <h2>Pirminės pagalbos forma</h2>
        <form method="post" id="apklausa-form">
          <input type="hidden" name="act" value="apklausa" />

          <label for="temperatura">Temperatūra (pvz. 36.6)</label>
          <input id="temperatura" name="temperatura" type="number" step="0.1" min="30" max="45" />

          <input type="hidden" name="pakiles_spaudimas" id="sym-pakiles_spaudimas" value="0">
          <input type="hidden" name="prakaitavimas" id="sym-prakaitavimas" value="0">
          <input type="hidden" name="skauda_akis" id="sym-skauda_akis" value="0">
          <input type="hidden" name="skauda_pilva" id="sym-skauda_pilva" value="0">
          <input type="hidden" name="svaigsta_galva" id="sym-svaigsta_galva" value="0">
          <input type="hidden" name="skauda_gerkle" id="sym-skauda_gerkle" value="0">
          <input type="hidden" name="simptomu_santrauka" id="sym-summary" value="">

          <input type="hidden" name="rekomenduojama_specialybe_id" id="rekomenduojama_specialybe_id" value="0">

          <div id="triage-question-box" style="margin-top:14px">
            <p id="triage-question-text" style="font-weight:600; margin-bottom:8px"></p>
            <div style="display:flex; gap:10px;">
              <button type="button" class="btn primary" id="triage-yes">Taip</button>
              <button type="button" class="btn" id="triage-no">Ne</button>
            </div>
          </div>

          <div id="triage-submit-area" style="margin-top:14px; display:none">
            <button class="btn primary" type="submit">Pateikti</button>
          </div>
        </form>
      </section>

      <section class="card">
        <h2>Artimiausi numatyti vizitai</h2>
        <?php if (!$upcoming): ?>
          <p class="muted">Šiuo metu artimiausių vizitų nėra.</p>
        <?php else: ?>
          <table aria-label="Artimiausi vizitai">
            <thead>
              <tr>
                <th>Data</th>
                <th>Laikas</th>
                <?php if ($isSpecialist): ?>
                  <th>Pacientas</th>
                <?php else: ?>
                  <th>Specialistas</th>
                <?php endif; ?>
                <th>Specialybė</th>
                <th>Būsena</th>
                <?php if ($isSpecialist): ?><th>Veiksmai</th><?php endif; ?>
                <th>Paž.</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($upcoming as $v): ?>
                <?php
                $rawStatus = (string)($v['busena'] ?? '');
                $status    = trim($rawStatus);
                $isPending = ($status === '' || $status === '-' || mb_strtolower($status, 'UTF-8') === 'užsakyta');
                $statusToShow = normalize_status($status);
                ?>
                <tr id="row-reg-<?= (int)$v['id'] ?>">
                  <td>
                    <a href="#" class="visit-link" data-id="<?= (int)$v['id'] ?>" style="text-decoration:none; color:#111827;">
                      <?= h(date('Y-m-d', strtotime($v['pradzia']))) ?>
                    </a>
                  </td>
                  <td>
                    <a href="#" class="visit-link" data-id="<?= (int)$v['id'] ?>" style="text-decoration:none; color:#111827;">
                      <?= h(date('H:i', strtotime($v['pradzia']))) ?>–<?= h(date('H:i', strtotime($v['pabaiga']))) ?>
                    </a>
                  </td>

                  <?php if ($isSpecialist): ?>
                    <td><?= h(($v['p_vardas'] ?? '') . ' ' . ($v['p_pavarde'] ?? '')) ?></td>
                  <?php else: ?>
                    <td><?= h(($v['s_vardas'] ?? '') . ' ' . ($v['s_pavarde'] ?? '')) ?></td>
                  <?php endif; ?>

                  <td><?= h($v['spec'] ?? '—') ?></td>
                  <td class="cell-status"><span class="pill"><?= h($statusToShow) ?></span></td>

                  <?php if ($isSpecialist): ?>
                    <td class="cell-actions">
                      <?php if ($isPending): ?>
                        <form method="post" style="margin:0; display:flex; gap:8px" class="fallback-actions">
                          <input type="hidden" name="reg_id" value="<?= (int)$v['id'] ?>" />
                          <button class="btn primary" name="act" value="approve">Patvirtinti</button>
                          <button class="btn danger" name="act" value="reject">Atšaukti</button>
                        </form>
                      <?php else: ?>
                        <span class="muted">—</span>
                      <?php endif; ?>
                    </td>
                  <?php endif; ?>
                  <td>
                    <input
                      type="checkbox"
                      class="visit-remove"
                      value="<?= (int)$v['id'] ?>">
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <div style="margin-top: 10px; text-align: right;">
            <button
              type="button"
              id="confirmRemoveVisits"
              class="btn danger">
              Pašalinti
            </button>
          </div>
        <?php endif; ?>
      </section>
    </div>

    <section class="card" style="margin-top:20px">
      <h2>Apsilankymų istorija</h2>
      <?php if (!$history): ?>
        <p class="muted">Dar neturite istorinių įrašų.</p>
      <?php else: ?>
        <table aria-label="Apsilankymų istorija">
          <thead>
            <tr>
              <th>Data</th>
              <th>Laikas</th>
              <th>Specialistas</th>
              <th>Specialybė</th>
              <th>Būsena</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($history as $v): ?>
              <tr>
                <td><?= h(date('Y-m-d', strtotime($v['pradzia']))) ?></td>
                <td><?= h(date('H:i', strtotime($v['pradzia']))) ?>–<?= h(date('H:i', strtotime($v['pabaiga']))) ?></td>
                <td><?= h(($v['s_vardas'] ?? '') . ' ' . ($v['s_pavarde'] ?? '')) ?></td>
                <td><?= h($v['spec'] ?? '—') ?></td>
                <td><?= h($v['busena'] ?? '-') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </div>

  <footer>© <?= date('Y') ?> Pirminės pagalbos portalas</footer>

  <div class="modal-backdrop" id="visitModal">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="visitTitle">
      <div class="modal-header">
        <div class="modal-title" id="visitTitle">Vizito informacija</div>
        <button class="modal-close" aria-label="Uždaryti" id="visitClose">✕</button>
      </div>
      <div class="modal-body">
        <div class="grid-2">
          <div>
            <div class="rowx">
              <div class="labelx">Data:</div>
              <div class="valx" id="vDate">—</div>
            </div>
            <div class="rowx">
              <div class="labelx">Laikas:</div>
              <div class="valx" id="vTime">—</div>
            </div>
            <div class="rowx">
              <div class="labelx">Trukmė:</div>
              <div class="valx" id="vDuration">—</div>
            </div>
            <div class="rowx">
              <div class="labelx">Būsena:</div>
              <div class="valx" id="vStatus"><span class="pill">—</span></div>
            </div>
          </div>
          <div>
            <div class="rowx">
              <div class="labelx">Specialybė:</div>
              <div class="valx" id="vSpec">—</div>
            </div>
            <div class="rowx">
              <div class="labelx">Specialistas:</div>
              <div class="valx" id="vDoc">—</div>
            </div>
            <div class="rowx">
              <div class="labelx">Pacientas:</div>
              <div class="valx" id="vPac">—</div>
            </div>
          </div>
        </div>

        <div style="margin-top:12px">
          <div class="labelx" style="margin:6px 0 4px 0">Simptomai pagal apklausą:</div>
          <div class="note" id="vSymptoms">Simptomai nenurodyti.</div>
        </div>

        <div style="margin-top:12px">
          <div class="labelx" style="margin:6px 0 4px 0">Komentaras:</div>
          <div class="note" id="vComment">Komentaras nepateiktas.</div>
        </div>
      </div>
      <div class="modal-actions" id="vActions" style="display:none">
        <button class="btn primary" id="btnApprove">Patvirtinti</button>
        <button class="btn danger" id="btnReject">Atšaukti</button>
      </div>
    </div>
  </div>

  <script>
    (function() {
      const form = document.getElementById('apklausa-form');
      if (!form) return;
      const qBox = document.getElementById('triage-question-box');
      const qText = document.getElementById('triage-question-text');
      const yesBtn = document.getElementById('triage-yes');
      const noBtn = document.getElementById('triage-no');
      const submitArea = document.getElementById('triage-submit-area');

      if (!qBox || !qText || !yesBtn || !noBtn || !submitArea) return;

      const sym = {
        pakiles_spaudimas: document.getElementById('sym-pakiles_spaudimas'),
        prakaitavimas: document.getElementById('sym-prakaitavimas'),
        skauda_akis: document.getElementById('sym-skauda_akis'),
        skauda_pilva: document.getElementById('sym-skauda_pilva'),
        svaigsta_galva: document.getElementById('sym-svaigsta_galva'),
        skauda_gerkle: document.getElementById('sym-skauda_gerkle')
      };
      const summaryInput = document.getElementById('sym-summary');
      const SUMMARY_DETAILS = {
        A1: 'Staigi akių simptomų pradžia (≤24 val.)',
        A2: 'Labai paraudusios akys ar pūlingos išskyros',
        A3: 'Nešiojami kontaktiniai lęšiai',
        A4: 'Pablogėjęs matymas pastarosiomis dienomis',

        B1: 'Stiprus gerklės skausmas ar sunku nuryti',
        B2: 'Karščiuoja ≥38 °C ilgiau nei 3 dienas',
        B3: 'Ausų skausmas, ūžesys ar pablogėjusi klausa',
        B4: 'Ausų ar gerklės simptomai tęsiasi >7 dienas',

        C1: 'Didelis odos plotas dengiamas bėrimo',
        C2: 'Bėrimas labai niežti, degina ar skauda',
        C3: 'Bėrimas atsirado po kontakto su nauja medžiaga',
        C4: 'Apgamas ar dėmė greitai keičiasi ar kraujuoja',

        D1: 'Krūtinės skausmas, dusulys arba stiprus pulsas',
        D2: 'Stiprus pilvo skausmas, vėmimas ar kraujas išmatose/šlapime',
        D3: 'Alpimo ar ryškaus svaigimo epizodai',
        D4: 'Žinomos lėtinės ligos',

        E1: 'Pirmas kartas, kai jaučiatės taip blogai',
        E2: 'Turite lėtinių ligų',
        E3: 'Buvo gydytasi, bet nepagerėjo',
        E4: 'Neseniai keistos nuolatinių vaistų dozės'
      };

      // pagrindines kategorijos
      const SUMMARY_BASE = {
        OFT: 'Akių / regėjimo nusiskundimai',
        LOR: 'Ausų, nosies ar gerklės nusiskundimai',
        DERM: 'Odos bėrimas ar kiti odos pakitimai',
        INT: 'Stiprūs bendri simptomai / vidaus organų nusiskundimai',
        GEN: 'Bendri simptomai'
      };

      function setSym(name, val) {
        if (sym[name]) sym[name].value = val ? '1' : '0';
      }

      const rekomInput = document.getElementById('rekomenduojama_specialybe_id');

      function setRecommendedSpecialty(code) {
        if (!rekomInput) return;

        let id = 0;

        if (code === 'OFT') {
          id = 4; // Akiu ligos (oftalmologija)
        } else if (code === 'LOR') {
          id = 5; // Ausu, nosies ir gerkles ligos (LOR)
        } else if (code === 'DERM') {
          id = 3; // Dermatologija
        } else if (code === 'INT') {
          id = 2; // Vidaus ligos
        } else if (code === 'GEN') {
          id = 1; // Seimos medicina
        }

        rekomInput.value = String(id);
      }

      const ROUTE = [{
          id: 'R1',
          text: 'Ar jūsų pagrindinis nusiskundimas susijęs su akimis ar regėjimu (skausmas, paraudimas, ašarojimas, svetimkūnio jausmas, pablogėjęs matymas)?',
          onYes: function() {
            setSym('skauda_akis', 1);
            chooseSpecialty('OFT');
          }
        },
        {
          id: 'R2',
          text: 'Ar jūsų pagrindinis nusiskundimas susijęs su ausimis, nosimi ar gerkle (skausmas, sloga, nosies užgulimas, kosulys, užkimęs balsas, rijimo skausmas, ūžesys ar skausmas ausyse)?',
          onYes: function() {
            setSym('skauda_gerkle', 1);
            chooseSpecialty('LOR');
          }
        },
        {
          id: 'R3',
          text: 'Ar turite odos bėrimą, paraudimą, niežėjimą, pleiskanojimą ar naują apgamą / dėmelę, kuri kelia nerimą?',
          onYes: function() {
            chooseSpecialty('DERM');
          }
        },
        {
          id: 'R4',
          text: 'Ar jaučiate stiprius bendrus simptomus – aukštą temperatūrą, krūtinės skausmą, dusulį, stiprų pilvo skausmą, širdies permušimus, labai ryškų silpnumą arba alpimo jausmą?',
          onYes: function() {
            setSym('pakiles_spaudimas', 1);
            chooseSpecialty('INT');
          }
        }
      ];

      const FOLLOWUPS = {
        OFT: [{
            id: 'A1',
            text: 'Ar akių simptomai atsirado staiga (per paskutines 24 valandas)?'
          },
          {
            id: 'A2',
            text: 'Ar akys labai paraudusios arba iš jų teka pūlingos išskyros?'
          },
          {
            id: 'A3',
            text: 'Ar nešiojate kontaktinius lęšius?'
          },
          {
            id: 'A4',
            text: 'Ar per paskutines dienas pastebimai pablogėjo regėjimas abejose akyse?'
          }
        ],
        LOR: [{
            id: 'B1',
            text: 'Ar jaučiate stiprų gerklės skausmą arba labai sunku nuryti maistą ar skysčius?'
          },
          {
            id: 'B2',
            text: 'Ar karščiuojate (temperatūra ≥ 38 °C) jau daugiau kaip 3 dienas?'
          },
          {
            id: 'B3',
            text: 'Ar pasikeitė klausa (prasčiau girdite) arba jaučiate ūžesį ar stiprų skausmą ausyse?'
          },
          {
            id: 'B4',
            text: 'Ar šie simptomai tęsiasi ilgiau nei 7 dienas?'
          }
        ],
        DERM: [{
            id: 'C1',
            text: 'Ar bėrimas ar odos pakitimai užima didesnį kūno plotą (daugiau nei viena kūno sritis)?'
          },
          {
            id: 'C2',
            text: 'Ar bėrimas yra labai niežtintis, deginantis arba skausmingas?'
          },
          {
            id: 'C3',
            text: 'Ar bėrimas atsirado po kontakto su nauju maistu, vaistais, kosmetika, augalais ar buitinėmis priemonėmis?'
          },
          {
            id: 'C4',
            text: 'Ar naujas apgamas ar dėmelė greitai didėja, keičia spalvą arba kraujuoja?'
          }
        ],
        INT: [{
            id: 'D1',
            text: 'Ar krūtinės skausmas, dusulys ar stiprus širdies plakimas atsiranda ramybės metu?'
          },
          {
            id: 'D2',
            text: 'Ar jaučiate stiprų pilvo skausmą, dažną vėmimą arba pastebite kraują išmatose ar šlapime?'
          },
          {
            id: 'D3',
            text: 'Ar per pastarąsias dienas buvo sąmonės praradimo, alpimo ar labai ryškaus galvos svaigimo epizodų?'
          },
          {
            id: 'D4',
            text: 'Ar turite žinomų lėtinių ligų (širdies, plaučių, virškinimo, endokrininių ir pan.), dėl kurių jau gydotės?'
          }
        ],
        GEN: [{
            id: 'E1',
            text: 'Ar tai pirmas kartas, kai jaučiatės taip blogai?'
          },
          {
            id: 'E2',
            text: 'Ar turite žinomų lėtinių ligų (širdies, plaučių, virškinimo, endokrininių ir pan.)?'
          },
          {
            id: 'E3',
            text: 'Ar šiuos simptomus jau gydė gydytojas, bet pagerėjimo beveik nėra?'
          },
          {
            id: 'E4',
            text: 'Ar vartojate nuolatinius vaistus, kurių dozės neseniai buvo keistos?'
          }
        ]
      };

      const yesAnswers = [];

      function rememberYes(id) {
        if (!id) return;
        if (!yesAnswers.includes(id)) {
          yesAnswers.push(id);
        }
      }
      let stage = 'route';
      let routeIndex = 0;
      let currentSpec = null;
      let followupIndex = 0;

      function showQuestion(text) {
        qText.textContent = text;
      }

      function startRoute() {
        stage = 'route';
        routeIndex = 0;
        currentSpec = null;
        followupIndex = 0;
        submitArea.style.display = 'none';
        yesBtn.disabled = false;
        noBtn.disabled = false;
        showQuestion(ROUTE[0].text);
      }

      function chooseSpecialty(code) {
        currentSpec = code;
        setRecommendedSpecialty(code);
        stage = 'followup';
        followupIndex = 0;
        const arr = FOLLOWUPS[code] || [];
        if (!arr.length) {
          finishTriage();
        } else {
          showQuestion(arr[0].text);
        }
      }

      function nextRouteOnNo() {
        routeIndex++;
        if (routeIndex < ROUTE.length) {
          showQuestion(ROUTE[routeIndex].text);
        } else {
          currentSpec = 'GEN';
          setRecommendedSpecialty('GEN');
          stage = 'followup';
          followupIndex = 0;
          const arr = FOLLOWUPS.GEN || [];
          if (!arr.length) {
            finishTriage();
          } else {
            showQuestion(arr[0].text);
          }
        }
      }

      function handleFollowup(answerYes) {
        const arr = FOLLOWUPS[currentSpec] || [];
        const q = arr[followupIndex];

        if (q && answerYes) {
          rememberYes(q.id);
        }

        followupIndex++;
        if (followupIndex >= arr.length) {
          finishTriage();
        } else {
          showQuestion(arr[followupIndex].text);
        }
      }

      function finishTriage() {
        yesBtn.disabled = true;
        noBtn.disabled = true;
        yesBtn.classList.add('!opacity-50', '!pointer-events-none');
        noBtn.classList.add('!opacity-50', '!pointer-events-none');
        submitArea.style.display = 'block';

        const parts = [];

        if (currentSpec && SUMMARY_BASE[currentSpec]) {
          parts.push(SUMMARY_BASE[currentSpec]);
        }

        yesAnswers.forEach(id => {
          if (SUMMARY_DETAILS[id]) parts.push(SUMMARY_DETAILS[id]);
        });

        if (summaryInput) {
          summaryInput.value = parts.join(', ');
        }

        qText.textContent = 'Apklausa baigta. Paspauskite „Pateikti“.';
      }

      yesBtn.addEventListener('click', function() {
        if (stage === 'route') {
          const q = ROUTE[routeIndex];
          if (q) {
            rememberYes(q.id);
            if (typeof q.onYes === 'function') q.onYes();
          }
        } else {
          handleFollowup(true);
        }
      });

      noBtn.addEventListener('click', function() {
        if (stage === 'route') {
          nextRouteOnNo();
        } else {
          handleFollowup(false);
        }
      });

      startRoute();
    })();
  </script>


  <script>
    (function() {
      const modal = document.getElementById('visitModal');
      const closeBtn = document.getElementById('visitClose');
      const links = document.querySelectorAll('.visit-link');

      const vDate = document.getElementById('vDate');
      const vTime = document.getElementById('vTime');
      const vDuration = document.getElementById('vDuration');
      const vStatus = document.getElementById('vStatus');
      const vSpec = document.getElementById('vSpec');
      const vDoc = document.getElementById('vDoc');
      const vPac = document.getElementById('vPac');
      const vSymptoms = document.getElementById('vSymptoms');
      const vComment = document.getElementById('vComment');
      const vActions = document.getElementById('vActions');
      const btnApprove = document.getElementById('btnApprove');
      const btnReject = document.getElementById('btnReject');

      let currentRegId = null;

      function normalizeStatus(text) {
        const s = (text || '').toLowerCase();
        if (s === 'atsaukta' || s === 'atšaukta') return 'Atšaukta';
        if (s === 'patvirtinta') return 'Patvirtinta';
        if (s === 'užsakyta' || s === 'uzsakyta' || s === '-' || s === '') return 'Užsakyta';
        return text || '-';
      }

      function statusBadge(text) {
        const norm = normalizeStatus(text);
        const s = norm.toLowerCase();
        let cls = 'pill';
        if (s === 'patvirtinta') cls += ' pill-ok';
        else if (s === 'atšaukta' || s === 'atsaukta') cls += ' pill-cancel';
        else if (s === 'užsakyta') cls += ' pill-wait';
        return `<span class="${cls}">${norm}</span>`;
      }

      function openModal() {
        modal.classList.add('show');
      }

      function closeModal() {
        modal.classList.remove('show');
        currentRegId = null;
      }

      closeBtn.addEventListener('click', closeModal);
      modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeModal();
      });

      links.forEach(a => {
        a.addEventListener('click', async (e) => {
          e.preventDefault();
          const id = a.dataset.id;
          if (!id) return;
          try {
            const res = await fetch(`vizitas_api.php?id=${encodeURIComponent(id)}`, {
              credentials: 'same-origin'
            });
            const data = await res.json();
            if (!data.ok) throw new Error(data.error || 'Nepavyko gauti duomenų');
            const v = data.visit;
            currentRegId = v.id;
            vStatus.innerHTML = statusBadge(v.status || '-');

            vDate.textContent = v.date;
            vTime.textContent = `${v.time_from}–${v.time_to}`;
            vDuration.textContent = `${v.duration_min} min`;
            vStatus.innerHTML = statusBadge(v.status || '-');
            vSpec.textContent = v.specialybe || '—';
            vDoc.textContent = `${v.s_vardas} ${v.s_pavarde} (${v.s_el || ''})`;
            vPac.textContent = `${v.p_vardas} ${v.p_pavarde} (${v.p_el || ''})`;
            vSymptoms.textContent = v.simptomai && v.simptomai.trim() !== '' ? v.simptomai : 'Simptomai nenurodyti.';
            vComment.textContent = v.komentaras && v.komentaras.trim() !== '' ? v.komentaras : 'Komentaras nepateiktas.';

            if (data.isSpecialist && v.can_act) {
              vActions.style.display = 'flex';
            } else {
              vActions.style.display = 'none';
            }

            openModal();
          } catch (err) {
            alert(err.message || 'Klaida atidarant vizitą');
          }
        });
      });

      async function doAction(kind) {
        if (!currentRegId) return;
        try {
          const fd = new FormData();
          fd.append('reg_id', currentRegId);
          fd.append('act', kind);

          const res = await fetch('reg_action.php', {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
          });
          const data = await res.json();
          if (!data.ok) throw new Error(data.error || 'Nepavyko atnaujinti');

          vStatus.innerHTML = statusBadge(data.new_status);

          vActions.style.display = 'none';

          const row = document.getElementById('row-reg-' + currentRegId);
          if (row) {
            const statusCell = row.querySelector('.cell-status');
            if (statusCell) statusCell.innerHTML = statusBadge(data.new_status);
            const actionsCell = row.querySelector('.cell-actions');
            if (actionsCell) actionsCell.innerHTML = '<span class="muted">—</span>';
          }
        } catch (err) {
          alert(err.message || 'Klaida atnaujinant');
        }
      }

      btnApprove.addEventListener('click', () => doAction('approve'));
      btnReject.addEventListener('click', () => doAction('reject'));
    })();
  </script>
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const btnConfirm = document.getElementById('confirmRemoveVisits');
      if (!btnConfirm) return;

      btnConfirm.addEventListener('click', async () => {
        const checked = document.querySelectorAll('.visit-remove:checked');
        if (!checked.length) {
          alert('Nepasirinkote nei vieno vizito.');
          return;
        }

        if (!confirm('Ar tikrai norite pašalinti pasirinktus vizitus iš sąrašo?')) {
          return;
        }

        const ids = Array.from(checked).map(chk => chk.value);

        try {
          const resp = await fetch('home.php', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
            },
            body: new URLSearchParams({
              act: 'hide_upcoming',
              ids: ids.join(','),
              ajax: '1'
            })
          });

          const data = await resp.json();
          if (!data.ok) {
            alert(data.error || 'Nepavyko išsaugoti pakeitimų.');
            return;
          }
        } catch (e) {
          alert('Įvyko klaida jungiantis prie serverio.');
          return;
        }

        checked.forEach(chk => {
          const row = chk.closest('tr');
          if (row) row.remove();
        });
      });
    });
  </script>
</body>

</html>