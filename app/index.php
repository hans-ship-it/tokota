<?php
require_once 'functions.php';
$db = connectDB();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOKOTA' - Sistem Kasir</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>TOKOTA'</h1>
            <nav class="main-nav">
                <a href="index.php" class="nav-item active">Dashboard</a>
                <a href="kasir.php" class="nav-item">Kasir</a>
                <a href="produk.php" class="nav-item">Produk</a>
                <a href="transaksi.php" class="nav-item">Transaksi</a>
                <a href="informasi.php" class="nav-item">Informasi</a>
            </nav>
        </header>

        <main>
             <div class="transaksi-header">
                <h2 style="color: #fcfdffff;" >Informasi Harian</h2>
                <p style="color: #718096; margin-top: 0.5rem; margin-bottom: 1rem;">Selamat Datang</p>
            </div>
            <?php if (!isDatabaseConnected($db)): ?>
                <div class="error-message">
                    <h3>⚠️ Database Sedang Tidak Tersedia</h3>
                    <p>Sistem sedang memulai koneksi database. Silakan refresh halaman ini dalam beberapa detik.</p>
                    <p><small>Pesan Error: Koneksi database sedang diinisialisasi...</small></p>
                </div>
            <?php else: ?>
                <div class="dashboard-grid">
                    <div class="stat-card">
                        <h3>Penjualan hari ini</h3>
                        <p class="stat-value">Rp.<?= number_format(getPenjualanHariIni($db), 0, ',', '.') ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Transaksi hari ini</h3>
                        <p class="stat-value"><?= getJumlahTransaksiHariIni($db) ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Total pendapatan</h3>
                        <p class="stat-value">Rp.<?= number_format(getTotalPendapatan($db), 0, ',', '.') ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Produk terjual</h3>
                        <p class="stat-value"><?= getProdukTerjual($db) ?></p>
                    </div>
                </div>

                <section class="recent-transactions">
                    <h2>Transaksi Terbaru</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Invoice</th>
                                <th>Waktu</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Pembayaran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $transaksi = getTransaksiTerbaru($db);
                            if (!empty($transaksi)):
                                foreach ($transaksi as $trx): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($trx['invoice']) ?></td>
                                        <td><?= formatTanggal($trx['created_at']) ?></td>
                                        <td><?= getNamaProdukTransaksi($db, $trx['id']) ?> <?= getJumlahItemTransaksi($db, $trx['id']) ?> Items</td>
                                        <td>Rp.<?= number_format($trx['total'], 0, ',', '.') ?></td>
                                        <td><?= htmlspecialchars($trx['pembayaran']) ?></td>
                                    </tr>
                                <?php endforeach;
                            else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">Tidak ada transaksi</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        // Auto refresh jika database tidak connected
        <?php if (!isDatabaseConnected($db)): ?>
            setTimeout(function() {
                window.location.reload();
            }, 5000); // Refresh setiap 5 detik
        <?php endif; ?>
    </script>
</body>
</html>