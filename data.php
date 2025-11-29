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
$flash = ['ok' => null, 'err' => null];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'save') {
  $vardas = trim($_POST['vardas'] ?? '');
  $pavarde = trim($_POST['pavarde'] ?? '');
  $el_pastas = trim($_POST['el_pastas'] ?? '');
  $telefono_numeris = trim($_POST['telefono_numeris'] ?? '');
  $gimimo_data = trim($_POST['gimimo_data'] ?? '');
  $slaptazodis = trim($_POST['slaptazodis'] ?? '');
  $slaptazodis2 = trim($_POST['slaptazodis2'] ?? '');
  $dabartinis = trim($_POST['dabartinis'] ?? '');

  if ($gimimo_data && str_contains($gimimo_data, '/')) {
    $gimimo_data = str_replace('/', '-', $gimimo_data);
  }

  try {
    $stmt = $pdo->prepare("SELECT slaptazodzio_hash FROM naudotojas WHERE id = :id");
    $stmt->execute([':id' => $uid]);
    $row = $stmt->fetch();

    $sql = "UPDATE naudotojas 
            SET vardas = :v, pavarde = :p, el_pastas = :e,
                telefono_numeris = :t, gimimo_data = :g";
    $params = [
      ':v' => $vardas,
      ':p' => $pavarde,
      ':e' => $el_pastas,
      ':t' => $telefono_numeris,
      ':g' => $gimimo_data ?: null,
      ':id' => $uid
    ];

    if ($slaptazodis !== '') {
      if ($slaptazodis !== $slaptazodis2) {
        $flash['err'] = 'Naujas slaptažodis ir jo pakartojimas nesutampa.';
      } elseif (!$dabartinis) {
        $flash['err'] = 'Norint pakeisti slaptažodį, reikia įvesti dabartinį.';
      } elseif (!$row || !password_verify($dabartinis, $row['slaptazodzio_hash'])) {
        $flash['err'] = 'Neteisingas dabartinis slaptažodis.';
      } else {
        $params[':h'] = password_hash($slaptazodis, PASSWORD_DEFAULT);
        $sql .= ", slaptazodzio_hash = :h";
      }
    }

    $sql .= " WHERE id = :id";

    if (!$flash['err']) {
      $stmt = $pdo->prepare($sql);
      $stmt->execute($params);
      $flash['ok'] = 'Duomenys sėkmingai atnaujinti.';
    }
  } catch (PDOException $e) {
    $flash['err'] = 'Klaida atnaujinant duomenis: ' . $e->getMessage();
  }
}

$stmt = $pdo->prepare("
  SELECT u.vardas, u.pavarde, u.el_pastas, u.telefono_numeris, u.gimimo_data,
         u.specialybe_id, sp.pavadinimas AS specialybe_pavadinimas
  FROM naudotojas u
  LEFT JOIN specialybe sp ON sp.id = u.specialybe_id
  WHERE u.id = :id
");
$stmt->execute([':id' => $uid]);
$user = $stmt->fetch() ?: [
  'vardas' => '',
  'pavarde' => '',
  'el_pastas' => '',
  'telefono_numeris' => '',
  'gimimo_data' => '',
  'specialybe_id' => null,
  'specialybe_pavadinimas' => ''
];

if (!empty($user['gimimo_data']) && str_contains($user['gimimo_data'], '-')) {
  $user['gimimo_data'] = str_replace('-', '/', $user['gimimo_data']);
}

$userName = $_SESSION['user_name'] ?? trim(($user['vardas'] ?? '') . ' ' . ($user['pavarde'] ?? ''));
$showSpecialybe = is_numeric($user['specialybe_id']) && (int)$user['specialybe_id'] >= 1 && (int)$user['specialybe_id'] <= 5;

function h(string $s): string
{
  return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="lt">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Mano duomenys</title>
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

    .muted {
      color: #6b7280;
    }

    .container {
      max-width: 800px;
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
      margin: 0 0 20px;
      font-size: 40px;
    }

    .row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
      gap: 12px;
    }

    label {
      font-weight: 700;
      min-width: 220px;
    }

    input[type="text"],
    input[type="email"],
    input[type="date"],
    input[type="password"] {
      flex: 1 1 auto;
      height: 44px;
      padding: 8px 12px;
      border: 2px solid #9ca3af;
      border-radius: 10px;
      font-size: 16px;
      background: #fff;
    }

    button {
      padding: 8px 12px;
      border: none;
      border-radius: 10px;
      cursor: pointer;
      font-weight: 700;
    }

    .btn-edit {
      background: #e5e7eb;
      width: 120px;
      height: 44px;
    }

    .btn-edit:hover {
      background: #d1d5db;
    }

    .btn-save {
      background: #3b82f6;
      color: #fff;
      width: 100%;
      height: 48px;
      margin-top: 20px;
    }

    .alert {
      padding: 12px 14px;
      border-radius: 10px;
      margin-bottom: 15px;
    }

    .ok {
      background: #ecfdf5;
      color: #065f46;
    }

    .err {
      background: #fef2f2;
      color: #b91c1c;
    }

    hr {
      border: 0;
      border-top: 1px solid #eee;
      margin: 18px 0;
    }

    .help {
      color: #6b7280;
      font-size: 12px;
      margin-top: -6px;
    }
  </style>
  <script>
    function enableEdit(fieldId) {
      const el = document.getElementById(fieldId);
      if (!el) return;
      el.removeAttribute('readonly');
      el.focus();
    }

    function enablePw() {
      ['slaptazodis', 'slaptazodis2'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.removeAttribute('readonly');
      });
      document.getElementById('slaptazodis').focus();
    }

    document.addEventListener('DOMContentLoaded', () => {
      const input = document.getElementById('gimimo_data');
      if (!input) return;

      input.addEventListener('change', () => {
        const val = input.value;
        if (!val) return;
        const [y, m, d] = val.split('-');
        input.dataset.original = val;
        input.value = `${y}/${m}/${d}`;
      });

      const form = input.closest('form');
      if (form) {
        form.addEventListener('submit', (e) => {
          const p1 = document.getElementById('slaptazodis').value;
          const p2 = document.getElementById('slaptazodis2').value;
          if (p1 !== '' && p1 !== p2) {
            e.preventDefault();
            alert('Naujas slaptažodis ir pakartotas nesutampa.');
            return false;
          }
          if (input.value.includes('/')) {
            const [y, m, d] = input.value.split('/');
            input.value = `${y}-${m}-${d}`;
          }
        });
      }
    });
  </script>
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
      <a class="back" href="home.php">← Grįžti į pagrindinį</a>

      <h1>Mano duomenys</h1>

      <?php if ($flash['ok']): ?><div class="alert ok"><?= h($flash['ok']) ?></div><?php endif; ?>
      <?php if ($flash['err']): ?><div class="alert err"><?= h($flash['err']) ?></div><?php endif; ?>

      <form method="post">
        <input type="hidden" name="act" value="save" />

        <div class="row">
          <label for="vardas">Vardas:</label>
          <input type="text" id="vardas" name="vardas" value="<?= h($user['vardas']) ?>" readonly />
          <button type="button" class="btn-edit" onclick="enableEdit('vardas')">Pakeisti</button>
        </div>

        <div class="row">
          <label for="pavarde">Pavardė:</label>
          <input type="text" id="pavarde" name="pavarde" value="<?= h($user['pavarde']) ?>" readonly />
          <button type="button" class="btn-edit" onclick="enableEdit('pavarde')">Pakeisti</button>
        </div>

        <div class="row">
          <label for="el_pastas">El. paštas:</label>
          <input type="email" id="el_pastas" name="el_pastas" value="<?= h($user['el_pastas']) ?>" readonly />
          <button type="button" class="btn-edit" onclick="enableEdit('el_pastas')">Pakeisti</button>
        </div>

        <div class="row">
          <label for="telefono_numeris">Telefono numeris:</label>
          <input type="text" id="telefono_numeris" name="telefono_numeris" value="<?= h($user['telefono_numeris']) ?>" readonly />
          <button type="button" class="btn-edit" onclick="enableEdit('telefono_numeris')">Pakeisti</button>
        </div>

        <div class="row">
          <label for="gimimo_data">Gimimo data:</label>
          <input type="text" id="gimimo_data" name="gimimo_data" value="<?= h($user['gimimo_data']) ?>" readonly placeholder="yyyy-mm-dd" />
          <button type="button" class="btn-edit" onclick="enableEdit('gimimo_data')">Pakeisti</button>
        </div>

        <?php if ($showSpecialybe): ?>
          <div class="row">
            <label for="specialybe">Specialybė:</label>
            <input type="text" id="specialybe" name="specialybe" value="<?= h($user['specialybe_pavadinimas'] ?: '—') ?>" readonly />
          </div>
        <?php endif; ?>

        <hr>

        <div class="row">
          <label for="dabartinis">Dabartinis slaptažodis:</label>
          <input type="password" id="dabartinis" name="dabartinis" />
          <span style="width:120px;"></span>
        </div>

        <div class="row">
          <label for="slaptazodis">Naujas slaptažodis:</label>
          <input type="password" id="slaptazodis" name="slaptazodis" placeholder="Palikite tuščią, jei nekeičiate" readonly />
          <button type="button" class="btn-edit" onclick="enablePw()">Pakeisti</button>
        </div>

        <div class="row">
          <label for="slaptazodis2">Pakartokite naują slaptažodį:</label>
          <input type="password" id="slaptazodis2" name="slaptazodis2" placeholder="Palikite tuščią, jei nekeičiate" readonly />
          <span style="width:120px;"></span>
        </div>
        <div class="help">Abu naujo slaptažodžio laukeliai turi sutapti.</div>

        <button type="submit" class="btn-save">Išsaugoti</button>
      </form>
    </section>
  </div>
</body>

</html>