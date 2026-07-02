<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_admin();

$judul_halaman = 'Kategori';

// --- proses tambah / ubah ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $nama = trim($_POST['nama'] ?? '');
    if ($nama === '') {
        pesan_flash('gagal', 'Nama kategori wajib diisi.');
    } elseif ($_POST['aksi'] === 'tambah') {
        $stmt = $pdo->prepare("INSERT INTO kategori (nama) VALUES (?)");
        $stmt->execute([$nama]);
        pesan_flash('sukses', 'Kategori berhasil ditambahkan.');
    } elseif ($_POST['aksi'] === 'ubah') {
        $stmt = $pdo->prepare("UPDATE kategori SET nama = ? WHERE id = ?");
        $stmt->execute([$nama, $_POST['id']]);
        pesan_flash('sukses', 'Kategori berhasil diperbarui.');
    }
    redirect('kategori.php');
}

// --- proses hapus ---
if (isset($_GET['hapus'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM barang WHERE kategori_id = ?");
    $stmt->execute([$_GET['hapus']]);
    if ($stmt->fetchColumn() > 0) {
        pesan_flash('gagal', 'Kategori tidak bisa dihapus karena masih dipakai oleh barang.');
    } else {
        $stmt = $pdo->prepare("DELETE FROM kategori WHERE id = ?");
        $stmt->execute([$_GET['hapus']]);
        pesan_flash('sukses', 'Kategori berhasil dihapus.');
    }
    redirect('kategori.php');
}

$list = $pdo->query("SELECT * FROM kategori ORDER BY nama ASC")->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <div>
    <h1 class="page-title">Kategori</h1>
    <p class="page-sub mb-0"><?= count($list) ?> kategori terdaftar</p>
  </div>
  <button class="btn-kasirku" data-bs-toggle="modal" data-bs-target="#modalKategori" onclick="bukaTambah()">
    <i class="bi bi-plus-lg"></i> Tambah Kategori
  </button>
</div>

<?php tampilkan_flash(); ?>

<div class="table-wrap">
  <table class="table-kasirku">
    <thead><tr><th>Nama Kategori</th><th style="text-align:right;">Aksi</th></tr></thead>
    <tbody>
      <?php foreach ($list as $k): ?>
        <tr>
          <td style="font-weight:600;"><?= e($k['nama']) ?></td>
          <td style="text-align:right;">
            <button class="btn-icon-sm text-primary" data-bs-toggle="modal" data-bs-target="#modalKategori"
                    onclick='bukaUbah(<?= json_encode($k) ?>)'><i class="bi bi-pencil"></i></button>
            <a class="btn-icon-sm text-danger" href="kategori.php?hapus=<?= $k['id'] ?>"
               onclick="return confirm('Hapus kategori \'<?= e($k['nama']) ?>\'?')"><i class="bi bi-trash"></i></a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($list)): ?>
        <tr><td colspan="2" style="text-align:center;padding:30px;color:var(--muted);">Belum ada kategori.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<!-- Modal -->
<div class="modal fade" id="modalKategori" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <form method="post">
        <div class="modal-header" style="border-bottom:1px solid var(--border);">
          <h5 class="modal-title font-display" id="judulModalKategori" style="font-size:16px;">Tambah Kategori</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="aksi" id="aksiKategori" value="tambah">
          <input type="hidden" name="id" id="idKategori">
          <label class="form-label-kasirku">Nama Kategori</label>
          <input type="text" name="nama" id="namaKategori" class="form-control" required>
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
  document.getElementById('judulModalKategori').textContent = 'Tambah Kategori';
  document.getElementById('aksiKategori').value = 'tambah';
  document.getElementById('idKategori').value = '';
  document.getElementById('namaKategori').value = '';
}
function bukaUbah(data) {
  document.getElementById('judulModalKategori').textContent = 'Ubah Kategori';
  document.getElementById('aksiKategori').value = 'ubah';
  document.getElementById('idKategori').value = data.id;
  document.getElementById('namaKategori').value = data.nama;
}
</script>

<?php require 'includes/footer.php'; ?>
