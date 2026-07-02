<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_login();

$judul_halaman = 'Pengaturan Akun';
$user = user_sekarang();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user['id']]);
$dataUser = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $passwordLama = $_POST['password_lama'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';
    $passwordUlang = $_POST['password_ulang'] ?? '';

    if ($nama === '') {
        pesan_flash('gagal', 'Nama tidak boleh kosong.');
        redirect('profil.php');
    }

    $stmt = $pdo->prepare("UPDATE users SET nama = ? WHERE id = ?");
    $stmt->execute([$nama, $user['id']]);
    $_SESSION['nama'] = $nama;

    if ($passwordBaru !== '' || $passwordUlang !== '' || $passwordLama !== '') {
        if (!password_verify($passwordLama, $dataUser['password'])) {
            pesan_flash('gagal', 'Nama berhasil diperbarui, tapi kata sandi lama salah — kata sandi tidak diubah.');
            redirect('profil.php');
        } elseif (strlen($passwordBaru) < 6) {
            pesan_flash('gagal', 'Nama berhasil diperbarui, tapi kata sandi baru minimal 6 karakter.');
            redirect('profil.php');
        } elseif ($passwordBaru !== $passwordUlang) {
            pesan_flash('gagal', 'Nama berhasil diperbarui, tapi konfirmasi kata sandi baru tidak cocok.');
            redirect('profil.php');
        } else {
            $hash = password_hash($passwordBaru, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hash, $user['id']]);
        }
    }

    pesan_flash('sukses', 'Profil berhasil diperbarui.');
    redirect('profil.php');
}

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<h1 class="page-title">Pengaturan Akun</h1>
<p class="page-sub">Perbarui nama tampilan atau kata sandi login kamu.</p>

<?php tampilkan_flash(); ?>

<div class="card-kasirku" style="max-width:420px;">
  <form method="post">
    <label class="form-label-kasirku">Username</label>
    <input type="text" class="form-control mb-3" value="<?= e($dataUser['username']) ?>" disabled>

    <label class="form-label-kasirku">Nama Tampilan</label>
    <input type="text" name="nama" class="form-control mb-3" value="<?= e($dataUser['nama']) ?>" required>

    <hr style="border-color:var(--border);">
    <p style="font-size:12px;color:var(--muted);margin-bottom:12px;">Kosongkan bagian di bawah ini jika tidak ingin mengubah kata sandi.</p>

    <label class="form-label-kasirku">Kata Sandi Lama</label>
    <input type="password" name="password_lama" class="form-control mb-3">

    <label class="form-label-kasirku">Kata Sandi Baru</label>
    <input type="password" name="password_baru" class="form-control mb-3" minlength="6">

    <label class="form-label-kasirku">Ulangi Kata Sandi Baru</label>
    <input type="password" name="password_ulang" class="form-control mb-3" minlength="6">

    <button type="submit" class="btn-kasirku w-100 justify-content-center">Simpan Perubahan</button>
  </form>
</div>

<?php require 'includes/footer.php'; ?>
