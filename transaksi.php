<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_login();

$judul_halaman = 'Transaksi';

$barangList = $pdo->query("SELECT id, kode, nama, harga_jual, stok FROM barang WHERE stok > 0 ORDER BY nama ASC")->fetchAll();

require 'includes/header.php';
require 'includes/sidebar.php';
?>

<h1 class="page-title">Transaksi Penjualan</h1>
<p class="page-sub">Cari barang atau scan barcode, masukkan ke keranjang, lalu selesaikan pembayaran.</p>

<?php tampilkan_flash(); ?>

<div class="pos-grid">
  <!-- daftar barang -->
  <div>
    <div class="input-group mb-2">
      <span class="input-group-text bg-white" style="border-radius:9px 0 0 9px;border-color:var(--border);"><i class="bi bi-upc-scan" style="color:var(--muted);"></i></span>
      <input type="text" id="inputCari" class="form-control" placeholder="Scan barcode, atau ketik nama/kode barang..." autofocus autocomplete="off">
      <button type="button" id="tombolKamera" class="btn-kasirku-outline" style="border-radius:0 9px 9px 0;border-left:none;">
        <i class="bi bi-camera"></i> Scan Kamera
      </button>
    </div>

    <div id="panelKamera" style="display:none;background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:12px;margin-bottom:12px;">
      <div id="pembacaKamera" style="width:100%;max-width:360px;margin:0 auto;border-radius:10px;overflow:hidden;"></div>
      <div id="statusKamera" style="text-align:center;font-size:12px;color:var(--muted);margin-top:8px;">Meminta izin akses kamera...</div>
      <div id="wrapZoom" style="display:none;max-width:360px;margin:10px auto 0;">
        <label class="form-label-kasirku" style="text-align:center;display:block;">Perbesar (zoom) — geser kalau barcode masih buram</label>
        <input type="range" id="sliderZoom" style="width:100%;">
      </div>
      <button type="button" id="tombolTutupKamera" class="btn-kasirku-outline w-100 justify-content-center mt-2">Tutup Kamera</button>
    </div>

    <div id="pesanScan" style="min-height:20px;font-size:12px;font-weight:600;margin-bottom:10px;"></div>
    <div id="gridBarang" class="barang-pos-grid"></div>
    <div id="pesanKosong" style="display:none;text-align:center;color:var(--muted);padding:30px;font-size:13px;">Barang tidak ditemukan.</div>
  </div>

  <!-- keranjang -->
  <div>
    <div class="card-kasirku" style="position:sticky;top:16px;">
      <div class="font-display d-flex align-items-center gap-2" style="font-size:14px;margin-bottom:12px;">
        <i class="bi bi-cart3"></i> Keranjang (<span id="jumlahItem">0</span>)
      </div>

      <div id="isiKeranjang" style="max-height:260px;overflow-y:auto;"></div>
      <div id="keranjangKosong" style="text-align:center;color:var(--muted);padding:16px 0;font-size:12.5px;">Belum ada barang dipilih.</div>

      <form method="post" action="transaksi_proses.php" id="formTransaksi">
        <input type="hidden" name="keranjang_json" id="keranjangJson">

        <div style="margin-top:14px;border-top:1px dashed var(--border);padding-top:12px;">
          <div class="d-flex justify-content-between mb-2" style="font-size:13px;">
            <span style="color:var(--muted);">Subtotal</span>
            <span class="font-mono" id="tampilSubtotal">Rp0</span>
          </div>
          <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:13px;">
            <span style="color:var(--muted);">Diskon</span>
            <input type="number" name="diskon" id="inputDiskon" class="form-control font-mono" style="width:110px;padding:5px 8px;text-align:right;" value="0" min="0">
          </div>
          <div class="d-flex justify-content-between font-display" style="font-size:17px;font-weight:700;margin:10px 0;">
            <span>Total</span><span id="tampilTotal">Rp0</span>
          </div>

          <label class="form-label-kasirku">Uang Diterima</label>
          <input type="number" name="bayar" id="inputBayar" class="form-control font-mono mb-2" placeholder="0" min="0">

          <div class="d-flex justify-content-between mb-3" style="font-size:13px;">
            <span style="color:var(--muted);">Kembalian</span>
            <span class="font-mono" id="tampilKembalian" style="font-weight:700;">Rp0</span>
          </div>

          <button type="submit" id="tombolBayar" class="btn-kasirku w-100 justify-content-center" disabled>
            <i class="bi bi-printer"></i> Simpan &amp; Cetak Struk
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
const semuaBarang = <?= json_encode($barangList) ?>;
let keranjang = []; // {id, nama, harga, qty, stokTersedia}

const gridBarang = document.getElementById('gridBarang');
const inputCari = document.getElementById('inputCari');
const pesanKosong = document.getElementById('pesanKosong');
const pesanScan = document.getElementById('pesanScan');

function formatRupiah(n) {
  return 'Rp' + Math.round(n).toLocaleString('id-ID');
}

function tampilkanPesanScan(teks, jenis) {
  pesanScan.textContent = teks;
  pesanScan.style.color = jenis === 'sukses' ? 'var(--primary)' : (jenis === 'gagal' ? 'var(--danger)' : 'var(--muted)');
  if (pesanScan._timer) clearTimeout(pesanScan._timer);
  pesanScan._timer = setTimeout(() => { pesanScan.textContent = ''; }, 2200);
}

// Kotak pencarian harus selalu siap menerima input scanner (seperti kasir Indomaret/Alfamart).
// Scanner USB berperan sebagai "keyboard" yang mengetik kode lalu menekan Enter secara otomatis.
function fokuskanPencarian() {
  inputCari.focus();
}

function renderGrid(daftar) {
  gridBarang.innerHTML = '';
  pesanKosong.style.display = daftar.length === 0 ? 'block' : 'none';
  daftar.forEach(b => {
    const diKeranjang = keranjang.find(k => k.id === b.id);
    const sisaStok = b.stok - (diKeranjang ? diKeranjang.qty : 0);
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'barang-pos-card';
    btn.disabled = sisaStok <= 0;
    btn.innerHTML = `
      <div class="nama">${b.nama}</div>
      <div class="font-mono" style="font-size:10px;color:var(--muted);">${b.kode}</div>
      <div class="harga">${formatRupiah(b.harga_jual)}</div>
      <div class="stok">stok ${sisaStok}</div>`;
    btn.onclick = () => { tambahKeKeranjang(b); fokuskanPencarian(); };
    gridBarang.appendChild(btn);
  });
}

function cariBarang(kata) {
  kata = kata.toLowerCase().trim();
  if (!kata) return semuaBarang;
  return semuaBarang.filter(b => b.nama.toLowerCase().includes(kata) || b.kode.includes(kata));
}

inputCari.addEventListener('input', () => renderGrid(cariBarang(inputCari.value)));

// --- Dukungan scan barcode ---
// Scanner mengirim seluruh kode + Enter dalam hitungan milidetik, jadi kita
// cukup menunggu tombol Enter ditekan lalu mencocokkan kode PERSIS ke database.
// Kalau kode tidak cocok, tetap fallback ke pencarian nama biasa (mode manual).
inputCari.addEventListener('keydown', (e) => {
  if (e.key !== 'Enter') return;
  e.preventDefault();
  const nilai = inputCari.value.trim();
  if (nilai === '') return;

  const cocokKode = semuaBarang.find(b => b.kode === nilai);
  if (cocokKode) {
    tambahKeKeranjang(cocokKode);
    tampilkanPesanScan('✓ ' + cocokKode.nama + ' ditambahkan', 'sukses');
    inputCari.value = '';
    renderGrid(semuaBarang);
  } else {
    const hasilCari = cariBarang(nilai);
    if (hasilCari.length === 1) {
      // hanya 1 hasil cocok dari nama -> langsung tambahkan, memudahkan input manual cepat
      tambahKeKeranjang(hasilCari[0]);
      tampilkanPesanScan('✓ ' + hasilCari[0].nama + ' ditambahkan', 'sukses');
      inputCari.value = '';
      renderGrid(semuaBarang);
    } else if (hasilCari.length === 0) {
      tampilkanPesanScan('✗ Kode/nama "' + nilai + '" tidak ditemukan', 'gagal');
    } else {
      tampilkanPesanScan(hasilCari.length + ' barang cocok — pilih dari daftar di bawah', 'info');
    }
  }
});

function tambahKeKeranjang(b) {
  const existing = keranjang.find(k => k.id === b.id);
  if (existing) {
    if (existing.qty >= b.stok) return;
    existing.qty += 1;
  } else {
    keranjang.push({ id: b.id, nama: b.nama, harga: b.harga_jual, qty: 1, stokTersedia: b.stok });
  }
  renderSemua();
}

function ubahQty(id, delta) {
  const item = keranjang.find(k => k.id === id);
  if (!item) return;
  const qtyBaru = item.qty + delta;
  if (qtyBaru < 1 || qtyBaru > item.stokTersedia) return;
  item.qty = qtyBaru;
  renderSemua();
  fokuskanPencarian();
}

function hapusItem(id) {
  keranjang = keranjang.filter(k => k.id !== id);
  renderSemua();
  fokuskanPencarian();
}

function renderKeranjang() {
  const wrap = document.getElementById('isiKeranjang');
  const kosong = document.getElementById('keranjangKosong');
  document.getElementById('jumlahItem').textContent = keranjang.length;
  kosong.style.display = keranjang.length === 0 ? 'block' : 'none';
  wrap.innerHTML = '';
  keranjang.forEach(item => {
    const div = document.createElement('div');
    div.className = 'keranjang-item';
    div.innerHTML = `
      <div style="flex:1;">
        <div style="font-size:12.5px;font-weight:600;">${item.nama}</div>
        <div class="font-mono" style="font-size:11.5px;color:var(--muted);">${formatRupiah(item.harga)}</div>
      </div>
      <button type="button" class="qty-btn" onclick="ubahQty(${item.id},-1)"><i class="bi bi-dash"></i></button>
      <span class="font-mono" style="width:18px;text-align:center;font-size:12.5px;">${item.qty}</span>
      <button type="button" class="qty-btn" onclick="ubahQty(${item.id},1)"><i class="bi bi-plus"></i></button>
      <button type="button" class="btn-icon-sm text-danger" onclick="hapusItem(${item.id})"><i class="bi bi-x-lg"></i></button>`;
    wrap.appendChild(div);
  });
}

function hitungTotal() {
  const subtotal = keranjang.reduce((s, i) => s + i.harga * i.qty, 0);
  const diskon = Math.max(0, parseFloat(document.getElementById('inputDiskon').value) || 0);
  const total = Math.max(subtotal - diskon, 0);
  const bayar = parseFloat(document.getElementById('inputBayar').value) || 0;
  const kembalian = bayar - total;

  document.getElementById('tampilSubtotal').textContent = formatRupiah(subtotal);
  document.getElementById('tampilTotal').textContent = formatRupiah(total);
  document.getElementById('tampilKembalian').textContent = formatRupiah(Math.max(kembalian, 0));

  const tombol = document.getElementById('tombolBayar');
  tombol.disabled = keranjang.length === 0 || bayar < total;

  return { subtotal, diskon, total, bayar };
}

function renderSemua() {
  renderGrid(cariBarang(inputCari.value));
  renderKeranjang();
  hitungTotal();
}

// =========================================================
// SCAN BARCODE PAKAI KAMERA (HP atau webcam laptop)
// Catatan: browser hanya izinkan akses kamera lewat HTTPS atau localhost.
// =========================================================
let scannerKamera = null;
let sedangMemproses = false;

const tombolKamera = document.getElementById('tombolKamera');
const panelKamera = document.getElementById('panelKamera');
const statusKamera = document.getElementById('statusKamera');
const tombolTutupKamera = document.getElementById('tombolTutupKamera');

function prosesHasilScanKamera(kodeTerbaca) {
  if (sedangMemproses) return; // cegah barcode yang sama ke-scan berkali-kali dalam sepersekian detik
  const cocok = semuaBarang.find(b => b.kode === kodeTerbaca.trim());

  if (cocok) {
    tambahKeKeranjang(cocok);
    tampilkanPesanScan('✓ ' + cocok.nama + ' ditambahkan (kamera)', 'sukses');
    statusKamera.textContent = 'Ditambahkan: ' + cocok.nama;
    statusKamera.style.color = 'var(--primary)';
  } else {
    tampilkanPesanScan('✗ Kode "' + kodeTerbaca + '" tidak ditemukan di database', 'gagal');
    statusKamera.textContent = 'Kode tidak dikenali: ' + kodeTerbaca;
    statusKamera.style.color = 'var(--danger)';
  }

  sedangMemproses = true;
  setTimeout(() => {
    sedangMemproses = false;
    statusKamera.textContent = 'Arahkan kamera ke barcode...';
    statusKamera.style.color = 'var(--muted)';
  }, 1500); // jeda supaya barcode yang sama tidak nyangkut ke-scan berulang
}

async function bukaKamera() {
  panelKamera.style.display = 'block';
  tombolKamera.style.display = 'none';

  if (!window.isSecureContext) {
    statusKamera.textContent = 'Kamera diblokir: halaman ini harus dibuka lewat HTTPS atau localhost.';
    statusKamera.style.color = 'var(--danger)';
    return;
  }

  try {
    scannerKamera = new Html5Qrcode('pembacaKamera', {
      formatsToSupport: [
        Html5QrcodeSupportedFormats.EAN_13,
        Html5QrcodeSupportedFormats.EAN_8,
        Html5QrcodeSupportedFormats.UPC_A,
        Html5QrcodeSupportedFormats.UPC_E,
        Html5QrcodeSupportedFormats.CODE_128,
        Html5QrcodeSupportedFormats.CODE_39,
        Html5QrcodeSupportedFormats.QR_CODE,
      ],
      experimentalFeatures: { useBarCodeDetectorIfSupported: true }, // pakai API native browser kalau didukung, jauh lebih akurat
      verbose: false,
    });

    // facingMode "environment" membiarkan browser sendiri yang memilih lensa utama
    // (bukan lensa ultra-wide) — ini lebih dipercaya daripada memilih cameraId manual.
    await scannerKamera.start(
      { facingMode: { ideal: 'environment' } },
      {
        fps: 12,
        qrbox: { width: 300, height: 160 },
        videoConstraints: {
          facingMode: { ideal: 'environment' },
          width: { ideal: 1920 },
          height: { ideal: 1080 },
          advanced: [{ focusMode: 'continuous' }], // paksa fokus otomatis terus-menerus kalau didukung HP
        },
      },
      (decodedText) => prosesHasilScanKamera(decodedText),
      () => { /* diabaikan: dipanggil terus tiap frame yang belum kebaca barcode */ }
    );
    statusKamera.textContent = 'Arahkan barcode ke dalam kotak, jarak ±10-15cm, pastikan cahaya cukup.';
    siapkanKontrolZoom();
  } catch (err) {
    statusKamera.textContent = 'Tidak bisa mengakses kamera: ' + (err.message || err);
    statusKamera.style.color = 'var(--danger)';
  }
}

// Kalau HP mendukung kontrol zoom kamera, tampilkan slider supaya pengguna
// bisa memperbesar tampilan barcode dari jarak yang masih bisa difokus kamera
// (mengatasi lensa yang tidak bisa fokus terlalu dekat).
function siapkanKontrolZoom() {
  try {
    const track = scannerKamera.getRunningTrackCameraCapabilities();
    const kapabilitasZoom = track && track.zoomFeature && track.zoomFeature();
    const wrapZoom = document.getElementById('wrapZoom');
    const sliderZoom = document.getElementById('sliderZoom');

    if (kapabilitasZoom && kapabilitasZoom.isSupported()) {
      wrapZoom.style.display = 'block';
      sliderZoom.min = kapabilitasZoom.min();
      sliderZoom.max = kapabilitasZoom.max();
      sliderZoom.step = kapabilitasZoom.step() || 0.1;
      sliderZoom.value = Math.min(kapabilitasZoom.min() + (kapabilitasZoom.max() - kapabilitasZoom.min()) * 0.3, kapabilitasZoom.max());
      kapabilitasZoom.apply(parseFloat(sliderZoom.value));
      sliderZoom.oninput = () => kapabilitasZoom.apply(parseFloat(sliderZoom.value));
    } else {
      wrapZoom.style.display = 'none';
    }
  } catch (e) {
    // sebagian HP/browser tidak mendukung kontrol zoom — tidak masalah, cukup diabaikan
    document.getElementById('wrapZoom').style.display = 'none';
  }
}

async function tutupKamera() {
  if (scannerKamera) {
    try { await scannerKamera.stop(); scannerKamera.clear(); } catch (e) {}
    scannerKamera = null;
  }
  document.getElementById('wrapZoom').style.display = 'none';
  panelKamera.style.display = 'none';
  tombolKamera.style.display = '';
  fokuskanPencarian();
}

tombolKamera.addEventListener('click', bukaKamera);
tombolTutupKamera.addEventListener('click', tutupKamera);

document.getElementById('inputDiskon').addEventListener('input', hitungTotal);
document.getElementById('inputBayar').addEventListener('input', hitungTotal);

document.getElementById('formTransaksi').addEventListener('submit', (e) => {
  if (keranjang.length === 0) { e.preventDefault(); return; }
  document.getElementById('keranjangJson').value = JSON.stringify(keranjang.map(k => ({ id: k.id, qty: k.qty })));
});

renderSemua();
</script>

<?php require 'includes/footer.php'; ?>
