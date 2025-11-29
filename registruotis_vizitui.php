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

$uid   = (int)$_SESSION['user_id'];
$flash = ['ok' => null, 'err' => null];

if (isset($_GET['ok']) && $_GET['ok'] === '1') {
  $flash['ok'] = 'Vizitas perduotas patvirtinimui.';
}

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

$apklausos = db()->prepare("
  SELECT `id`,
         `sukurta`,
         `temperatura`,
         `pakiles_spaudimas`,
         `prakaitavimas`,
         `skauda_akis`,
         `skauda_pilva`,
         `svaigsta_galva`,
         `skauda_gerkle`,
         `simptomu_santrauka`,
         `rekomenduojama_specialybe_id`
  FROM `apklausos_irasas`
  WHERE `naudotojas_id` = :uid
  ORDER BY `sukurta` DESC
");
$apklausos->execute([':uid' => $uid]);
$apklausos = $apklausos->fetchAll();

$specStmt = db()->query("SELECT `id`,`pavadinimas`, 
  COALESCE(`konsultacijos_trukme_min`, NULL) AS trukme
  FROM `specialybe`
  ORDER BY `pavadinimas`");
$specialybes = $specStmt->fetchAll();

$fallbackTrukmes = [
  1 => 15, // Seimos medicina
  2 => 15, // Vidaus ligos
  3 => 30, // Dermatologija
  4 => 30, // Akiu ligos (oftalmologija)
  5 => 15, // Ausu, nosies ir gerkles (LOR)
];

$chosen_apklausa_id = isset($_POST['apklausa_id']) ? (int)$_POST['apklausa_id'] : 0;
$chosen_spec_id     = isset($_POST['specialybe_id']) ? (int)$_POST['specialybe_id'] : 0;
$chosen_specialist  = isset($_POST['specialistas_id']) ? (int)$_POST['specialistas_id'] : 0;
$chosen_date        = trim($_POST['data'] ?? '');
$chosen_slot        = trim($_POST['laikas'] ?? '');
$comment_raw        = trim($_POST['komentaras'] ?? '');
$act                = $_POST['act'] ?? '';
$recommended_id = 0;
if ($chosen_apklausa_id) {
  foreach ($apklausos as $apk) {
    if ((int)$apk['id'] === $chosen_apklausa_id) {
      $recommended_id = (int)($apk['rekomenduojama_specialybe_id'] ?? 0);
      break;
    }
  }
}

$comment = mb_substr($comment_raw, 0, 1000);

$specialistai = [];
if ($chosen_spec_id) {
  $sStmt = db()->prepare("
    SELECT `id`, `vardas`, `pavarde`
    FROM `naudotojas`
    WHERE `specialybe_id` = :sid
    ORDER BY `vardas`, `pavarde`
  ");
  $sStmt->execute([':sid' => $chosen_spec_id]);
  $specialistai = $sStmt->fetchAll();
}

$availableSlots = [];
$trukmeMin = null;
if ($chosen_spec_id && $chosen_specialist && $chosen_date) {
  $today = (new DateTime('today'))->format('Y-m-d');
  $d = DateTime::createFromFormat('Y-m-d', $chosen_date);
  if (!$d) {
    $flash['err'] = 'Neteisingas datos formatas.';
  } else {
    $weekday = (int)$d->format('N');
    if ($chosen_date < $today) {
      $flash['err'] = 'Data negali būti praeityje.';
    } elseif ($weekday >= 6) {
      $flash['err'] = 'Pasirinkta data patenka į savaitgalį. Rinkitės darbo dieną.';
    }
  }

  if (!$flash['err']) {
    $tRow = null;
    foreach ($specialybes as $sp) {
      if ((int)$sp['id'] === $chosen_spec_id) {
        $tRow = $sp;
        break;
      }
    }
    if ($tRow && !empty($tRow['trukme'])) {
      $trukmeMin = (int)$tRow['trukme'];
    } else {
      $trukmeMin = $fallbackTrukmes[$chosen_spec_id] ?? 15;
    }

    $busyStmt = db()->prepare("
      SELECT `pradzia`, `pabaiga`
      FROM `registracija`
      WHERE `specialistas_id`=:sid
        AND DATE(`pradzia`) = :d
      ORDER BY `pradzia`
    ");
    $busyStmt->execute([':sid' => $chosen_specialist, ':d' => $chosen_date]);
    $busy = $busyStmt->fetchAll();

    $start = new DateTime($chosen_date . ' 08:00:00');
    $end   = new DateTime($chosen_date . ' 17:00:00');
    $slot  = clone $start;

    $lastStart = (clone $end)->modify("-{$trukmeMin} minutes");

    while ($slot <= $lastStart) {
      $slotEnd = (clone $slot)->modify("+{$trukmeMin} minutes");

      $overlaps = false;
      foreach ($busy as $b) {
        $bStart = new DateTime($b['pradzia']);
        $bEnd   = new DateTime($b['pabaiga']);
        if ($slot < $bEnd && $bStart < $slotEnd) {
          $overlaps = true;
          break;
        }
      }
      if (!$overlaps) {
        $availableSlots[] = $slot->format('H:i');
      }
      $slot->modify("+{$trukmeMin} minutes");
    }
  }
}

if ($act === 'create' && $chosen_spec_id && $chosen_specialist && $chosen_date && $chosen_slot && !$flash['err']) {
  $tRow = null;
  foreach ($specialybes as $sp) {
    if ((int)$sp['id'] === $chosen_spec_id) {
      $tRow = $sp;
      break;
    }
  }
  $trukmeMin = $tRow && !empty($tRow['trukme']) ? (int)$tRow['trukme'] : ($fallbackTrukmes[$chosen_spec_id] ?? 15);

  $startDT = DateTime::createFromFormat('Y-m-d H:i', $chosen_date . ' ' . $chosen_slot);
  if (!$startDT) {
    $flash['err'] = 'Blogas laiko formatas.';
  } else {
    $endDT = (clone $startDT)->modify("+{$trukmeMin} minutes");

    $busyStmt = db()->prepare("
      SELECT COUNT(*) AS cnt
      FROM `registracija`
      WHERE `specialistas_id`=:sid
        AND DATE(`pradzia`) = :d
        AND (`pradzia` < :end AND :start < `pabaiga`)
    ");
    $busyStmt->execute([
      ':sid' => $chosen_specialist,
      ':d' => $chosen_date,
      ':start' => $startDT->format('Y-m-d H:i:s'),
      ':end' => $endDT->format('Y-m-d H:i:s'),
    ]);
    $cnt = (int)$busyStmt->fetchColumn();

    if ($cnt > 0) {
      $flash['err'] = 'Deja, šis laikas jau užimtas. Pabandykite kitą.';
    } else {
      $ins = db()->prepare("
        INSERT INTO `registracija`
          (`naudotojas_id`,`specialistas_id`,`pradzia`,`pabaiga`,`busena`,`komentaras`,`apklausa_id`)
        VALUES (:uid,:sid,:start,:end,'Užsakyta',:kom,:apk)
      ");
      $ins->execute([
        ':uid'   => $uid,
        ':sid'   => $chosen_specialist,
        ':start' => $startDT->format('Y-m-d H:i:s'),
        ':end'   => $endDT->format('Y-m-d H:i:s'),
        ':kom'   => ($comment === '' ? null : $comment),
        ':apk'   => ($chosen_apklausa_id ?: null),
      ]);

      header('Location: registruotis_vizitui.php?ok=1');
      exit;
    }
  }
}

$userName = $_SESSION['user_name'] ?? '';
if ($userName === '') {
  $meStmt = db()->prepare("SELECT `vardas`,`pavarde` FROM `naudotojas` WHERE `id`=:id");
  $meStmt->execute([':id' => $uid]);
  $me = $meStmt->fetch();
  $userName = $me ? ($me['vardas'] . ' ' . $me['pavarde']) : 'Vartotojas';
}
?>
<!doctype html>
<html lang="lt">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Portalas – Registruotis vizitui</title>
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

    label {
      display: block;
      font-weight: 600;
      margin: 8px 0 6px;
    }

    input,
    select,
    textarea {
      width: 100%;
      padding: 10px 12px;
      border: 2px solid #9ca3af;
      border-radius: 10px;
    }

    textarea {
      min-height: 90px;
      resize: vertical;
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

    .btn.ghost {
      background: #fff;
      border: 2px solid #9ca3af;
    }

    .slots {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 10px;
    }

    .slot {
      display: block;
      cursor: pointer;
    }

    .slot span {
      display: block;
      text-align: center;
      padding: 10px;
      border: 2px solid #9ca3af;
      border-radius: 10px;
      background: #fff;
      transition: box-shadow .15s ease, border-color .15s ease;
    }

    .slot:hover span {
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, .12);
    }

    .slot input:checked+span {
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, .12);
    }

    .muted {
      color: #6b7280;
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

    @media (max-width: 760px) {
      .grid {
        grid-template-columns: 1fr;
      }

      .slots {
        grid-template-columns: repeat(2, 1fr);
      }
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
    <section class="card">
      <h2>Registruotis vizitui</h2>

      <?php if ($flash['ok']): ?><div class="alert ok"><?= h($flash['ok']) ?></div><?php endif; ?>
      <?php if ($flash['err']): ?><div class="alert err"><?= h($flash['err']) ?></div><?php endif; ?>

      <form method="post">
        <label for="apklausa_id">Pasirinkite anksčiau pildytą apklausą</label>
        <select id="apklausa_id" name="apklausa_id" onchange="this.form.submit()">
          <option value="0">— Nepasirinkta —</option>
          <?php foreach ($apklausos as $a):
            $simptStr = trim((string)($a['simptomu_santrauka'] ?? ''));

            if ($simptStr === '') {
              $simptoms = [];

              if (!empty($a['skauda_akis'])) {
                $simptoms[] = 'Akių / regėjimo nusiskundimai';
              }
              if (!empty($a['skauda_gerkle'])) {
                $simptoms[] = 'Ausų, nosies ar gerklės nusiskundimai';
              }
              if (!empty($a['pakiles_spaudimas'])) {
                $simptoms[] = 'Stiprūs bendri simptomai (karščiavimas, krūtinės skausmas ir pan.)';
              }
              if (!empty($a['skauda_pilva'])) {
                $simptoms[] = 'Pilvo skausmas';
              }
              if (!empty($a['svaigsta_galva'])) {
                $simptoms[] = 'Galvos svaigimas / silpnumas';
              }
              if (!empty($a['prakaitavimas'])) {
                $simptoms[] = 'Kiti bendri simptomai';
              }

              $simptStr = $simptoms ? implode(', ', $simptoms) : 'Simptomai nenurodyti';
            }

            $label = date('Y-m-d H:i', strtotime($a['sukurta'])) .
              ' · T=' . ($a['temperatura'] !== null ? number_format((float)$a['temperatura'], 2) : '—') .
              ' · Simptomai: ' . $simptStr;
          ?>
            <option value="<?= (int)$a['id'] ?>" <?= $chosen_apklausa_id === (int)$a['id'] ? 'selected' : '' ?>>
              <?= h($label) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label for="specialybe_id" style="margin-top:14px">Pasirinkite specialybę</label>
        <select id="specialybe_id" name="specialybe_id" onchange="this.form.submit()">
          <option value="0">— Pasirinkite —</option>
          <?php foreach ($specialybes as $sp):
            $t = $sp['trukme'] ? (int)$sp['trukme'] : ($fallbackTrukmes[(int)$sp['id']] ?? 15);

            $label = $sp['pavadinimas'] . ' (' . $t . ' min)';

            if ($recommended_id === (int)$sp['id']) {
              $label .= ' — rekomenduojama pagal Jūsų apklausą';
            }
          ?>
            <option value="<?= (int)$sp['id'] ?>" <?= $chosen_spec_id === (int)$sp['id'] ? 'selected' : '' ?>>
              <?= h($label) ?>
            </option>
          <?php endforeach; ?>
        </select>

        <label for="specialistas_id" style="margin-top:14px">Pasirinkite specialistą</label>
        <select id="specialistas_id" name="specialistas_id" <?= !$chosen_spec_id ? 'disabled' : '' ?> onchange="this.form.submit()">
          <?php if (!$chosen_spec_id): ?>
            <option>— Pirma pasirinkite specialybę —</option>
          <?php else: ?>
            <option value="0">— Pasirinkite —</option>
            <?php foreach ($specialistai as $s): ?>
              <option value="<?= (int)$s['id'] ?>" <?= $chosen_specialist === (int)$s['id'] ? 'selected' : '' ?>>
                <?= h($s['vardas'] . ' ' . $s['pavarde']) ?>
              </option>
            <?php endforeach; ?>
          <?php endif; ?>
        </select>

        <label for="data" style="margin-top:14px">Pasirinkite datą</label>
        <?php
        $minDate = (new DateTime('today'))->format('Y-m-d');
        $maxDate = (new DateTime('today +30 days'))->format('Y-m-d');
        ?>
        <input id="data" type="date" name="data" min="<?= $minDate ?>" max="<?= $maxDate ?>"
          value="<?= h($chosen_date) ?>" <?= !$chosen_specialist ? 'disabled' : '' ?> />

        <div style="margin-top:10px">
          <button class="btn ghost" type="submit" name="act" value="calc" <?= !$chosen_specialist ? 'disabled' : '' ?>>
            Rodyti galimus laikus
          </button>
        </div>

        <?php if ($chosen_spec_id && $chosen_specialist && $chosen_date): ?>
          <div style="margin-top:16px">
            <label>Galimi laikai <?= h($chosen_date) ?>:</label>
            <?php if (!$availableSlots): ?>
              <p class="muted">Laisvų laikų nerasta (patikrinkite kitą datą).</p>
            <?php else: ?>
              <div class="slots">
                <?php foreach ($availableSlots as $t): ?>
                  <label class="slot">
                    <input type="radio" name="laikas" value="<?= h($t) ?>" style="display:none" required <?= $chosen_slot === $t ? 'checked' : '' ?> />
                    <span><?= h($t) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>

              <label for="komentaras" style="margin-top:14px">Papildomas komentaras/nusiskundimai (nebūtina)</label>
              <textarea id="komentaras" name="komentaras" placeholder=><?= h($comment) ?></textarea>

              <div style="margin-top:14px">
                <button class="btn primary" type="submit" name="act" value="create">Patvirtinti registraciją</button>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

      </form>
    </section>
  </div>
</body>

</html>