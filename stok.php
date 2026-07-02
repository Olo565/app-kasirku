<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_admin();

$judul_halaman = 'Manajemen Stok';
$user = user_sekarang();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barang_id = $_POST['barang_id'] ?? '';
    $tipe = $_POST['tipe'] ?? '';
    $jumlah = (int)($_POST['jumlah'] ?? 0);
    $keterangan = trim($_POST['keterangan'] ?? '');

    if (!$barang_id || $jumlah <= 0 || !in_array($tipe, ['masuk', 'keluar'])) {
        pesan_flash('gagal', 'Data mutasi stok tidak lengkap.');
        redirect('stok.php');
    }

    $stmt = $pdo->prepare("SELECT * FROM barang WHERE id = ?");
    $stmt->execute([$barang_id]);
    $barang = $stmt->fetch();

    if (!$barang) {
        pesan_flash('gagal', 'Barang tidak ditemukan.');
        redirect('stok.php');
    }

    if ($tipe === 'keluar' && $jumlah > $barang['stok']) {
        pesan_flash('gagal', 'Jumlah keluar melebihi stok yang tersedia (' . $barang['stok'] . ').');
        redirect('stok.php');
    }

    $pdo->beginTransaction();
    try {
        $perubahan = $tipe === 'masuk' ? $jumlah : -$jumlah;
        $stmt = $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id = ?");
        $stmt->execute([$perubahan, $barang_id]);

        $stmt = $pdo->prepare("INSERT INTO stok_log (barang_id, tipe, jumlah, keterangan, user_id) VALUES (?,?,?,?,?)");
        $stmt->execute([$barang_id, $tipe, $jumlah, $keterangan, $user['id']]);

        $pdo->commit();
        pesan_flash('sukses', 'Stok "' . $barang['nama'] . '" berhasil diperbarui.');
    } catch (Exception $e) {
        $pdo->rollBack();
        pesan_flash('gagal', 'Gagal memperbarui stok.');
    }
    redirect('stok.php');
}

$barangList = $pdo->query("SELECT * FROM barang ORDER BY nama ASC")->fetchAll();

$riwayat = $pdo->query("
    SELECT sl.*, b.nama AS nama_barang, u.nama AS nama_user
    FROM stok_log sl
    JOIN barang b ON b.id = sl.barang_id
    LEFT JOIN users u ON u.id = sl.user_id
    ORDER BY sl.tanggal DESC
    LIMIT 30
")->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<h1 class="page-title">Manajemen Stok</h1>
<p class="page-sub">Catat barang masuk (restok dari supplier) atau keluar (rusak, retur, dsb) di luar transaksi penjualan.</p>

<?php tampilkan_flash(); ?>

<div class="row g-3 row-responsive">
  <div class="col-lg-4">
    <div class="card-kasirku">
      <div class="font-display" style="font-size:14px;margin-bottom:14px;">Catat Mutasi Stok</div>
      <form method="post">
        <label class="form-label-kasirku">Barang</label>
        <select name="barang_id" class="form-select mb-3" required>
          <option value="">— pilih barang —</option>
          <?php foreach ($barangList as $b): ?>
            <option value="<?= $b['id'] ?>">
              <?= e($b['nama']) ?> (stok: <?= (int)$b['stok'] ?>)
            </option>
          <?php endforeach; ?>
        </select>

        <label class="form-label-kasirku">Jenis Mutasi</label>
        <select name="tipe" class="form-select mb-3" required>
          <option value="masuk">Stok Masuk (restok)</option>
          <option value="keluar">Stok Keluar (rusak / retur)</option>
        </select>

        <label class="form-label-kasirku">Jumlah</label>
        <input type="number" name="jumlah" class="form-control mb-3" min="1" required>

        <label class="form-label-kasirku">Keterangan</label>
        <input type="text" name="keterangan" class="form-control mb-3" placeholder="cth. Restok dari CV Sumber Rejeki">

        <button type="submit" class="btn-kasirku w-100 justify-content-center">Simpan Mutasi</button>
      </form>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card-kasirku" style="padding:0;overflow:hidden;">
      <div class="font-display" style="font-size:14px;padding:18px 18px 0;">Riwayat Mutasi Terbaru</div>
      <table class="table-kasirku mt-2">
        <thead><tr><th>Tanggal</th><th>Barang</th><th>Jenis</th><th>Jumlah</th><th>Keterangan</th><th>Oleh</th></tr></thead>
        <tbody>
          <?php foreach ($riwayat as $r): ?>
            <tr>
              <td style="color:var(--muted);white-space:nowrap;"><?= tanggal_indo($r['tanggal']) ?></td>
              <td style="font-weight:600;"><?= e($r['nama_barang']) ?></td>
              <td>
                <?php if ($r['tipe'] === 'masuk'): ?>
                  <span class="badge-kasirku badge-muted"><i class="bi bi-arrow-down-circle"></i> Masuk</span>
                <?php else: ?>
                  <span class="badge-kasirku badge-danger"><i class="bi bi-arrow-up-circle"></i> Keluar</span>
                <?php endif; ?>
              </td>
              <td class="font-mono"><?= (int)$r['jumlah'] ?></td>
              <td style="color:var(--muted);"><?= e($r['keterangan']) ?></td>
              <td style="color:var(--muted);"><?= e($r['nama_user'] ?? '-') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($riwayat)): ?>
            <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--muted);">Belum ada mutasi stok.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require 'includes/footer.php'; ?>
