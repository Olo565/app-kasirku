<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_login();

$judul_halaman = 'Dashboard';
$user = user_sekarang();

// --- statistik hari ini ---
$hariIni = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) jumlah, COALESCE(SUM(total),0) total FROM transaksi WHERE DATE(tanggal) = ?");
$stmt->execute([$hariIni]);
$ringkasHariIni = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT COALESCE(SUM((dt.harga_jual - dt.harga_beli) * dt.qty),0) untung
    FROM detail_transaksi dt
    JOIN transaksi t ON t.id = dt.transaksi_id
    WHERE DATE(t.tanggal) = ?
");
$stmt->execute([$hariIni]);
$untungHariIni = $stmt->fetchColumn();

$totalTransaksi = (int)$pdo->query("SELECT COUNT(*) FROM transaksi")->fetchColumn();

// --- stok menipis ---
$stokMenipis = $pdo->query("SELECT * FROM barang WHERE stok <= stok_min ORDER BY stok ASC")->fetchAll();

// --- grafik 6 hari terakhir ---
$labelHari = [];
$dataHari = [];
for ($i = 5; $i >= 0; $i--) {
    $tgl = date('Y-m-d', strtotime("-$i day"));
    $labelHari[] = date('d M', strtotime($tgl));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM transaksi WHERE DATE(tanggal) = ?");
    $stmt->execute([$tgl]);
    $dataHari[] = (float)$stmt->fetchColumn();
}

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<h1 class="page-title">Dashboard</h1>
<p class="page-sub">Ringkasan toko — <?= tanggal_indo(date('Y-m-d'), false) ?></p>

<?php tampilkan_flash(); ?>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon-badge" style="background:rgba(15,74,62,.12);"><i class="bi bi-wallet2" style="color:var(--primary);"></i></div>
      <div class="label">Penjualan Hari Ini</div>
      <div class="value"><?= format_rupiah($ringkasHariIni['total']) ?></div>
      <div class="sub"><?= (int)$ringkasHariIni['jumlah'] ?> transaksi</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon-badge" style="background:rgba(227,166,59,.18);"><i class="bi bi-graph-up-arrow" style="color:var(--accent);"></i></div>
      <div class="label">Keuntungan Hari Ini</div>
      <div class="value"><?= format_rupiah($untungHariIni) ?></div>
      <div class="sub">estimasi kotor</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon-badge" style="background:rgba(27,111,92,.14);"><i class="bi bi-cart3" style="color:var(--primary-light);"></i></div>
      <div class="label">Total Transaksi</div>
      <div class="value"><?= $totalTransaksi ?></div>
      <div class="sub">sepanjang riwayat</div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon-badge" style="background:rgba(193,80,63,.14);"><i class="bi bi-exclamation-triangle" style="color:var(--danger);"></i></div>
      <div class="label">Stok Menipis</div>
      <div class="value"><?= count($stokMenipis) ?></div>
      <div class="sub">perlu restok</div>
    </div>
  </div>
</div>

<div class="row g-3 row-responsive">
  <div class="col-lg-7">
    <div class="card-kasirku">
      <div class="font-display" style="font-size:14px;margin-bottom:14px;">Penjualan 6 Hari Terakhir</div>
      <canvas id="grafikPenjualan" height="110"></canvas>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-kasirku">
      <div class="font-display" style="font-size:14px;margin-bottom:12px;display:flex;align-items:center;gap:6px;">
        <i class="bi bi-exclamation-triangle" style="color:var(--danger);"></i> Stok Menipis
      </div>
      <?php if (empty($stokMenipis)): ?>
        <div style="font-size:12.5px;color:var(--muted);">Semua stok aman.</div>
      <?php endif; ?>
      <?php foreach ($stokMenipis as $b): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);">
          <div>
            <div style="font-size:13px;font-weight:600;"><?= e($b['nama']) ?></div>
            <div style="font-size:11px;color:var(--muted);">min. <?= (int)$b['stok_min'] ?> unit</div>
          </div>
          <span class="badge-kasirku badge-danger"><?= (int)$b['stok'] ?> tersisa</span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('grafikPenjualan');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?= json_encode($labelHari) ?>,
    datasets: [{
      label: 'Penjualan',
      data: <?= json_encode($dataHari) ?>,
      backgroundColor: '#0F4A3E',
      borderRadius: 5,
      maxBarThickness: 40
    }]
  },
  options: {
    plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => 'Rp' + c.parsed.y.toLocaleString('id-ID') } } },
    scales: {
      y: { ticks: { callback: (v) => (v/1000) + 'k', font: { family: 'IBM Plex Mono', size: 10 } }, grid: { color: '#DEE5DA' } },
      x: { ticks: { font: { family: 'IBM Plex Mono', size: 10.5 } }, grid: { display: false } }
    }
  }
});
</script>

<?php require 'includes/footer.php'; ?>
