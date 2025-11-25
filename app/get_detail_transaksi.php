<?php
require_once 'functions.php';
$db = connectDB();

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID transaksi tidak valid']);
    exit;
}

$transaksi_id = $_GET['id'];

try {
    // Ambil data transaksi
    $stmt = $db->prepare("SELECT * FROM transaksi WHERE id = ?");
    $stmt->execute([$transaksi_id]);
    $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$transaksi) {
        echo json_encode(['success' => false, 'message' => 'Transaksi tidak ditemukan']);
        exit;
    }
    
    // Ambil detail items transaksi
    $stmt = $db->prepare("
        SELECT td.*, p.nama_produk 
        FROM transaksi_detail td 
        JOIN produk p ON td.produk_id = p.id 
        WHERE td.transaksi_id = ?
    ");
    $stmt->execute([$transaksi_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format tanggal
    $transaksi['created_at'] = formatTanggal($transaksi['created_at']);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'id' => $transaksi['id'],
            'invoice' => $transaksi['invoice'],
            'total' => $transaksi['total'],
            'pembayaran' => $transaksi['pembayaran'],
            'created_at' => $transaksi['created_at'],
            'items' => $items
        ]
    ]);
    
} catch (PDOException $e) {
    error_log("Error get_detail_transaksi: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server']);
}
?>