<?php
require_once 'functions.php';
$db = connectDB();

// Proses cetak invoice
if (isset($_GET['cetak'])) {
    $id = $_GET['cetak'];
    $filename = generateInvoicePDF($id, $db);
    
    if ($filename && file_exists(__DIR__ . '/' . $filename)) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($filename) . '"');
        readfile(__DIR__ . '/' . $filename);
        exit;
    } else {
        $error = "Gagal membuat invoice. File tidak ditemukan.";
    }
}

// Ambil data statistik transaksi
if ($db) {
    try {
        // Total Transaksi
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM transaksi");
        $stmt->execute();
        $totalTransaksi = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Transaksi Hari Ini
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM transaksi WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $transaksiHariIni = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Pendapatan Hari Ini
        $stmt = $db->prepare("SELECT COALESCE(SUM(total), 0) as total FROM transaksi WHERE DATE(created_at) = CURDATE()");
        $stmt->execute();
        $pendapatanHariIni = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Ambil semua transaksi
        $stmt = $db->prepare("SELECT * FROM transaksi ORDER BY created_at DESC");
        $stmt->execute();
        $transaksiList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $totalTransaksi = 0;
        $transaksiHariIni = 0;
        $pendapatanHariIni = 0;
        $transaksiList = [];
        error_log("Error loading transactions: " . $e->getMessage());
    }
} else {
    $totalTransaksi = 0;
    $transaksiHariIni = 0;
    $pendapatanHariIni = 0;
    $transaksiList = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOKOTA' - Transaksi</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .transaksi-header {
            margin-bottom: 2rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
            margin: 0.5rem 0;
        }

        .stat-label {
            color: #718096;
            font-size: 0.9rem;
        }

        .search-section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .search-box {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .search-box input {
            flex: 1;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }

        .search-box input:focus {
            outline: none;
            border-color: #667eea;
        }

        .transaksi-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .table-header {
            display: grid;
            grid-template-columns: 1.5fr 1fr 1.5fr 1fr 1fr 1fr;
            gap: 1rem;
            padding: 1rem 1.5rem;
            background: #f8f9fa;
            font-weight: bold;
            color: #2d3748;
            border-bottom: 2px solid #e2e8f0;
        }

        .table-row {
            display: grid;
            grid-template-columns: 1.5fr 1fr 1.5fr 1fr 1fr 1fr;
            gap: 1rem;
            padding: 1rem 1.5rem;
            border-bottom: 1px solid #e2e8f0;
            align-items: center;
        }

        .table-row:last-child {
            border-bottom: none;
        }

        .table-row:hover {
            background: #f7faff;
        }

        .invoice {
            font-weight: bold;
            color: #2d3748;
        }

        .waktu {
            color: #718096;
        }

        .items {
            color: #4a5568;
        }

        .total {
            color: #667eea;
            font-weight: bold;
        }

        .pembayaran-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            text-align: center;
            display: inline-block;
        }

        .pembayaran-cash {
            background: #c6f6d5;
            color: #22543d;
        }

        .pembayaran-transfer {
            background: #bee3f8;
            color: #1a365d;
        }

        .aksi-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-detail, .btn-cetak {
            padding: 0.5rem 0.75rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }
        .btn-detail, .btn-cancel {
            padding: 0.5rem 0.75rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .btn-detail {
            background: #4299e1;
            color: white;
        }

        .btn-detail:hover {
            background: #3182ce;
        }

        .btn-cetak {
            background: #38a169;
            color: white;
        }
        .btn-cancel {
            background: #2a69efff;
            color: white;
        }
        .btn-cetak:hover {
            background: #2f855a;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #718096;
            grid-column: 1 / -1;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            padding: 2rem;
            border-radius: 10px;
            width: 600px;
            max-width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .modal-title {
            font-size: 1.5rem;
            font-weight: bold;
            color: #2d3748;
        }

        .close {
            color: #718096;
            font-size: 1.5rem;
            font-weight: bold;
            cursor: pointer;
            background: none;
            border: none;
        }

        .close:hover {
            color: #2d3748;
        }

        .detail-section {
            margin-bottom: 1.5rem;
        }

        .detail-label {
            font-weight: bold;
            color: #2d3748;
            margin-bottom: 0.5rem;
        }

        .detail-value {
            color: #4a5568;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }

        .items-table th,
        .items-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }

        .items-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #2d3748;
        }

        .total-section {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .total-final {
            font-size: 1.2rem;
            font-weight: bold;
            color: #667eea;
            border-top: 2px solid #e2e8f0;
            padding-top: 0.5rem;
            margin-top: 0.5rem;
        }

        @media (max-width: 768px) {
            .table-header, .table-row {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                width: 95%;
                margin: 10% auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>TOKOTA'</h1>
            <nav class="main-nav">
                <a href="index.php" class="nav-item">Dashboard</a>
                <a href="kasir.php" class="nav-item">Kasir</a>
                <a href="produk.php" class="nav-item">Produk</a>
                <a href="transaksi.php" class="nav-item active">Transaksi</a>
                <a href="informasi.php" class="nav-item">Informasi</a>
            </nav>
        </header>

        <main>
            <div class="transaksi-header">
                <h2 style="color: #fcfdffff;" >Riwayat Transaksi</h2>
                <p style="color: #718096; margin-top: 0.5rem;">Lihat Semua Transaksi Yang Telah Dilakukan</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($success)): ?>
                <div class="success-message">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Total Transaksi</div>
                    <div class="stat-value"><?php echo $totalTransaksi; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Transaksi hari ini</div>
                    <div class="stat-value"><?php echo $transaksiHariIni; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Pendapatan Hari ini</div>
                    <div class="stat-value">Rp.<?php echo number_format($pendapatanHariIni, 0, ',', '.'); ?></div>
                </div>
            </div>

            <div class="search-section">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Cari berdasarkan Invoice...">
                </div>
            </div>

            <div class="transaksi-table">
                <div class="table-header">
                    <div>Invoice</div>
                    <div>Waktu</div>
                    <div>Items</div>
                    <div>Total</div>
                    <div>Pembayaran</div>
                    <div>Aksi</div>
                </div>

                <div id="transaksiList">
                    <?php if (!empty($transaksiList)): ?>
                        <?php foreach ($transaksiList as $transaksi): ?>
                            <?php
                            // Ambil detail items untuk transaksi ini
                            $itemsText = '';
                            $totalItems = 0;
                            $detailItems = [];
                            if ($db) {
                                try {
                                    // Ambil semua items untuk transaksi
                                    $stmt = $db->prepare("
                                        SELECT p.nama_produk, td.qty, td.harga
                                        FROM transaksi_detail td 
                                        JOIN produk p ON td.produk_id = p.id 
                                        WHERE td.transaksi_id = ?
                                    ");
                                    $stmt->execute([$transaksi['id']]);
                                    $detailItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                    
                                    if (!empty($detailItems)) {
                                        $firstItem = $detailItems[0];
                                        $itemsText = $firstItem['nama_produk'] . ' ' . $firstItem['qty'] . ' Items';
                                        if (count($detailItems) > 1) {
                                            $itemsText .= ' +' . (count($detailItems) - 1) . ' lainnya';
                                        }
                                    }

                                    // Hitung total items
                                    $stmt = $db->prepare("SELECT SUM(qty) as total FROM transaksi_detail WHERE transaksi_id = ?");
                                    $stmt->execute([$transaksi['id']]);
                                    $totalItemsResult = $stmt->fetch(PDO::FETCH_ASSOC);
                                    $totalItems = $totalItemsResult['total'] ?? 0;
                                } catch (PDOException $e) {
                                    $itemsText = 'Produk ' . $totalItems . ' Items';
                                }
                            }
                            ?>
                            <div class="table-row" data-invoice="<?php echo strtolower($transaksi['invoice']); ?>">
                                <div class="invoice"><?php echo htmlspecialchars($transaksi['invoice']); ?></div>
                                <div class="waktu"><?php echo formatTanggal($transaksi['created_at']); ?></div>
                                <div class="items"><?php echo $itemsText ?: 'Produk ' . $totalItems . ' Items'; ?></div>
                                <div class="total">Rp.<?php echo number_format($transaksi['total'], 0, ',', '.'); ?></div>
                                <div>
                                    <span class="pembayaran-badge pembayaran-<?php echo strtolower($transaksi['pembayaran']); ?>">
                                        <?php echo htmlspecialchars($transaksi['pembayaran']); ?>
                                    </span>
                                </div>
                                <div class="aksi-buttons">
                                    <button class="btn-detail" onclick="lihatDetail(<?php echo $transaksi['id']; ?>)">Detail</button>
                                    <button class="btn-cetak" onclick="cetakInvoice(<?php echo $transaksi['id']; ?>)">Cetak</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            Tidak ada transaksi.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Detail Transaksi -->
    <div id="detailModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Detail Transaksi</h3>
                <button class="close" onclick="closeModal('detailModal')">&times;</button>
            </div>
            <div id="detailContent">
                <!-- Konten detail akan diisi oleh JavaScript -->
            </div>
        </div>
    </div>

    <script>
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('.table-row');
            
            rows.forEach(function(row) {
                const invoice = row.getAttribute('data-invoice');
                
                if (invoice.includes(searchTerm)) {
                    row.style.display = 'grid';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        function lihatDetail(id) {
            // AJAX request untuk mengambil detail transaksi
            fetch(`get_detail_transaksi.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showDetailModal(data.data);
                    } else {
                        alert('Gagal memuat detail transaksi: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat memuat detail transaksi');
                });
        }

        function showDetailModal(transaksi) {
            const modal = document.getElementById('detailModal');
            const content = document.getElementById('detailContent');
            
            // Format items
            let itemsHtml = '';
            if (transaksi.items && transaksi.items.length > 0) {
                itemsHtml = `
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Produk</th>
                                <th>Qty</th>
                                <th>Harga</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                `;
                
                transaksi.items.forEach(item => {
                    const subtotal = item.qty * item.harga;
                    itemsHtml += `
                        <tr>
                            <td>${item.nama_produk}</td>
                            <td>${item.qty}</td>
                            <td>Rp.${formatNumber(item.harga)}</td>
                            <td>Rp.${formatNumber(subtotal)}</td>
                        </tr>
                    `;
                });
                
                itemsHtml += `
                        </tbody>
                    </table>
                `;
            }
            
            content.innerHTML = `
                <div class="detail-section">
                    <div class="detail-label">Invoice</div>
                    <div class="detail-value">${transaksi.invoice}</div>
                </div>
                
                <div class="detail-section">
                    <div class="detail-label">Waktu Transaksi</div>
                    <div class="detail-value">${transaksi.created_at}</div>
                </div>
                
                <div class="detail-section">
                    <div class="detail-label">Metode Pembayaran</div>
                    <div class="detail-value">
                        <span class="pembayaran-badge pembayaran-${transaksi.pembayaran.toLowerCase()}">
                            ${transaksi.pembayaran}
                        </span>
                    </div>
                </div>
                
                <div class="detail-section">
                    <div class="detail-label">Items</div>
                    ${itemsHtml || '<div class="detail-value">Tidak ada items</div>'}
                </div>
                
                <div class="total-section">
                    <div class="total-row total-final">
                        <span>Total:</span>
                        <span>Rp.${formatNumber(transaksi.total)}</span>
                    </div>
                </div>
                
                <div class="modal-buttons" style="margin-top: 1.5rem;">
                    <button type="button" class="btn-cancel" onclick="closeModal('detailModal')">Tutup</button>
                    <button type="button" class="btn-cetak" onclick="cetakInvoice(${transaksi.id})">Cetak Invoice</button>
                </div>
            `;
            
            modal.style.display = 'block';
        }

        function cetakInvoice(id) {
            // Buka invoice di tab baru
            window.open(`transaksi.php?cetak=${id}`, '_blank');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }

        function formatNumber(number) {
            return number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(function(modal) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>