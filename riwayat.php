<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_login();

$judul_halaman = 'Riwayat Transaksi';
$user = user_sekarang();

$dariTanggal = trim($_GET['dari'] ?? '');
$sampaiTanggal = trim($_GET['sampai'] ?? '');

$sql = "SELECT t.*, u.nama AS nama_kasir,
          (SELECT COUNT(*) FROM detail_transaksi dt WHERE dt.transaksi_id = t.id) AS jumlah_item
        FROM transaksi t
        LEFT JOIN users u ON u.id = t.user_id
        WHERE 1=1";
$params = [];

// kasir hanya melihat transaksinya sendiri, admin melihat semua
if ($user['role'] !== 'admin') {
    $sql .= " AND t.user_id = ?";
    $params[] = $user['id'];
}
if ($dariTanggal !== '') {
    $sql .= " AND DATE(t.tanggal) >= ?";
    $params[] = $dariTanggal;
}
if ($sampaiTanggal !== '') {
    $sql .= " AND DATE(t.tanggal) <= ?";
    $params[] = $sampaiTanggal;
}
$sql .= " ORDER BY t.tanggal DESC LIMIT 200";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<h1 class="page-title">Riwayat Transaksi</h1>
<p class="page-sub"><?= count($list) ?> transaksi ditemukan</p>

<?php tampilkan_flash(); ?>

<form method="get" class="d-flex gap-2 flex-wrap mb-3 align-items-end">
  <div>
    <label class="form-label-kasirku">Dari Tanggal</label>
    <input type="date" name="dari" class="form-control" value="<?= e($dariTanggal) ?>">
  </div>
  <div>
    <label class="form-label-kasirku">Sampai Tanggal</label>
    <input type="date" name="sampai" class="form-control" value="<?= e($sampaiTanggal) ?>">
  </div>
  <button type="submit" class="btn-kasirku-outline"><i class="bi bi-funnel"></i> Filter</button>
  <?php if ($dariTanggal || $sampaiTanggal): ?>
    <a href="riwayat.php" class="btn-icon-sm text-danger" style="align-self:center;">Reset</a>
  <?php endif; ?>
</form>

<div class="table-wrap">
  <table class="table-kasirku">
    <thead>
      <tr>
        <th>ID Transaksi</th><th>Tanggal</th><?php if ($user['role'] === 'admin'): ?><th>Kasir</th><?php endif; ?>
        <th>Item</th><th>Total</th><th style="text-align:right;">Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($list as $t): ?>
        <tr>
          <td class="font-mono"><?= e($t['kode_transaksi']) ?></td>
          <td style="color:var(--muted);white-space:nowrap;"><?= tanggal_indo($t['tanggal']) ?></td>
          <?php if ($user['role'] === 'admin'): ?><td><?= e($t['nama_kasir'] ?? '-') ?></td><?php endif; ?>
          <td style="color:var(--muted);"><?= (int)$t['jumlah_item'] ?> jenis</td>
          <td class="font-mono" style="font-weight:700;"><?= format_rupiah($t['total']) ?></td>
          <td style="text-align:right;">
            <a href="struk.php?id=<?= $t['id'] ?>" style="color:var(--primary);font-weight:600;font-size:12.5px;">
              Lihat struk <i class="bi bi-chevron-right"></i>
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($list)): ?>
        <tr><td colspan="6" style="text-align:center;padding:30px;color:var(--muted);">Belum ada transaksi.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php require 'includes/footer.php'; ?>
