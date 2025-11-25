<?php
require_once 'functions.php';
$db = connectDB();

// Proses tambah produk jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_produk'])) {
    $kode_produk = $_POST['kode_produk'];
    $nama_produk = $_POST['nama_produk'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $kategori = $_POST['kategori'];

    if ($db) {
        try {
            $stmt = $db->prepare("INSERT INTO produk (kode_produk, nama_produk, harga, stok, kategori) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$kode_produk, $nama_produk, $harga, $stok, $kategori]);
            
            $success = "Produk berhasil ditambahkan!";
            // Refresh halaman untuk menampilkan data terbaru
            header("Location: produk.php");
            exit;
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Proses edit produk jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_produk'])) {
    $id = $_POST['id'];
    $kode_produk = $_POST['kode_produk'];
    $nama_produk = $_POST['nama_produk'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];
    $kategori = $_POST['kategori'];

    if ($db) {
        try {
            $stmt = $db->prepare("UPDATE produk SET kode_produk = ?, nama_produk = ?, harga = ?, stok = ?, kategori = ? WHERE id = ?");
            $stmt->execute([$kode_produk, $nama_produk, $harga, $stok, $kategori, $id]);
            
            $success = "Produk berhasil diupdate!";
            // Refresh halaman untuk menampilkan data terbaru
            header("Location: produk.php");
            exit;
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Proses hapus produk
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    if ($db) {
        try {
            $stmt = $db->prepare("DELETE FROM produk WHERE id = ?");
            $stmt->execute([$id]);
            
            $success = "Produk berhasil dihapus!";
            // Refresh halaman untuk menampilkan data terbaru
            header("Location: produk.php");
            exit;
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Ambil data produk untuk edit
$produkToEdit = null;
if (isset($_GET['edit'])) {
    $id = $_GET['edit'];
    
    if ($db) {
        try {
            $stmt = $db->prepare("SELECT * FROM produk WHERE id = ?");
            $stmt->execute([$id]);
            $produkToEdit = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}

// Ambil data statistik
if ($db) {
    try {
        // Total Produk
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM produk");
        $stmt->execute();
        $totalProduk = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Total Kategori
        $stmt = $db->prepare("SELECT COUNT(DISTINCT kategori) as total FROM produk");
        $stmt->execute();
        $totalKategori = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Total Stok
        $stmt = $db->prepare("SELECT COALESCE(SUM(stok), 0) as total FROM produk");
        $stmt->execute();
        $totalStok = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        // Ambil semua produk
        $stmt = $db->prepare("SELECT * FROM produk ORDER BY nama_produk");
        $stmt->execute();
        $produkList = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $totalProduk = 0;
        $totalKategori = 0;
        $totalStok = 0;
        $produkList = [];
        error_log("Error loading products: " . $e->getMessage());
    }
} else {
    $totalProduk = 0;
    $totalKategori = 0;
    $totalStok = 0;
    $produkList = [];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOKOTA' - Produk</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .produk-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .btn-tambah {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-tambah:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(102, 126, 234, 0.3);
        }

        .produk-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .table-header {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1fr;
            gap: 1rem;
            padding: 1rem 1.5rem;
            background: #f8f9fa;
            font-weight: bold;
            color: #2d3748;
            border-bottom: 2px solid #e2e8f0;
        }

        .table-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1fr;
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

        .produk-nama {
            font-weight: bold;
            color: #2d3748;
        }

        .kategori-badge {
            background: #e9ecef;
            color: #495057;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            display: inline-block;
        }

        .harga {
            color: #667eea;
            font-weight: bold;
        }

        .stok {
            font-weight: bold;
        }

        .stok.rendah {
            color: #e53e3e;
        }

        .stok.cukup {
            color: #d69e2e;
        }

        .stok.tinggi {
            color: #38a169;
        }

        .aksi-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-edit, .btn-hapus {
            padding: 0.5rem 0.75rem;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.8rem;
            transition: all 0.3s ease;
        }

        .btn-edit {
            background: #4299e1;
            color: white;
        }

        .btn-edit:hover {
            background: #3182ce;
        }

        .btn-hapus {
            background: #e53e3e;
            color: white;
        }

        .btn-hapus:hover {
            background: #c53030;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #718096;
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
            width: 500px;
            max-width: 90%;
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

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: #2d3748;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .modal-buttons {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 2rem;
        }

        .btn-submit {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(102, 126, 234, 0.3);
        }

        .btn-cancel {
            background: #a0aec0;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-cancel:hover {
            background: #718096;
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
            .table-header, .table-row {
                grid-template-columns: 1fr;
                gap: 0.5rem;
            }
            
            .produk-header {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .modal-content {
                margin: 10% auto;
                width: 95%;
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
                <a href="produk.php" class="nav-item active">Produk</a>
                <a href="transaksi.php" class="nav-item">Transaksi</a>
                <a href="informasi.php" class="nav-item">Informasi</a>
            </nav>
        </header>

        <main>
            <div class="produk-header">
                <div>
                    <h2 style="color: #fbfdffff;">Manajemen Produk</h2>
                    <p style="color: #718096; margin-top: 0.5rem;">Kelola data produk</p>
                </div>
                <button class="btn-tambah" onclick="tambahProduk()">+ Tambah Produk</button>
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
                    <div class="stat-label">Total Produk</div>
                    <div class="stat-value"><?php echo $totalProduk; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Kategori</div>
                    <div class="stat-value"><?php echo $totalKategori; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Stock</div>
                    <div class="stat-value"><?php echo $totalStok; ?></div>
                </div>
            </div>

            <div class="search-section">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Cari berdasarkan Nama Produk, Kode Produk, atau Kategori...">
                </div>
            </div>

            <div class="produk-table">
                <div class="table-header">
                    <div>Nama Produk</div>
                    <div>Kategori</div>
                    <div>Kode Produk</div>
                    <div>Harga</div>
                    <div>Stok</div>
                    <div>Aksi</div>
                </div>

                <div id="produkList">
                    <?php if (!empty($produkList)): ?>
                        <?php foreach ($produkList as $item): ?>
                            <?php 
                            $stokClass = '';
                            if ($item['stok'] == 0) {
                                $stokClass = 'rendah';
                            } elseif ($item['stok'] < 10) {
                                $stokClass = 'cukup';
                            } else {
                                $stokClass = 'tinggi';
                            }
                            ?>
                            <div class="table-row" 
                                 data-nama="<?php echo strtolower($item['nama_produk']); ?>" 
                                 data-kategori="<?php echo strtolower($item['kategori'] ?? ''); ?>"
                                 data-kode="<?php echo strtolower($item['kode_produk']); ?>">
                                <div class="produk-nama"><?php echo htmlspecialchars($item['nama_produk']); ?></div>
                                <div>
                                    <span class="kategori-badge"><?php echo htmlspecialchars($item['kategori'] ?? 'Umum'); ?></span>
                                </div>
                                <div class="kode-produk"><?php echo htmlspecialchars($item['kode_produk']); ?></div>
                                <div class="harga">Rp.<?php echo number_format($item['harga'], 0, ',', '.'); ?></div>
                                <div class="stok <?php echo $stokClass; ?>"><?php echo $item['stok']; ?></div>
                                <div class="aksi-buttons">
                                    <button class="btn-edit" onclick="editProduk(<?php echo $item['id']; ?>)">Edit</button>
                                    <button class="btn-hapus" onclick="hapusProduk(<?php echo $item['id']; ?>)">Hapus</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            Tidak ada produk. <a href="#" onclick="tambahProduk()" style="color: #667eea;">Tambah produk pertama</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Tambah Produk -->
    <div id="tambahProdukModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Produk Baru</h3>
                <button class="close" onclick="closeModal('tambahProdukModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="kode_produk">Kode Produk *</label>
                    <input type="text" id="kode_produk" name="kode_produk" required 
                           placeholder="Contoh: PRD001" pattern="[A-Z0-9]+" title="Hanya huruf kapital dan angka">
                </div>

                <div class="form-group">
                    <label for="nama_produk">Nama Produk *</label>
                    <input type="text" id="nama_produk" name="nama_produk" required 
                           placeholder="Contoh: Indomie Goreng">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="harga">Harga *</label>
                        <input type="number" id="harga" name="harga" required 
                               min="0" step="100" placeholder="0">
                    </div>

                    <div class="form-group">
                        <label for="stok">Stok *</label>
                        <input type="number" id="stok" name="stok" required 
                               min="0" placeholder="0">
                    </div>
                </div>

                <div class="form-group">
                    <label for="kategori">Kategori</label>
                    <select id="kategori" name="kategori">
                        <option value="Makanan">Makanan</option>
                        <option value="Minuman">Minuman</option>
                        <option value="Snack">Snack</option>
                        <option value="Kebutuhan">Kebutuhan</option>
                        <option value="Bahan Masak">Bahan Masak</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div class="modal-buttons">
                    <button type="button" class="btn-cancel" onclick="closeModal('tambahProdukModal')">Batal</button>
                    <button type="submit" class="btn-submit" name="tambah_produk">Simpan Produk</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Produk -->
    <div id="editProdukModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Edit Produk</h3>
                <button class="close" onclick="closeModal('editProdukModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <input type="hidden" id="edit_id" name="id">
                <div class="form-group">
                    <label for="edit_kode_produk">Kode Produk *</label>
                    <input type="text" id="edit_kode_produk" name="kode_produk" required 
                           placeholder="Contoh: PRD001" pattern="[A-Z0-9]+" title="Hanya huruf kapital dan angka">
                </div>

                <div class="form-group">
                    <label for="edit_nama_produk">Nama Produk *</label>
                    <input type="text" id="edit_nama_produk" name="nama_produk" required 
                           placeholder="Contoh: Indomie Goreng">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_harga">Harga *</label>
                        <input type="number" id="edit_harga" name="harga" required 
                               min="0" step="100" placeholder="0">
                    </div>

                    <div class="form-group">
                        <label for="edit_stok">Stok *</label>
                        <input type="number" id="edit_stok" name="stok" required 
                               min="0" placeholder="0">
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_kategori">Kategori</label>
                    <select id="edit_kategori" name="kategori">
                        <option value="Makanan">Makanan</option>
                        <option value="Minuman">Minuman</option>
                        <option value="Snack">Snack</option>
                        <option value="Kebutuhan">Kebutuhan</option>
                        <option value="Bahan Masak">Bahan Masak</option>
                        <option value="Lainnya">Lainnya</option>
                    </select>
                </div>

                <div class="modal-buttons">
                    <button type="button" class="btn-cancel" onclick="closeModal('editProdukModal')">Batal</button>
                    <button type="submit" class="btn-submit" name="edit_produk">Update Produk</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Search functionality - Improved version
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('.table-row');
            
            rows.forEach(function(row) {
                const nama = row.getAttribute('data-nama');
                const kategori = row.getAttribute('data-kategori');
                const kode = row.getAttribute('data-kode');
                
                // Cari di semua field: nama, kategori, dan kode produk
                if (nama.includes(searchTerm) || 
                    kategori.includes(searchTerm) || 
                    kode.includes(searchTerm)) {
                    row.style.display = 'grid';
                } else {
                    row.style.display = 'none';
                }
            });
        });

        function tambahProduk() {
            document.getElementById('tambahProdukModal').style.display = 'block';
        }

        function editProduk(id) {
            // Redirect ke halaman yang sama dengan parameter edit
            window.location.href = 'produk.php?edit=' + id;
        }

        function hapusProduk(id) {
            if (confirm('Apakah Anda yakin ingin menghapus produk ini?')) {
                window.location.href = 'produk.php?hapus=' + id;
            }
        }

        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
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

        // Auto-generate kode produk untuk form tambah
        document.getElementById('nama_produk').addEventListener('input', function(e) {
            const kodeInput = document.getElementById('kode_produk');
            if (!kodeInput.value) {
                // Generate kode dari 3 huruf pertama nama produk
                const nama = e.target.value.toUpperCase().replace(/[^A-Z]/g, '');
                if (nama.length >= 3) {
                    kodeInput.value = 'PRD' + nama.substring(0, 3);
                }
            }
        });

        // Show edit modal if there's a product to edit
        <?php if ($produkToEdit): ?>
        document.addEventListener('DOMContentLoaded', function() {
            // Fill the edit form with product data
            document.getElementById('edit_id').value = '<?php echo $produkToEdit['id']; ?>';
            document.getElementById('edit_kode_produk').value = '<?php echo $produkToEdit['kode_produk']; ?>';
            document.getElementById('edit_nama_produk').value = '<?php echo $produkToEdit['nama_produk']; ?>';
            document.getElementById('edit_harga').value = '<?php echo $produkToEdit['harga']; ?>';
            document.getElementById('edit_stok').value = '<?php echo $produkToEdit['stok']; ?>';
            document.getElementById('edit_kategori').value = '<?php echo $produkToEdit['kategori']; ?>';
            
            // Show the edit modal
            document.getElementById('editProdukModal').style.display = 'block';
        });
        <?php endif; ?>

        // Enhanced search with better user experience
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            
            // Clear search when pressing Escape
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    searchInput.value = '';
                    searchInput.dispatchEvent(new Event('input'));
                }
            });
            
            // Focus search input when page loads
            searchInput.focus();
        });
    </script>
</body>
</html>