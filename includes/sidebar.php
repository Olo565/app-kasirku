<?php
$halaman_sekarang = basename($_SERVER['PHP_SELF']);
$peran = $_SESSION['role'] ?? 'kasir';

// hitung jumlah barang stok menipis untuk lencana di menu
$jumlah_stok_menipis = 0;
if (isset($pdo)) {
    $jumlah_stok_menipis = (int)$pdo->query("SELECT COUNT(*) FROM barang WHERE stok <= stok_min")->fetchColumn();
}

$menu = [
    ['file' => 'dashboard.php', 'label' => 'Dashboard',   'icon' => 'bi-grid-1x2',      'roles' => ['admin','kasir']],
    ['file' => 'transaksi.php', 'label' => 'Transaksi',   'icon' => 'bi-cart3',         'roles' => ['admin','kasir']],
    ['file' => 'riwayat.php',   'label' => 'Riwayat',     'icon' => 'bi-clock-history',  'roles' => ['admin','kasir']],
    ['file' => 'barang.php',    'label' => 'Data Barang', 'icon' => 'bi-box-seam',       'roles' => ['admin'], 'badge' => $jumlah_stok_menipis],
    ['file' => 'stok.php',      'label' => 'Manajemen Stok', 'icon' => 'bi-arrow-left-right', 'roles' => ['admin']],
    ['file' => 'kategori.php',  'label' => 'Kategori',    'icon' => 'bi-tags',           'roles' => ['admin']],
    ['file' => 'supplier.php',  'label' => 'Supplier',    'icon' => 'bi-truck',          'roles' => ['admin']],
    ['file' => 'laporan.php',   'label' => 'Laporan',     'icon' => 'bi-bar-chart-line', 'roles' => ['admin']],
    ['file' => 'profil.php',    'label' => 'Pengaturan Akun', 'icon' => 'bi-gear',       'roles' => ['admin','kasir']],
];
?>
<div class="app-sidebar">
  <div class="brand">
    <div class="logo"><i class="bi bi-receipt"></i></div>
    <span>Kasirku</span>
  </div>

  <nav>
    <?php foreach ($menu as $m): ?>
      <?php if (!in_array($peran, $m['roles'])) continue; ?>
      <a href="<?= $m['file'] ?>" class="nav-link <?= $halaman_sekarang === $m['file'] ? 'active' : '' ?>">
        <i class="bi <?= $m['icon'] ?>"></i>
        <?= e($m['label']) ?>
        <?php if (!empty($m['badge'])): ?>
          <span class="nav-badge"><?= (int)$m['badge'] ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="nama"><?= e($_SESSION['nama'] ?? '') ?></div>
    <div class="role"><?= e($_SESSION['role'] ?? '') ?></div>
    <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Keluar</a>
  </div>
</div>
<div class="app-content">
