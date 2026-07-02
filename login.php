<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan kata sandi wajib diisi.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND aktif = 1 LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];
            redirect('dashboard.php');
        } else {
            $error = 'Username atau kata sandi salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk — Kasirku</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="login-wrap">

  <div class="login-hero d-none d-md-flex">
    <div class="brand" style="display:flex;align-items:center;gap:9px;margin-bottom:46px;">
      <div class="logo" style="width:34px;height:34px;border-radius:8px;background:var(--accent);display:flex;align-items:center;justify-content:center;">
        <i class="bi bi-receipt" style="color:var(--primary-dark);font-size:17px;"></i>
      </div>
      <span style="font-family:var(--font-display);font-weight:700;font-size:19px;">Kasirku</span>
    </div>

    <h1>Satu kasir, satu layar, semua tercatat rapi.</h1>
    <p>Kelola stok, transaksi, dan laporan toko kelontong atau minimarket kamu dari satu aplikasi.</p>

    <div class="struk-mini">
      <div class="kepala">
        <div class="toko">TOKO NUSANTARA</div>
        <div class="info">Jl. Melati No. 8 — <?= date('d M Y') ?></div>
      </div>
      <div class="isi">
        <div class="baris"><span>Teh Botol 350ml <span style="color:var(--muted)">2x</span></span><span>10.000</span></div>
        <div class="baris"><span>Beras 5kg <span style="color:var(--muted)">1x</span></span><span>65.000</span></div>
        <div class="baris"><span>Minyak Goreng 1L <span style="color:var(--muted)">1x</span></span><span>18.500</span></div>
        <div class="total"><span>TOTAL</span><span>Rp93.500</span></div>
      </div>
      <div class="barcode-rule"></div>
    </div>
  </div>

  <div class="login-form-wrap">
    <form method="post" novalidate>
      <div class="d-flex d-md-none align-items-center gap-2 mb-3">
        <i class="bi bi-receipt" style="color:var(--primary);font-size:20px;"></i>
        <span style="font-family:var(--font-display);font-weight:700;font-size:18px;">Kasirku</span>
      </div>
      <h2 style="font-size:22px;margin-bottom:4px;">Masuk ke akun</h2>
      <p style="color:var(--muted);font-size:13px;margin-bottom:22px;">Masukkan username dan kata sandi kasir atau admin.</p>

      <?php if ($error): ?>
        <div class="alert alert-danger app-alert py-2 mb-3" style="font-size:13px;"><?= e($error) ?></div>
      <?php endif; ?>

      <label class="form-label-kasirku">Username</label>
      <div class="input-group mb-3">
        <span class="input-group-text bg-white" style="border-radius:9px 0 0 9px;border-color:var(--border);"><i class="bi bi-person" style="color:var(--muted);"></i></span>
        <input type="text" name="username" class="form-control" style="border-radius:0 9px 9px 0;" placeholder="admin / kasir" value="<?= isset($_POST['username']) ? e($_POST['username']) : '' ?>" autofocus>
      </div>

      <label class="form-label-kasirku">Kata sandi</label>
      <div class="input-group mb-1">
        <span class="input-group-text bg-white" style="border-radius:9px 0 0 9px;border-color:var(--border);"><i class="bi bi-lock" style="color:var(--muted);"></i></span>
        <input type="password" name="password" class="form-control" style="border-radius:0 9px 9px 0;" placeholder="••••••••">
      </div>

      <button type="submit" class="btn-kasirku w-100 justify-content-center mt-3" style="padding:11px 16px;">Masuk</button>
    </form>
  </div>
</div>
</body>
</html>
