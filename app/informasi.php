<?php
require_once 'functions.php';
$db = connectDB();

// Proses hapus semua data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_all_data'])) {
    if ($db) {
        try {
            // Nonaktifkan foreign key checks
            $db->exec("SET FOREIGN_KEY_CHECKS = 0");
            
            // Hapus semua data dari tabel
            $tables = ['transaksi_detail', 'transaksi', 'produk'];
            foreach ($tables as $table) {
                $stmt = $db->prepare("TRUNCATE TABLE $table");
                $stmt->execute();
            }
            
            // Aktifkan kembali foreign key checks
            $db->exec("SET FOREIGN_KEY_CHECKS = 1");
            
            $success = "Semua data berhasil dihapus!";
            
        } catch (PDOException $e) {
            $error = "Error menghapus data: " . $e->getMessage();
        }
    }
}

// Proses export data
if (isset($_GET['export'])) {
    $type = $_GET['export'] ?? 'json';
    exportData($db, $type);
    exit;
}

// Proses import data
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['import_file'])) {
    $result = importData($db, $_FILES['import_file']);
    if ($result['success']) {
        $success = $result['message'];
    } else {
        $error = $result['message'];
    }
}

// Ambil data statistik
if ($db) {
    try {
        // Total Produk
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM produk");
        $stmt->execute();
        $totalProduk = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Total Transaksi
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM transaksi");
        $stmt->execute();
        $totalTransaksi = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Hitung ukuran database (estimasi)
        $stmt = $db->prepare("
            SELECT 
                ROUND(SUM(data_length + index_length) / 1024, 1) as size_kb
            FROM information_schema.tables 
            WHERE table_schema = 'kasir_db'
        ");
        $stmt->execute();
        $ukuranData = $stmt->fetch(PDO::FETCH_ASSOC)['size_kb'] ?? '0.0';
    } catch (PDOException $e) {
        $totalProduk = 0;
        $totalTransaksi = 0;
        $ukuranData = '0.0';
        error_log("Error loading statistics: " . $e->getMessage());
    }
} else {
    $totalProduk = 0;
    $totalTransaksi = 0;
    $ukuranData = '0.0';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOKOTA' - Informasi</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .informasi-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 2rem;
        }

        .statistik-section, .actions-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .section-title {
            margin-bottom: 1.5rem;
            color: #2d3748;
            border-bottom: 2px solid #667eea;
            padding-bottom: 0.5rem;
        }

        .stats-grid {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }

        .stat-info h4 {
            margin: 0 0 0.25rem 0;
            color: #2d3748;
            font-size: 0.9rem;
        }

        .stat-info p {
            margin: 0;
            color: #718096;
            font-size: 0.8rem;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: #667eea;
        }

        .actions-grid {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .action-group {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            overflow: hidden;
        }

        .action-header {
            background: #f7fafc;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            font-weight: bold;
            color: #2d3748;
        }

        .action-buttons {
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .btn-action {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: left;
            width: 100%;
        }

        .btn-action:hover {
            border-color: #667eea;
            background: #f7faff;
            transform: translateY(-2px);
        }

        .btn-action.export {
            color: #38a169;
            border-color: #c6f6d5;
        }

        .btn-action.export:hover {
            border-color: #38a169;
            background: #f0fff4;
        }

        .btn-action.import {
            color: #3182ce;
            border-color: #bee3f8;
        }

        .btn-action.import:hover {
            border-color: #3182ce;
            background: #ebf8ff;
        }

        .btn-action.delete {
            color: #e53e3e;
            border-color: #fed7d7;
        }

        .btn-action.delete:hover {
            border-color: #e53e3e;
            background: #fff5f5;
        }

        .btn-icon {
            font-size: 1.25rem;
            width: 24px;
            text-align: center;
        }

        .btn-text {
            flex: 1;
        }

        .btn-text strong {
            display: block;
            margin-bottom: 0.25rem;
        }

        .btn-text span {
            font-size: 0.8rem;
            color: #718096;
        }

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
            margin: 15% auto;
            padding: 2rem;
            border-radius: 10px;
            width: 500px;
            max-width: 90%;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1.5rem;
        }

        .btn-confirm {
            background: #e53e3e;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-cancel {
            background: #a0aec0;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-confirm:hover {
            background: #c53030;
        }

        .btn-cancel:hover {
            background: #718096;
        }

        .export-options {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .export-option {
            padding: 0.5rem 1rem;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            background: white;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .export-option:hover {
            background: #f7fafc;
            border-color: #667eea;
        }

        .export-option.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .error-message {
            background: #fed7d7;
            color: #c53030;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }

        .success-message {
            background: #c6f6d5;
            color: #22543d;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }

        @media (max-width: 768px) {
            .informasi-container {
                grid-template-columns: 1fr;
            }
            
            .export-options {
                flex-direction: column;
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
                <a href="transaksi.php" class="nav-item">Transaksi</a>
                <a href="informasi.php" class="nav-item active">Informasi</a>
            </nav>
        </header>

        <main>
            <div class="informasi-header">
                <h2 style="color: #fbfbfbff;">Informasi</h2>
                <p style="color: #718096; margin-top: 0.5rem;">Kelola Informasi</p>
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

            <div class="informasi-container">
                <!-- Statistik Section -->
                <div class="statistik-section">
                    <h3 class="section-title">Statistik Data</h3>
                    <div class="stats-grid">
                        <div class="stat-item">
                            <div class="stat-info">
                                <h4>Total Produk</h4>
                                <p>Jumlah produk dalam sistem</p>
                            </div>
                            <div class="stat-value"><?php echo $totalProduk; ?> Item</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-info">
                                <h4>Total Transaksi</h4>
                                <p>Jumlah transaksi tercatat</p>
                            </div>
                            <div class="stat-value"><?php echo $totalTransaksi; ?> Records</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-info">
                                <h4>Ukuran Data</h4>
                                <p>Total ukuran database</p>
                            </div>
                            <div class="stat-value"><?php echo $ukuranData; ?> KB</div>
                        </div>
                    </div>
                </div>

                <!-- Actions Section -->
                <div class="actions-section">
                    <h3 class="section-title">Kelola Data</h3>
                    <div class="actions-grid">
                        <!-- Export Group -->
                        <div class="action-group">
                            <div class="action-header">Export Data</div>
                            <div class="action-buttons">
                                <button class="btn-action export" onclick="showExportOptions()">
                                    <div class="btn-icon">📤</div>
                                    <div class="btn-text">
                                        <strong>Export Data</strong>
                                        <span>Download semua data dalam berbagai format</span>
                                    </div>
                                </button>
                                <div id="exportOptions" class="export-options" style="display: none;">
                                    <button class="export-option" onclick="exportData('json')">JSON</button>
                                    <button class="export-option" onclick="exportData('csv')">CSV</button>
                                    <button class="export-option" onclick="exportData('sql')">SQL</button>
                                </div>
                            </div>
                        </div>

                        <!-- Import Group -->
                        <div class="action-group">
                            <div class="action-header">Import Data</div>
                            <div class="action-buttons">
                                <form id="importForm" method="POST" enctype="multipart/form-data" style="display: none;">
                                    <input type="file" id="importFile" name="import_file" accept=".json,.csv,.sql" onchange="handleFileSelect()">
                                </form>
                                <button class="btn-action import" onclick="document.getElementById('importFile').click()">
                                    <div class="btn-icon">📥</div>
                                    <div class="btn-text">
                                        <strong>Import Data</strong>
                                        <span>Import data dari file backup (JSON, CSV, SQL)</span>
                                    </div>
                                </button>
                            </div>
                        </div>

                        <!-- Delete Group -->
                        <div class="action-group">
                            <div class="action-header">Hapus Data</div>
                            <div class="action-buttons">
                                <button class="btn-action delete" onclick="showDeleteConfirmation()">
                                    <div class="btn-icon">🗑️</div>
                                    <div class="btn-text">
                                        <strong>Hapus Semua Data</strong>
                                        <span>Menghapus semua data produk dan transaksi</span>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-top: 0; color: #e53e3e;">Konfirmasi Hapus Data</h3>
            <p>Apakah Anda yakin ingin menghapus semua data? Tindakan ini tidak dapat dibatalkan dan akan menghapus:</p>
            <ul style="color: #718096; margin: 1rem 0; padding-left: 1.5rem;">
                <li>Semua data produk (<?php echo $totalProduk; ?> items)</li>
                <li>Semua riwayat transaksi (<?php echo $totalTransaksi; ?> records)</li>
                <li>Semua detail transaksi</li>
            </ul>
            <p style="color: #e53e3e; font-weight: bold;">⚠️ Tindakan ini TIDAK DAPAT DIBATALKAN!</p>
            <form id="deleteForm" method="POST">
                <input type="hidden" name="delete_all_data" value="1">
                <div class="modal-buttons">
                    <button type="button" class="btn-cancel" onclick="hideDeleteConfirmation()">Batal</button>
                    <button type="submit" class="btn-confirm">Ya, Hapus Semua Data</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function showExportOptions() {
            const options = document.getElementById('exportOptions');
            options.style.display = options.style.display === 'none' ? 'flex' : 'none';
        }

        function exportData(format) {
            window.location.href = `informasi.php?export=${format}`;
        }

        function handleFileSelect() {
            const fileInput = document.getElementById('importFile');
            if (fileInput.files.length > 0) {
                if (confirm(`Import data dari file: ${fileInput.files[0].name}?`)) {
                    document.getElementById('importForm').submit();
                } else {
                    fileInput.value = '';
                }
            }
        }

        function showDeleteConfirmation() {
            document.getElementById('deleteModal').style.display = 'block';
        }

        function hideDeleteConfirmation() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                hideDeleteConfirmation();
            }
        }

        // Prevent form resubmission on page refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
    </script>
</body>
</html>