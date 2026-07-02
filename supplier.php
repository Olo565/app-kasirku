<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_admin();

$judul_halaman = 'Supplier';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $nama = trim($_POST['nama'] ?? '');
    $telepon = trim($_POST['telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    if ($nama === '') {
        pesan_flash('gagal', 'Nama supplier wajib diisi.');
    } elseif ($_POST['aksi'] === 'tambah') {
        $stmt = $pdo->prepare("INSERT INTO supplier (nama, telepon, alamat) VALUES (?,?,?)");
        $stmt->execute([$nama, $telepon, $alamat]);
        pesan_flash('sukses', 'Supplier berhasil ditambahkan.');
    } elseif ($_POST['aksi'] === 'ubah') {
        $stmt = $pdo->prepare("UPDATE supplier SET nama=?, telepon=?, alamat=? WHERE id=?");
        $stmt->execute([$nama, $telepon, $alamat, $_POST['id']]);
        pesan_flash('sukses', 'Supplier berhasil diperbarui.');
    }
    redirect('supplier.php');
}

if (isset($_GET['hapus'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM barang WHERE supplier_id = ?");
    $stmt->execute([$_GET['hapus']]);
    if ($stmt->fetchColumn() > 0) {
        pesan_flash('gagal', 'Supplier tidak bisa dihapus karena masih dipakai oleh barang.');
    } else {
        $stmt = $pdo->prepare("DELETE FROM supplier WHERE id = ?");
        $stmt->execute([$_GET['hapus']]);
        pesan_flash('sukses', 'Supplier berhasil dihapus.');
    }
    redirect('supplier.php');
}

$list = $pdo->query("SELECT * FROM supplier ORDER BY nama ASC")->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div>
    <h1 class="page-title">Supplier</h1>
    <p class="page-sub mb-0"><?= count($list) ?> supplier terdaftar</p>
  </div>
  <button class="btn-kasirku" data-bs-toggle="modal" data-bs-target="#modalSupplier" onclick="bukaTambah()">
    <i class="bi bi-plus-lg"></i> Tambah Supplier
  </button>
</div>

<?php tampilkan_flash(); ?>

<div class="table-wrap">
  <table class="table-kasirku">
    <thead><tr><th>Nama Supplier</th><th>Telepon</th><th>Alamat</th><th style="text-align:right;">Aksi</th></tr></thead>
    <tbody>
      <?php foreach ($list as $s): ?>
        <tr>
          <td style="font-weight:600;"><?= e($s['nama']) ?></td>
          <td style="color:var(--muted);"><?= e($s['telepon']) ?></td>
          <td style="color:var(--muted);"><?= e($s['alamat']) ?></td>
          <td style="text-align:right;">
            <button class="btn-icon-sm text-primary" data-bs-toggle="modal" data-bs-target="#modalSupplier"
                    onclick='bukaUbah(<?= json_encode($s) ?>)'><i class="bi bi-pencil"></i></button>
            <a class="btn-icon-sm text-danger" href="supplier.php?hapus=<?= $s['id'] ?>"
               onclick="return confirm('Hapus supplier \'<?= e($s['nama']) ?>\'?')"><i class="bi bi-trash"></i></a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($list)): ?>
        <tr><td colspan="4" style="text-align:center;padding:30px;color:var(--muted);">Belum ada supplier.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<div class="modal fade" id="modalSupplier" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <form method="post">
        <div class="modal-header" style="border-bottom:1px solid var(--border);">
          <h5 class="modal-title font-display" id="judulModalSupplier" style="font-size:16px;">Tambah Supplier</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="aksi" id="aksiSupplier" value="tambah">
          <input type="hidden" name="id" id="idSupplier">
          <label class="form-label-kasirku">Nama Supplier</label>
          <input type="text" name="nama" id="namaSupplier" class="form-control mb-3" required>
          <label class="form-label-kasirku">Telepon</label>
          <input type="text" name="telepon" id="teleponSupplier" class="form-control mb-3">
          <label class="form-label-kasirku">Alamat</label>
          <textarea name="alamat" id="alamatSupplier" class="form-control" rows="2"></textarea>
        </div>
        <div class="modal-footer" style="border-top:none;">
          <button type="submit" class="btn-kasirku w-100 justify-content-center">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function bukaTambah() {
  document.getElementById('judulModalSupplier').textContent = 'Tambah Supplier';
  document.getElementById('aksiSupplier').value = 'tambah';
  document.getElementById('idSupplier').value = '';
  document.getElementById('namaSupplier').value = '';
  document.getElementById('teleponSupplier').value = '';
  document.getElementById('alamatSupplier').value = '';
}
function bukaUbah(data) {
  document.getElementById('judulModalSupplier').textContent = 'Ubah Supplier';
  document.getElementById('aksiSupplier').value = 'ubah';
  document.getElementById('idSupplier').value = data.id;
  document.getElementById('namaSupplier').value = data.nama;
  document.getElementById('teleponSupplier').value = data.telepon;
  document.getElementById('alamatSupplier').value = data.alamat;
}
</script>

<?php require 'includes/footer.php'; ?>
