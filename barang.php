<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_admin();

$judul_halaman = 'Data Barang';

// --- proses tambah / ubah ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $kode = trim($_POST['kode'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $kategori_id = $_POST['kategori_id'] ?: null;
    $supplier_id = $_POST['supplier_id'] ?: null;
    $harga_beli = (float)($_POST['harga_beli'] ?? 0);
    $harga_jual = (float)($_POST['harga_jual'] ?? 0);
    $stok_min = (int)($_POST['stok_min'] ?? 5);

    if ($nama === '' || $kode === '') {
        pesan_flash('gagal', 'Kode dan nama barang wajib diisi.');
    } elseif ($_POST['aksi'] === 'tambah') {
        $stok = (int)($_POST['stok'] ?? 0);
        try {
            $stmt = $pdo->prepare("INSERT INTO barang (kode, nama, kategori_id, supplier_id, harga_beli, harga_jual, stok, stok_min) VALUES (?,?,?,?,?,?,?,?)");
            $stmt->execute([$kode, $nama, $kategori_id, $supplier_id, $harga_beli, $harga_jual, $stok, $stok_min]);
            pesan_flash('sukses', 'Barang berhasil ditambahkan.');
        } catch (PDOException $e) {
            pesan_flash('gagal', 'Kode barang sudah dipakai barang lain.');
        }
    } elseif ($_POST['aksi'] === 'ubah') {
        try {
            $stmt = $pdo->prepare("UPDATE barang SET kode=?, nama=?, kategori_id=?, supplier_id=?, harga_beli=?, harga_jual=?, stok_min=? WHERE id=?");
            $stmt->execute([$kode, $nama, $kategori_id, $supplier_id, $harga_beli, $harga_jual, $stok_min, $_POST['id']]);
            pesan_flash('sukses', 'Barang berhasil diperbarui.');
        } catch (PDOException $e) {
            pesan_flash('gagal', 'Kode barang sudah dipakai barang lain.');
        }
    }
    redirect('barang.php');
}

if (isset($_GET['hapus'])) {
    $stmt = $pdo->prepare("DELETE FROM barang WHERE id = ?");
    $stmt->execute([$_GET['hapus']]);
    pesan_flash('sukses', 'Barang berhasil dihapus.');
    redirect('barang.php');
}

$cari = trim($_GET['cari'] ?? '');
$sql = "SELECT b.*, k.nama AS nama_kategori, s.nama AS nama_supplier
        FROM barang b
        LEFT JOIN kategori k ON k.id = b.kategori_id
        LEFT JOIN supplier s ON s.id = b.supplier_id";
$params = [];
if ($cari !== '') {
    $sql .= " WHERE b.nama LIKE ? OR b.kode LIKE ?";
    $params = ["%$cari%", "%$cari%"];
}
$sql .= " ORDER BY b.nama ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$list = $stmt->fetchAll();

$kategoriList = $pdo->query("SELECT * FROM kategori ORDER BY nama")->fetchAll();
$supplierList = $pdo->query("SELECT * FROM supplier ORDER BY nama")->fetchAll();
$kodeBaru = generate_kode_barang($pdo);

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div>
    <h1 class="page-title">Data Barang</h1>
    <p class="page-sub mb-0"><?= count($list) ?> produk terdaftar</p>
  </div>
  <button class="btn-kasirku" data-bs-toggle="modal" data-bs-target="#modalBarang" onclick="bukaTambah()">
    <i class="bi bi-plus-lg"></i> Tambah Barang
  </button>
</div>

<?php tampilkan_flash(); ?>

<form method="get" class="mb-3" style="max-width:320px;">
  <div class="input-group">
    <span class="input-group-text bg-white" style="border-radius:9px 0 0 9px;border-color:var(--border);"><i class="bi bi-search" style="color:var(--muted);"></i></span>
    <input type="text" name="cari" class="form-control" style="border-radius:0 9px 9px 0;" placeholder="Cari nama atau kode barang..." value="<?= e($cari) ?>">
  </div>
</form>

<div class="table-wrap">
  <table class="table-kasirku">
    <thead>
      <tr>
        <th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Supplier</th>
        <th>Harga Beli</th><th>Harga Jual</th><th>Stok</th><th style="text-align:right;">Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($list as $b): ?>
        <tr>
          <td class="font-mono" style="color:var(--muted);font-size:12px;"><?= e($b['kode']) ?></td>
          <td style="font-weight:600;"><?= e($b['nama']) ?></td>
          <td style="color:var(--muted);"><?= e($b['nama_kategori'] ?? '-') ?></td>
          <td style="color:var(--muted);"><?= e($b['nama_supplier'] ?? '-') ?></td>
          <td class="font-mono"><?= format_rupiah($b['harga_beli']) ?></td>
          <td class="font-mono" style="font-weight:600;"><?= format_rupiah($b['harga_jual']) ?></td>
          <td><span class="badge-kasirku <?= $b['stok'] <= $b['stok_min'] ? 'badge-danger' : 'badge-muted' ?>"><?= (int)$b['stok'] ?></span></td>
          <td style="text-align:right;">
            <button class="btn-icon-sm text-primary" data-bs-toggle="modal" data-bs-target="#modalBarang"
                    onclick='bukaUbah(<?= json_encode($b) ?>)'><i class="bi bi-pencil"></i></button>
            <a class="btn-icon-sm text-danger" href="barang.php?hapus=<?= $b['id'] ?>"
               onclick="return confirm('Hapus barang \'<?= e($b['nama']) ?>\'?')"><i class="bi bi-trash"></i></a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($list)): ?>
        <tr><td colspan="8" style="text-align:center;padding:30px;color:var(--muted);">Barang tidak ditemukan.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Modal tambah/ubah barang -->
<div class="modal fade" id="modalBarang" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <form method="post">
        <div class="modal-header" style="border-bottom:1px solid var(--border);">
          <h5 class="modal-title font-display" id="judulModalBarang" style="font-size:16px;">Tambah Barang</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="aksi" id="aksiBarang" value="tambah">
          <input type="hidden" name="id" id="idBarang">

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label-kasirku">Kode Barang</label>
              <input type="text" name="kode" id="kodeBarang" class="form-control" required>
            </div>
            <div class="col-6" id="wrapStokAwal">
              <label class="form-label-kasirku">Stok Awal</label>
              <input type="number" name="stok" id="stokBarang" class="form-control" min="0" value="0">
            </div>
          </div>

          <label class="form-label-kasirku">Nama Barang</label>
          <input type="text" name="nama" id="namaBarang" class="form-control mb-3" required>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label-kasirku">Kategori</label>
              <select name="kategori_id" id="kategoriBarang" class="form-select">
                <?php foreach ($kategoriList as $k): ?>
                  <option value="<?= $k['id'] ?>"><?= e($k['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label-kasirku">Supplier</label>
              <select name="supplier_id" id="supplierBarang" class="form-select">
                <?php foreach ($supplierList as $s): ?>
                  <option value="<?= $s['id'] ?>"><?= e($s['nama']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label-kasirku">Harga Beli</label>
              <input type="number" name="harga_beli" id="hargaBeliBarang" class="form-control" min="0">
            </div>
            <div class="col-6">
              <label class="form-label-kasirku">Harga Jual</label>
              <input type="number" name="harga_jual" id="hargaJualBarang" class="form-control" min="0">
            </div>
          </div>

          <label class="form-label-kasirku">Stok Minimum (batas peringatan)</label>
          <input type="number" name="stok_min" id="stokMinBarang" class="form-control" min="0" value="5">
          <div class="form-text" id="catatanStok" style="font-size:11.5px;">Untuk menambah/mengurangi stok barang yang sudah ada, gunakan menu <strong>Manajemen Stok</strong>.</div>
        </div>
        <div class="modal-footer" style="border-top:none;">
          <button type="submit" class="btn-kasirku w-100 justify-content-center">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const kodeBarangBaru = <?= json_encode($kodeBaru) ?>;

function bukaTambah() {
  document.getElementById('judulModalBarang').textContent = 'Tambah Barang';
  document.getElementById('aksiBarang').value = 'tambah';
  document.getElementById('idBarang').value = '';
  document.getElementById('kodeBarang').value = kodeBarangBaru;
  document.getElementById('namaBarang').value = '';
  document.getElementById('stokBarang').value = 0;
  document.getElementById('hargaBeliBarang').value = '';
  document.getElementById('hargaJualBarang').value = '';
  document.getElementById('stokMinBarang').value = 5;
  document.getElementById('wrapStokAwal').style.display = '';
  document.getElementById('catatanStok').style.display = 'none';
}
function bukaUbah(data) {
  document.getElementById('judulModalBarang').textContent = 'Ubah Barang';
  document.getElementById('aksiBarang').value = 'ubah';
  document.getElementById('idBarang').value = data.id;
  document.getElementById('kodeBarang').value = data.kode;
  document.getElementById('namaBarang').value = data.nama;
  document.getElementById('kategoriBarang').value = data.kategori_id;
  document.getElementById('supplierBarang').value = data.supplier_id;
  document.getElementById('hargaBeliBarang').value = data.harga_beli;
  document.getElementById('hargaJualBarang').value = data.harga_jual;
  document.getElementById('stokMinBarang').value = data.stok_min;
  document.getElementById('wrapStokAwal').style.display = 'none';
  document.getElementById('catatanStok').style.display = '';
}
</script>

<?php require 'includes/footer.php'; ?>
