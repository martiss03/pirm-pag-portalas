<?php

declare(strict_types=1);
session_start();

/* privaloma autentifikacija */
if (empty($_SESSION['user_id'])) {
  header('Location: index.php');
  exit;
}

/* DB konfiguracija */
$DB_HOST = '';
$DB_NAME = '';
$DB_USER = '';
$DB_PASS = '';
$DSN = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

/* prisijungimas prie DB */
try {
  $pdo = new PDO($DSN, $DB_USER, $DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
  ]);
} catch (PDOException $e) {
  exit('Nepavyko prisijungti prie DB: ' . $e->getMessage());
}

$uid = (int)$_SESSION['user_id'];

function h(string $s): string
{
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
function yn(?int $v): string
{
  return $v ? 'Taip' : 'Ne';
}

/* vartotojo vardas virsutinei juostai */
$stmt = $pdo->prepare("SELECT vardas, pavarde FROM naudotojas WHERE id = :id");
$stmt->execute([':id' => $uid]);
$me = $stmt->fetch() ?: ['vardas' => '', 'pavarde' => ''];
$userName = $_SESSION['user_name'] ?? trim(($me['vardas'] ?? '') . ' ' . ($me['pavarde'] ?? ''));

/* apklausu sarasas */
$q = $pdo->prepare("
  SELECT id,
         sukurta,
         temperatura,
         pakiles_spaudimas,
         prakaitavimas,
         skauda_akis,
         skauda_pilva,
         svaigsta_galva,
         skauda_gerkle,
         simptomu_santrauka
  FROM apklausos_irasas
  WHERE naudotojas_id = :uid
  ORDER BY sukurta DESC
");
$q->execute([':uid' => $uid]);
$rows = $q->fetchAll();
?>
<!doctype html>
<html lang="lt">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Mano apklausos</title>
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
      z-index: 10;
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

    .muted {
      color: #6b7280;
    }

    .container {
      max-width: 1000px;
      margin: 24px auto;
      padding: 0 16px;
    }

    .card {
      background: #fff;
      border-radius: var(--radius);
      box-shadow: 0 10px 30px rgba(0, 0, 0, .06);
      padding: 20px;
      border: 3px solid #d1d5db;
    }

    h1 {
      margin: 0 0 14px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
    }

    th,
    td {
      padding: 12px 12px;
      border-bottom: 3px solid #9ca3af;
      text-align: left;
    }

    tr.clickable {
      cursor: pointer;
    }

    tr.clickable:hover {
      background: #fafbff;
    }

    .details {
      background: #fbfbff;
    }

    .pill {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 999px;
      background: #eef2ff;
      color: #3730a3;
      font-size: .85rem;
    }

    .back {
      display: inline-block;
      margin-bottom: 10px;
      text-decoration: none;
      border: 3px solid #9ca3af;
      padding: 8px 12px;
      border-radius: 10px;
      background: #fff;
      font-weight: 600;
    }

    .back:hover {
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, .12);
    }

    dl {
      display: grid;
      grid-template-columns: 220px 1fr;
      gap: 8px 18px;
      margin: 0;
    }

    dt {
      font-weight: 700;
      color: #374151;
    }

    dd {
      margin: 0;
    }
  </style>
</head>

<body>
  <!-- virsutine juosta -->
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
    <a class="back" href="home.php">← Grįžti į pagrindinį</a>

    <section class="card">
      <h1>Mano apklausų istorija</h1>

      <?php if (!$rows): ?>
        <p class="muted">Dar nepildėte apklausų.</p>
      <?php else: ?>
        <table aria-label="Apklausų sąrašas">
          <thead>
            <tr>
              <th>#</th>
              <th>Apklausos data</th>
              <th>Temperatūra</th>
              <th>Trumpa santrauka</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $i => $r): ?>
              <?php
              $date = date('Y-m-d H:i', strtotime($r['sukurta']));
              $temp = is_null($r['temperatura']) ? '—' : number_format((float)$r['temperatura'], 1, '.', '');

              $summaryText = trim((string)($r['simptomu_santrauka'] ?? ''));
              if ($summaryText === '') {
                $summaryText = 'Simptomų nepažymėta';
              }
              ?>
              <tr class="clickable js-row" data-target="det-<?= (int)$r['id'] ?>">
                <td><?= $i + 1 ?></td>
                <td><span class="pill"><?= h($date) ?></span></td>
                <td><?= h($temp) ?></td>
                <td><?= h($summaryText) ?></td>
              </tr>

              <tr id="det-<?= (int)$r['id'] ?>" class="details" style="display:none;">
                <td colspan="4">
                  <dl>
                    <dt>Užpildyta</dt>
                    <dd><?= h($date) ?></dd>
                    <dt>Temperatūra</dt>
                    <dd><?= h($temp === '—' ? '—' : $temp . ' °C') ?></dd>
                    <dt>Pakilęs kraujospūdis</dt>
                    <dd><?= h(yn((int)$r['pakiles_spaudimas'])) ?></dd>
                    <dt>Prakaitavimas</dt>
                    <dd><?= h(yn((int)$r['prakaitavimas'])) ?></dd>
                    <dt>Skauda akis</dt>
                    <dd><?= h(yn((int)$r['skauda_akis'])) ?></dd>
                    <dt>Skauda pilvą</dt>
                    <dd><?= h(yn((int)$r['skauda_pilva'])) ?></dd>
                    <dt>Svaigsta galva</dt>
                    <dd><?= h(yn((int)$r['svaigsta_galva'])) ?></dd>
                    <dt>Skauda gerklę</dt>
                    <dd><?= h(yn((int)$r['skauda_gerkle'])) ?></dd>
                  </dl>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  </div>
</body>

</html>