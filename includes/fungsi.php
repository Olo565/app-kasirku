<?php
/**
 * Fungsi-fungsi bantuan yang dipakai di banyak halaman.
 */

function format_rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

function tanggal_indo($tanggal, $dengan_jam = true) {
    $bulan = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $ts = strtotime($tanggal);
    $hasil = date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    if ($dengan_jam) {
        $hasil .= ' ' . date('H:i', $ts);
    }
    return $hasil;
}

function generate_kode_transaksi(PDO $pdo) {
    $prefix = 'TRX-' . date('Ymd') . '-';
    $stmt = $pdo->prepare("SELECT kode_transaksi FROM transaksi WHERE kode_transaksi LIKE ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    $urut = 1;
    if ($last) {
        $urut = (int)substr($last, -4) + 1;
    }
    return $prefix . str_pad($urut, 4, '0', STR_PAD_LEFT);
}

function generate_kode_barang(PDO $pdo) {
    $stmt = $pdo->query("SELECT kode FROM barang ORDER BY id DESC LIMIT 1");
    $last = $stmt->fetchColumn();
    $urut = $last ? ((int)$last + 1) : 8991001;
    return (string)$urut;
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function pesan_flash($jenis, $teks) {
    $_SESSION['flash'] = ['jenis' => $jenis, 'teks' => $teks];
}

function tampilkan_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        $warna = $f['jenis'] === 'sukses' ? 'success' : 'danger';
        echo '<div class="alert alert-' . $warna . ' app-alert" role="alert">' . htmlspecialchars($f['teks']) . '</div>';
        unset($_SESSION['flash']);
    }
}

function e($teks) {
    echo htmlspecialchars($teks, ENT_QUOTES, 'UTF-8');
}
