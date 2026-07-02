<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_login();

$user = user_sekarang();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT t.*, u.nama AS nama_kasir
    FROM transaksi t
    LEFT JOIN users u ON u.id = t.user_id
    WHERE t.id = ?
");
$stmt->execute([$id]);
$tx = $stmt->fetch();

if (!$tx) {
    pesan_flash('gagal', 'Transaksi tidak ditemukan.');
    redirect('riwayat.php');
}

// kasir hanya boleh melihat struk transaksinya sendiri
if ($user['role'] !== 'admin' && (int)$tx['user_id'] !== (int)$user['id']) {
    pesan_flash('gagal', 'Kamu tidak punya akses ke struk ini.');
    redirect('riwayat.php');
}

$stmt = $pdo->prepare("SELECT * FROM detail_transaksi WHERE transaksi_id = ?");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$judul_halaman = 'Struk ' . $tx['kode_transaksi'];
require 'includes/header.php';
?>
<div class="app-content" style="width:100%;padding:30px 16px;">

  <div class="no-print" style="max-width:300px;margin:0 auto 14px;display:flex;gap:10px;">
    <button onclick="window.print()" class="btn-kasirku flex-fill justify-content-center"><i class="bi bi-printer"></i> Cetak</button>
    <a href="riwayat.php" class="btn-kasirku-outline flex-fill text-center" style="text-decoration:none;">Kembali</a>
  </div>

  <div class="struk-cetak">
    <div class="toko-nama">TOKO NUSANTARA</div>
    <div class="toko-info">Jl. Melati No. 8, Semarang</div>
    <div class="toko-info"><?= e($tx['kode_transaksi']) ?> • <?= tanggal_indo($tx['tanggal']) ?></div>
    <div class="toko-info">Kasir: <?= e($tx['nama_kasir'] ?? '-') ?></div>

    <div class="barcode-rule my-2"></div>

    <div>
      <?php foreach ($items as $it): ?>
        <div style="margin-bottom:4px;">
          <div><?= e($it['nama_barang']) ?></div>
          <div style="display:flex;justify-content:space-between;color:var(--muted);">
            <span><?= (int)$it['qty'] ?> x <?= format_rupiah($it['harga_jual']) ?></span>
            <span><?= format_rupiah($it['subtotal']) ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div style="border-top:1px dashed var(--border);padding-top:8px;margin-top:6px;">
      <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><span><?= format_rupiah($tx['subtotal']) ?></span></div>
      <?php if ($tx['diskon'] > 0): ?>
        <div style="display:flex;justify-content:space-between;"><span>Diskon</span><span>-<?= format_rupiah($tx['diskon']) ?></span></div>
      <?php endif; ?>
      <div style="display:flex;justify-content:space-between;font-weight:700;font-size:13.5px;margin:4px 0;"><span>TOTAL</span><span><?= format_rupiah($tx['total']) ?></span></div>
      <div style="display:flex;justify-content:space-between;color:var(--muted);"><span>Bayar</span><span><?= format_rupiah($tx['bayar']) ?></span></div>
      <div style="display:flex;justify-content:space-between;color:var(--muted);"><span>Kembali</span><span><?= format_rupiah($tx['kembalian']) ?></span></div>
    </div>

    <div style="text-align:center;margin-top:12px;color:var(--muted);font-size:10.5px;">— Terima kasih telah berbelanja —</div>
  </div>
</div>
</div><!-- /.app-shell -->
</body>
</html>
