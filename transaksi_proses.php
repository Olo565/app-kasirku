<?php
require 'config/koneksi.php';
require 'includes/fungsi.php';
require 'includes/auth.php';
cek_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('transaksi.php');
}

$user = user_sekarang();
$keranjang = json_decode($_POST['keranjang_json'] ?? '[]', true);
$diskonInput = max(0, (float)($_POST['diskon'] ?? 0));
$bayarInput  = max(0, (float)($_POST['bayar'] ?? 0));

if (!is_array($keranjang) || count($keranjang) === 0) {
    pesan_flash('gagal', 'Keranjang belanja kosong.');
    redirect('transaksi.php');
}

// --- Ambil ulang data barang dari database (JANGAN percaya harga dari client) ---
$itemFinal = [];
$subtotal = 0;

foreach ($keranjang as $baris) {
    $id  = (int)($baris['id'] ?? 0);
    $qty = (int)($baris['qty'] ?? 0);
    if ($id <= 0 || $qty <= 0) continue;

    $stmt = $pdo->prepare("SELECT * FROM barang WHERE id = ?");
    $stmt->execute([$id]);
    $b = $stmt->fetch();

    if (!$b) continue;
    if ($qty > $b['stok']) {
        pesan_flash('gagal', 'Stok "' . $b['nama'] . '" tidak mencukupi (tersisa ' . $b['stok'] . ').');
        redirect('transaksi.php');
    }

    $sub = $b['harga_jual'] * $qty;
    $subtotal += $sub;
    $itemFinal[] = [
        'barang_id'  => $b['id'],
        'nama'       => $b['nama'],
        'harga_jual' => $b['harga_jual'],
        'harga_beli' => $b['harga_beli'],
        'qty'        => $qty,
        'subtotal'   => $sub,
    ];
}

if (empty($itemFinal)) {
    pesan_flash('gagal', 'Tidak ada barang valid di keranjang.');
    redirect('transaksi.php');
}

$diskon = min($diskonInput, $subtotal);
$total = $subtotal - $diskon;

if ($bayarInput < $total) {
    pesan_flash('gagal', 'Uang yang diterima kurang dari total belanja.');
    redirect('transaksi.php');
}
$kembalian = $bayarInput - $total;

// --- Simpan transaksi ---
$pdo->beginTransaction();
try {
    $kodeTransaksi = generate_kode_transaksi($pdo);

    $stmt = $pdo->prepare("INSERT INTO transaksi (kode_transaksi, user_id, subtotal, diskon, total, bayar, kembalian) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute([$kodeTransaksi, $user['id'], $subtotal, $diskon, $total, $bayarInput, $kembalian]);
    $transaksiId = $pdo->lastInsertId();

    $stmtDetail = $pdo->prepare("INSERT INTO detail_transaksi (transaksi_id, barang_id, nama_barang, harga_jual, harga_beli, qty, subtotal) VALUES (?,?,?,?,?,?,?)");
    $stmtStok   = $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id = ?");
    $stmtLog    = $pdo->prepare("INSERT INTO stok_log (barang_id, tipe, jumlah, keterangan, user_id) VALUES (?, 'keluar', ?, ?, ?)");

    foreach ($itemFinal as $it) {
        $stmtDetail->execute([$transaksiId, $it['barang_id'], $it['nama'], $it['harga_jual'], $it['harga_beli'], $it['qty'], $it['subtotal']]);
        $stmtStok->execute([$it['qty'], $it['barang_id']]);
        $stmtLog->execute([$it['barang_id'], $it['qty'], 'Penjualan ' . $kodeTransaksi, $user['id']]);
    }

    $pdo->commit();
    redirect('struk.php?id=' . $transaksiId);

} catch (Exception $e) {
    $pdo->rollBack();
    pesan_flash('gagal', 'Transaksi gagal disimpan. Silakan coba lagi.');
    redirect('transaksi.php');
}
