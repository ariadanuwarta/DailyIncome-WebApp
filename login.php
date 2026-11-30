<?php
require __DIR__ . '/auth.php';
start_session();

if (is_logged_in()) { header('Location: ./'); exit; }

$error = '';
if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $wait = lock_remaining();
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Sesi form kedaluwarsa, coba lagi.';
    } elseif ($wait > 0) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . ceil($wait / 60) . ' menit.';
    } else {
        $u = (string)($_POST['username'] ?? '');
        $p = (string)($_POST['password'] ?? '');
        $okUser = hash_equals(ADMIN_USER, $u);
        $okPass = check_password($p);
        if ($okUser && $okPass) {
            clear_fail();
            session_regenerate_id(true);
            $_SESSION['auth'] = true;
            header('Location: ./'); exit;
        }
        register_fail();
        usleep(500000);
        $error = 'Username atau password salah.';
    }
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0f172a">
<meta name="robots" content="noindex,nofollow">
<link rel="manifest" href="manifest.json">
<link rel="icon" type="image/png" href="icons/favicon-64.png">
<link rel="apple-touch-icon" href="icons/apple-touch-icon.png">
<title>Masuk · DailyIncome</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="assets/style.css">
<style>
.login-wrap{min-height:100vh;display:grid;place-items:center;padding:1.25rem}
.login-card{width:100%;max-width:380px;padding:2rem 1.5rem}
.login-logo{width:100%;max-width:270px;height:auto}
.pw{position:relative}
.pw .field{padding-right:3.2rem}
.pw button{position:absolute;right:.4rem;top:50%;transform:translateY(-10%);padding:.45rem .6rem;color:#94a3b8;font-size:.78rem;cursor:pointer}
.err{background:rgba(248,113,113,.1);border:1px solid rgba(248,113,113,.4);color:#fca5a5;border-radius:.8rem;padding:.65rem .85rem;font-size:.85rem}
</style>
</head>
<body class="text-slate-200">
<div class="bg-orb o1"></div><div class="bg-orb o2"></div>
<div class="login-wrap">
  <form method="post" class="glass login-card space-y-4" autocomplete="on">
    <div class="flex flex-col items-center text-center mb-2">
      <img src="assets/logo-full.png" alt="DailyIncome" class="login-logo" width="800" height="169">
      <p class="text-slate-400 text-sm mt-3">Masuk untuk melanjutkan</p>
    </div>
    <?php if ($error): ?><div class="err" role="alert"><?= htmlspecialchars($error, ENT_QUOTES) ?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES) ?>">
    <label>Username
      <input class="field" type="text" name="username" autocomplete="username" autocapitalize="none" autocorrect="off" required autofocus>
    </label>
    <label>Password
      <div class="pw">
        <input class="field" type="password" name="password" id="pw" autocomplete="current-password" required>
        <button type="button" id="tg" aria-label="Tampilkan password">Lihat</button>
      </div>
    </label>
    <button class="btn-grad" type="submit">Masuk</button>
  </form>
</div>
<script>
const pw=document.getElementById('pw'),tg=document.getElementById('tg');
tg.onclick=()=>{const h=pw.type==='password';pw.type=h?'text':'password';tg.textContent=h?'Sembunyi':'Lihat'};
</script>
</body>
</html>
