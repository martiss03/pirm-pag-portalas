<?php

declare(strict_types=1);
session_start();

$DB_HOST = '';
$DB_NAME = '';
$DB_USER = '';
$DB_PASS = '';
$DSN = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";

$errors = [];
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $vardas       = trim($_POST['vardas'] ?? '');
  $pavarde      = trim($_POST['pavarde'] ?? '');
  $elpastas     = trim($_POST['elpastas'] ?? '');
  $telefonas    = trim($_POST['telefonas'] ?? '');
  $gimimo_data  = trim($_POST['gimimo_data'] ?? '');
  $slaptazodis1 = $_POST['slaptazodis']  ?? '';
  $slaptazodis2 = $_POST['slaptazodis2'] ?? '';

  // validacija
  if ($vardas === '' || $pavarde === '') {
    $errors[] = 'Vardas ir pavardė privalomi.';
  }
  if ($elpastas === '' || !filter_var($elpastas, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Neteisingas el. pašto adresas.';
  }
  if (!preg_match('/^\+?\d{8,15}$/', $telefonas)) {
    $errors[] = 'Neteisingas telefono numerio formatas.';
  }
  if ($slaptazodis1 !== $slaptazodis2) {
    $errors[] = 'Slaptažodžiai nesutampa.';
  }
  if (strlen($slaptazodis1) < 6) {
    $errors[] = 'Slaptažodis turi būti bent 6 simbolių.';
  }
  if ($gimimo_data !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $gimimo_data)) {
    $errors[] = 'Neteisinga gimimo datos reikšmė.';
  }

  if (!$errors) {
    try {
      $pdo = new PDO($DSN, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
      ]);

      // patikrinti ar el pastas jau registruotas
      $stmt = $pdo->prepare("SELECT `id` FROM `naudotojas` WHERE `el_pastas_norm` = LOWER(:email) LIMIT 1");
      $stmt->execute([':email' => $elpastas]);
      if ($stmt->fetch()) {
        $errors[] = 'Toks el. paštas jau registruotas.';
      } else {
        $hash = password_hash($slaptazodis1, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
                    INSERT INTO `naudotojas`
                        (`vardas`,`pavarde`,`el_pastas`,`telefono_numeris`,`slaptazodzio_hash`,`gimimo_data`)
                    VALUES
                        (:vardas,:pavarde,:email,:tel,:hash,:gimimo)
                ");
        $stmt->execute([
          ':vardas' => $vardas,
          ':pavarde' => $pavarde,
          ':email'  => $elpastas,
          ':tel'    => $telefonas,
          ':hash'   => $hash,
          ':gimimo' => ($gimimo_data !== '' ? $gimimo_data : null),
        ]);

        $success = 'Registracija sėkminga! Dabar galite prisijungti.';
        $_POST = [];
      }
    } catch (PDOException $e) {
      $errors[] = 'Serverio klaida: ' . $e->getMessage();
    }
  }
}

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
  <title>Pirminės pagalbos portalas - Registracija</title>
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
      display: grid;
      min-height: 100dvh;
      place-items: center;
    }

    .card {
      background: #fff;
      border-radius: var(--radius);
      box-shadow: 0 10px 30px rgba(0, 0, 0, .06);
      padding: 20px;
      border: 3px solid #d1d5db;
    }

    h1 {
      margin: 0 0 6px;
    }

    p.subtitle {
      margin: 0 0 22px;
      color: #6b7280;
    }

    label {
      display: block;
      font-weight: 600;
      margin: 14px 0 6px;
    }

    input {
      width: 100%;
      padding: 10px 12px;
      border: 2px solid #9ca3af;
      border-radius: 10px;
      outline: none;
      font-size: 1rem;
      transition: border-color .15s, box-shadow .15s;
    }

    input:focus {
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, .15);
    }

    .btn {
      appearance: none;
      border: 0;
      padding: 12px 16px;
      border-radius: 10px;
      cursor: pointer;
      font-weight: 600;
      width: 100%;
      margin-top: 20px;
    }

    .btn-primary {
      background: #3b82f6;
      color: #fff;
    }

    .alert {
      margin: 10px 0 0;
      padding: 12px 14px;
      border-radius: 10px;
    }

    .alert-error {
      background: #fef2f2;
      color: #b91c1c;
    }

    .alert-ok {
      background: #ecfdf5;
      color: #065f46;
    }
  </style>
</head>

<body>
  <main class="card" aria-labelledby="heading">
    <h1 id="heading">Pirminės Pagalbos Portalas</h1>
    <h2>Registracijos forma</h2>
    <p class="subtitle">Užpildykite visus laukus</p>

    <?php if ($errors): ?>
      <div class="alert alert-error" role="alert">
        <?php foreach ($errors as $e) {
          echo '<div>' . h($e) . '</div>';
        } ?>
      </div>
    <?php elseif ($success): ?>
      <div class="alert alert-ok" role="status"><?= h($success) ?></div>
    <?php endif; ?>

    <form action="" method="post" novalidate>
      <label for="vardas">Vardas</label>
      <input id="vardas" name="vardas" type="text"
        value="<?= h($_POST['vardas'] ?? '') ?>" />

      <label for="pavarde">Pavardė</label>
      <input id="pavarde" name="pavarde" type="text"
        value="<?= h($_POST['pavarde'] ?? '') ?>" />

      <label for="elpastas">El. pašto adresas</label>
      <input id="elpastas" name="elpastas" type="email" required placeholder="pvz. jonas@pastas.lt"
        autocomplete="email" value="<?= h($_POST['elpastas'] ?? '') ?>" />

      <label for="telefonas">Telefono numeris</label>
      <input id="telefonas" name="telefonas" type="tel" pattern="\+?\d{8,15}" required
        placeholder="pvz. +37061234567" autocomplete="tel"
        value="<?= h($_POST['telefonas'] ?? '') ?>" />

      <label for="gimimo_data">Gimimo data</label>
      <input id="gimimo_data" name="gimimo_data" type="date"
        value="<?= h($_POST['gimimo_data'] ?? '') ?>" required />

      <label for="slaptazodis">Slaptažodis</label>
      <input id="slaptazodis" name="slaptazodis" type="password" minlength="6" required
        placeholder="Bent 6 simboliai" autocomplete="new-password" />

      <label for="slaptazodis2">Pakartoti slaptažodį</label>
      <input id="slaptazodis2" name="slaptazodis2" type="password" minlength="6" required
        autocomplete="new-password" />

      <button type="submit" class="btn btn-primary">Registruotis</button>
    </form>
    <form action="index.php" method="get">
      <button type="submit" class="btn btn-secondary">Grįžti į prisijungimą</button>
    </form>
  </main>

  <script>
    const form = document.querySelector('form');
    const phonePattern = /^\+?\d{8,15}$/;

    form.addEventListener('submit', (e) => {
      const pw1 = document.getElementById('slaptazodis').value.trim();
      const pw2 = document.getElementById('slaptazodis2').value.trim();
      const tel = document.getElementById('telefonas').value.trim();

      if (pw1 !== pw2) {
        e.preventDefault();
        alert('Slaptažodžiai nesutampa.');
        return;
      }
      if (!phonePattern.test(tel)) {
        e.preventDefault();
        alert('Neteisingas telefono numerio formatas.');
        return;
      }
    });
  </script>
</body>

</html>