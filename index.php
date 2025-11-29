<?php
session_start();

$DB_HOST = '';
$DB_NAME = '';
$DB_USER = '';
$DB_PASS = '';
$DSN = "mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4";

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $elpastas = trim($_POST['elpastas'] ?? '');
  $slaptazodis = $_POST['slaptazodis'] ?? '';

  if ($elpastas === '' || $slaptazodis === '') {
    $error = 'Įveskite el. paštą ir slaptažodį.';
  } else {
    try {
      $pdo = new PDO($DSN, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
      ]);

      $stmt = $pdo->prepare("SELECT id, vardas, pavarde, slaptazodzio_hash FROM naudotojas WHERE LOWER(el_pastas) = LOWER(:email)");
      $stmt->execute([':email' => $elpastas]);
      $user = $stmt->fetch();

      if ($user && password_verify($slaptazodis, $user['slaptazodzio_hash'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['vardas'] . ' ' . $user['pavarde'];
        header('Location: home.php');
        exit;
      } else {
        $error = 'Neteisingas el. paštas arba slaptažodis.';
      }
    } catch (PDOException $e) {
      $error = 'Serverio klaida: ' . $e->getMessage();
    }
  }
}
?>
<!doctype html>
<html lang="lt">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Pirminės pagalbos portalas – Prisijungimas</title>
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
      font-size: 1.4rem;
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

    input[type="text"],
    input[type="password"],
    input[type="email"] {
      width: 100%;
      padding: 10px 12px;
      border: 2px solid #9ca3af;
      border-radius: 10px;
      outline: none;
      font-size: 1rem;
      transition: border-color .15s, box-shadow .15s;
      background: #fff;
      padding: 10px 12px;
    }

    input:focus {
      border-color: #3b82f6;
      box-shadow: 0 0 0 3px rgba(59, 130, 246, .15);
    }

    .row {
      display: flex;
      gap: 12px;
      align-items: center;
      justify-content: space-between;
      margin-top: 18px;
    }

    .btn {
      appearance: none;
      border: 0;
      padding: 12px 16px;
      border-radius: 10px;
      cursor: pointer;
      font-weight: 600;
    }

    .btn-primary {
      background: #3b82f6;
      color: white;
      flex: 2;
    }

    .btn-ghost {
      background: transparent;
      color: #111827;
      border: 1px solid #e5e7eb;
      flex: 1;
      text-align: center;
      text-decoration: none;
    }

    .error {
      margin-top: 10px;
      padding: 10px;
      border-radius: 10px;
      background: #fef2f2;
      color: #b91c1c;
    }

    .pw-toggle {
      margin-top: 8px;
      font-size: .9rem;
      color: #2563eb;
      background: transparent;
      border: 0;
      cursor: pointer;
      padding: 0;
    }
  </style>
</head>

<body>
  <main class="card" aria-labelledby="heading">
    <h1 id="heading">Pirminės Pagalbos Portalas</h1>
    <p class="subtitle">Įveskite prisijungimo duomenis</p>

    <?php if ($error): ?>
      <div class="error" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="" method="post" novalidate>
      <label for="elpastas">Jūsų el. pašto adresas</label>
      <input name="elpastas" type="email" autocomplete="username" required autofocus />

      <label for="slaptazodis">Slaptažodis</label>
      <input id="slaptazodis" name="slaptazodis" type="password" autocomplete="current-password" required />
      <button type="button" class="pw-toggle" aria-controls="slaptazodis" aria-pressed="false">Rodyti slaptažodį</button>

      <div class="row">
        <button type="submit" class="btn btn-primary">Prisijungti</button>
        <a class="btn btn-ghost" href="register.php">Registracija</a>
      </div>
    </form>
  </main>

  <script>
    const pw = document.getElementById('slaptazodis');
    const btn = document.querySelector('.pw-toggle');
    btn.addEventListener('click', () => {
      const isPwd = pw.type === 'password';
      pw.type = isPwd ? 'text' : 'password';
      btn.textContent = isPwd ? 'Slėpti slaptažodį' : 'Rodyti slaptažodį';
      btn.setAttribute('aria-pressed', String(isPwd));
    });
  </script>
</body>

</html>