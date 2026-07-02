<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_admin();

$judul_halaman = 'Laporan';
$periode = in_array($_GET['periode'] ?? '', ['harian', 'mingguan', 'bulanan']) ? $_GET['periode'] : 'harian';

// --- format pengelompokan sesuai periode ---
if ($periode === 'harian') {
    $formatGroup = "DATE(tanggal)";
    $formatLabel = "%d %b";
} elseif ($periode === 'mingguan') {
    $formatGroup = "YEARWEEK(tanggal, 3)";
    $formatLabel = "'Minggu ke-' WEEK(tanggal,3)";
} else {
    $formatGroup = "DATE_FORMAT(tanggal, '%Y-%m')";
    $formatLabel = "%b %Y";
}

$stmt = $pdo->query("
    SELECT $formatGroup AS kelompok, DATE_FORMAT(MIN(tanggal), '$formatLabel') AS label, SUM(total) AS total
    FROM transaksi
    GROUP BY kelompok
    ORDER BY kelompok DESC
    LIMIT 12
");
$grafik = array_reverse($stmt->fetchAll());

// --- ringkasan umum ---
$totalPenjualan = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM transaksi")->fetchColumn();
$totalUntung = (float)$pdo->query("
    SELECT COALESCE(SUM((harga_jual - harga_beli) * qty),0) FROM detail_transaksi
")->fetchColumn();

// --- barang terlaris ---
$terlaris = $pdo->query("
    SELECT nama_barang, SUM(qty) AS total_qty
    FROM detail_transaksi
    GROUP BY nama_barang
    ORDER BY total_qty DESC
    LIMIT 5
")->fetchAll();

// --- stok hampir habis ---
$stokMenipis = $pdo->query("SELECT nama, stok, stok_min FROM barang WHERE stok <= stok_min ORDER BY stok ASC")->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<h1 class="page-title">Laporan Penjualan</h1>
<p class="page-sub">Ringkasan performa penjualan toko.</p>

<div class="d-flex gap-2 mb-3">
  <?php foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $key => $label): ?>
    <a href="laporan.php?periode=<?= $key ?>"
       class="<?= $periode === $key ? 'btn-kasirku' : 'btn-kasirku-outline' ?>"
       style="border-radius:999px;padding:7px 16px;font-size:12.5px;text-decoration:none;"><?= $label ?></a>
  <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-md-4">
    <div class="stat-card">
      <div class="icon-badge" style="background:rgba(15,74,62,.12);"><i class="bi bi-wallet2" style="color:var(--primary);"></i></div>
      <div class="label">Total Penjualan</div>
      <div class="value"><?= format_rupiah($totalPenjualan) ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="icon-badge" style="background:rgba(227,166,59,.18);"><i class="bi bi-graph-up-arrow" style="color:var(--accent);"></i></div>
      <div class="label">Total Keuntungan</div>
      <div class="value"><?= format_rupiah($totalUntung) ?></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="stat-card">
      <div class="icon-badge" style="background:rgba(27,111,92,.14);"><i class="bi bi-star" style="color:var(--primary-light);"></i></div>
      <div class="label">Barang Terlaris</div>
      <div class="value" style="font-size:16px;"><?= e($terlaris[0]['nama_barang'] ?? '-') ?></div>
      <div class="sub"><?= isset($terlaris[0]) ? (int)$terlaris[0]['total_qty'] . ' unit terjual' : '' ?></div>
    </div>
  </div>
</div>

<div class="row g-3 row-responsive">
  <div class="col-lg-7">
    <div class="card-kasirku">
      <div class="font-display" style="font-size:14px;margin-bottom:14px;text-transform:capitalize;">Penjualan <?= $periode ?></div>
      <canvas id="grafikLaporan" height="120"></canvas>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-kasirku mb-3">
      <div class="font-display" style="font-size:14px;margin-bottom:12px;">5 Barang Terlaris</div>
      <?php foreach ($terlaris as $i => $t): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);">
          <div style="display:flex;align-items:center;gap:8px;">
            <span class="font-mono" style="font-size:11px;color:var(--muted);width:16px;"><?= $i + 1 ?></span>
            <span style="font-size:12.5px;font-weight:600;"><?= e($t['nama_barang']) ?></span>
          </div>
          <span class="badge-kasirku badge-accent"><?= (int)$t['total_qty'] ?> unit</span>
        </div>
      <?php endforeach; ?>
      <?php if (empty($terlaris)): ?>
        <div style="font-size:12.5px;color:var(--muted);">Belum ada data penjualan.</div>
      <?php endif; ?>
    </div>

    <div class="card-kasirku">
      <div class="font-display" style="font-size:14px;margin-bottom:12px;"><i class="bi bi-exclamation-triangle" style="color:var(--danger);"></i> Stok Hampir Habis</div>
      <?php foreach ($stokMenipis as $s): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px solid var(--border);">
          <span style="font-size:12.5px;font-weight:600;"><?= e($s['nama']) ?></span>
          <span class="badge-kasirku badge-danger"><?= (int)$s['stok'] ?></span>
        </div>
      <?php endforeach; ?>
      <?php if (empty($stokMenipis)): ?>
        <div style="font-size:12.5px;color:var(--muted);">Semua stok aman.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('grafikLaporan'), {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($grafik, 'label')) ?>,
    datasets: [{
      data: <?= json_encode(array_map('floatval', array_column($grafik, 'total'))) ?>,
      backgroundColor: '#E3A63B',
      borderRadius: 5,
      maxBarThickness: 44
    }]
  },
  options: {
    plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => 'Rp' + c.parsed.y.toLocaleString('id-ID') } } },
    scales: {
      y: { ticks: { callback: (v) => (v/1000) + 'k', font: { family: 'IBM Plex Mono', size: 10 } }, grid: { color: '#DEE5DA' } },
      x: { ticks: { font: { family: 'IBM Plex Mono', size: 10 } }, grid: { display: false } }
    }
  }
});
</script>

<?php require 'includes/footer.php'; ?>
