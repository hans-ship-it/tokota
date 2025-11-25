<?php
require_once 'functions.php';
$db = connectDB();

$invoice = $_GET['invoice'] ?? '';
$transaksi_id = $_GET['transaksi_id'] ?? '';

// Ambil data transaksi
$transaksi = null;
$detail_produk = []; // Array untuk menyimpan detail produk
if ($db && $transaksi_id) {
    try {
        // Ambil data transaksi
        $stmt = $db->prepare("SELECT * FROM transaksi WHERE id = ?");
        $stmt->execute([$transaksi_id]);
        $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Ambil detail produk yang dibeli
        $stmt = $db->prepare("
            SELECT 
                p.nama_produk,
                td.qty,
                td.harga,
                (td.qty * td.harga) as subtotal
            FROM transaksi_detail td 
            JOIN produk p ON td.produk_id = p.id 
            WHERE td.transaksi_id = ?
        ");
        $stmt->execute([$transaksi_id]);
        $detail_produk = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (PDOException $e) {
        error_log("Error loading transaction: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOKOTA' - Checkout Berhasil</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .success-container {
            max-width: 600px;
            margin: 2rem auto;
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .success-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }

        .success-message {
            color: #38a169;
            margin-bottom: 2rem;
        }

        .invoice-info {
            background: #58d68e;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            text-align: left;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .produk-list {
            margin-top: 1rem;
            border-top: 1px solid #c6f6d5;
            padding-top: 1rem;
        }

        .produk-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            padding: 0.25rem 0;
        }

        .produk-item:last-child {
            margin-bottom: 0;
        }

        .produk-nama {
            flex: 2;
            text-align: left;
            color: white;
        }

        .produk-detail {
            flex: 1;
            text-align: right;
            color: #000000ff;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .btn-print, .btn-new {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-print {
            background: #3182ce;
            color: white;
        }

        .btn-print:hover {
            background: #2c5aa0;
        }

        .btn-new {
            background: #38a169;
            color: white;
        }

        .btn-new:hover {
            background: #2f855a;
        }

        /* CSS untuk Print/PDF */
        @media print {
            /* Sembunyikan header dan navigasi */
            header, 
            .main-nav,
            .action-buttons,
            .btn-print,
            .btn-new {
                display: none !important;
            }

            /* Atur margin halaman */
            @page {
                margin: 0.5cm;
            }

            /* Hilangkan shadow dan border radius untuk cetakan */
            .success-container {
                box-shadow: none !important;
                border-radius: 0 !important;
                margin: 0 !important;
                padding: 1rem !important;
                max-width: 100% !important;
            }

            /* Optimalkan untuk cetakan */
            body {
                background: white !important;
                color: black !important;
                font-size: 12pt;
            }

            .invoice-info {
                background: #58d68e !important;
                border: 1px solid #ddd;
            }

            /* Pastikan konten success terlihat */
            .success-icon {
                font-size: 3rem;
            }

            .success-message {
                color: black !important;
                font-size: 16pt;
            }

            /* Hilangkan elemen yang tidak perlu di print */
            .no-print {
                display: none !important;
            }
        }

        /* Tambahkan class no-print untuk tombol yang tidak ingin dicetak */
        .action-buttons {
            display: flex;
        }

        @media screen {
            .action-buttons {
                display: flex;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="no-print">
            <h1>TOKOTA'</h1>
            <nav class="main-nav">
                <a href="index.php" class="nav-item">Dashboard</a>
                <a href="kasir.php" class="nav-item">Kasir</a>
                <a href="produk.php" class="nav-item">Produk</a>
                <a href="transaksi.php" class="nav-item">Transaksi</a>
                <a href="informasi.php" class="nav-item">Informasi</a>
            </nav>
        </header>

        <main>
            <div class="success-container">
                <div class="success-icon">✅</div>
                <h2 class="success-message">Checkout Berhasil!</h2>
                
                <?php if ($transaksi): ?>
                    <div class="invoice-info">
                        <div class="info-row">
                            <strong>Invoice:</strong>
                            <span><?php echo htmlspecialchars($transaksi['invoice']); ?></span>
                        </div>
                        <div class="info-row">
                            <strong>Tanggal:</strong>
                            <span><?php echo formatTanggal($transaksi['created_at']); ?></span>
                        </div>
                        
                        <!-- Daftar Produk yang Dibeli -->
                        <?php if (!empty($detail_produk)): ?>
                            <div class="produk-list">
                                <div style="font-weight: bold; margin-bottom: 0.5rem; color: #ffffffff;">Barang yang dibeli:</div>
                                <?php foreach ($detail_produk as $produk): ?>
                                    <div class="produk-item">
                                        <div class="produk-nama">
                                            <?php echo htmlspecialchars($produk['nama_produk']); ?>
                                        </div>
                                        <div class="produk-detail">
                                            <?php echo $produk['qty']; ?> x Rp.<?php echo number_format($produk['harga'], 0, ',', '.'); ?>
                                            = Rp.<?php echo number_format($produk['subtotal'], 0, ',', '.'); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="info-row" style="border-top: 1px solid #c6f6d5; padding-top: 0.5rem; margin-top: 0.5rem;">
                            <strong>Total:</strong>
                            <span style="font-weight: bold; font-size: 1.1em;">Rp.<?php echo number_format($transaksi['total'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="info-row">
                            <strong>Pembayaran:</strong>
                            <span><?php echo htmlspecialchars($transaksi['pembayaran']); ?></span>
                        </div>
                    </div>
                <?php endif; ?>

                <p>Transaksi telah berhasil diproses. Terima kasih telah berbelanja di TOKOTA'.</p>

                <div class="action-buttons no-print">
                    <button class="btn-print" onclick="window.print()">Cetak Struk</button>
                    <a href="kasir.php" class="btn-new">Transaksi Baru</a>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Clear session storage setelah checkout berhasil
        sessionStorage.removeItem('keranjang');
        sessionStorage.removeItem('total');
        
        // Optional: Auto print setelah halaman load (jika diinginkan)
        // window.addEventListener('load', function() {
        //     window.print();
        // });
    </script>
</body>
</html>