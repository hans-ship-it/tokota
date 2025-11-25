<?php
require_once 'functions.php';
 $db = connectDB();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOKOTA' - Kasir</title>
    <link rel="stylesheet" href="style.css">

    <style>
        :root {
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --accent-color: #f093fb;
            --success-color: #48bb78;
            --warning-color: #f6ad55;
            --danger-color: #fc8181;
            --dark-color: #2d3748;
            --light-color: #f7fafc;
            --text-color: #4a5568;
            --border-radius: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.12), 0 1px 2px rgba(0, 0, 0, 0.24);
            --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 20px rgba(0, 0, 0, 0.15), 0 6px 6px rgba(0, 0, 0, 0.1);
            --shadow-xl: 0 15px 25px rgba(0, 0, 0, 0.15), 0 10px 10px rgba(0, 0, 0, 0.04);
        }

 
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

  
        .main-nav {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
            position: relative;
            z-index: 1;
        }

        .nav-item {
            color: white;
            text-decoration: none;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            transition: var(--transition);
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .nav-item::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: left 0.5s ease;
        }

        .nav-item:hover::before {
            left: 100%;
        }

        .nav-item:hover,
        .nav-item.active {
            background: rgba(255, 255, 255, 0.25);
            border-color: white;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* ======================================================= */
        /* PERUBAHAN DIMULAI DI SINI */
        /* ======================================================= */

        /* Animasi untuk seluruh konten utama */
        main {
            opacity: 0; /* Mulai dari transparan */
            transform: translateY(15px); /* Mulai dari sedikit di bawah */
            animation: pageFadeIn 0.7s ease-out forwards; /* Jalankan animasi sekali */
        }

        @keyframes pageFadeIn {
            to {
                opacity: 1; /* Akhir menjadi opaque */
                transform: translateY(0); /* Kembali ke posisi semula */
            }
        }



        .section-title {
            margin-bottom: 1.5rem;
            color:white;
            position: relative;
            padding-bottom: 0.5rem;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .section-title::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 0;
            width: 60px;
            height: 3px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            border-radius: 3px;
        }

        .kasir-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-top: 2rem;
        }

        .produk-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            position: relative;
            overflow: hidden;
        }

        .produk-section::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
        }

        .keranjang-section {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-md);
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        .keranjang-section::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, var(--secondary-color), var(--primary-color));
        }

        .search-box {
            margin-bottom: 1.5rem;
            position: relative;
        }

        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
        }

        .search-box::before {
            content: "\f002";
            font-family: "Font Awesome 6 Free";
            font-weight: 900;
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-color);
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .produk-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }

        .produk-item {
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            padding: 1rem;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .produk-item::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .produk-item:hover::before {
            opacity: 1;
        }

        .produk-item:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .produk-item.active {
            border-color: var(--primary-color);
            background-color: rgba(102, 126, 234, 0.1);
        }

        .produk-nama {
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
            position: relative;
            z-index: 1;
        }

        .produk-harga {
            color: var(--primary-color);
            font-weight: bold;
            margin-bottom: 0.25rem;
            position: relative;
            z-index: 1;
        }

        .produk-stok {
            color: var(--text-color);
            font-size: 0.9rem;
            position: relative;
            z-index: 1;
        }

        .keranjang-items {
            max-height: 400px;
            overflow-y: auto;
            margin-bottom: 1.5rem;
        }

        .keranjang-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e2e8f0;
            transition: var(--transition);
        }

        .keranjang-item:hover {
            background-color: rgba(102, 126, 234, 0.05);
            padding-left: 0.5rem;
        }

        .keranjang-item:last-child {
            border-bottom: none;
        }

        .item-info {
            flex: 1;
        }

        .item-nama {
            font-weight: bold;
            margin-bottom: 0.25rem;
        }

        .item-details {
            display: flex;
            justify-content: space-between;
            color: var(--text-color);
            font-size: 0.9rem;
        }

        .item-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .qty-btn {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            width: 25px;
            height: 25px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
        }

        .qty-btn:hover {
            background: var(--secondary-color);
            transform: scale(1.1);
        }

        .item-qty {
            margin: 0 0.5rem;
            font-weight: bold;
        }

        .total-section {
            border-top: 2px solid #e2e8f0;
            padding-top: 1rem;
            margin-bottom: 1.5rem;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .total-amount {
            font-size: 1.5rem;
            font-weight: bold;
            background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .checkout-btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .checkout-btn::before {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s ease;
        }

        .checkout-btn:hover::before {
            left: 100%;
        }

        .checkout-btn:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .checkout-btn:disabled {
            background: #a0aec0;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .empty-cart {
            text-align: center;
            color: var(--text-color);
            padding: 2rem;
        }

        .remove-btn {
            background: var(--danger-color);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 0.25rem 0.5rem;
            cursor: pointer;
            font-size: 0.8rem;
            transition: var(--transition);
        }

        .remove-btn:hover {
            background: #e53e3e;
            transform: scale(1.05);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            header {
                padding: 1rem;
            }
            
            header h1 {
                font-size: 2rem;
            }
            
            .main-nav {
                flex-direction: column;
                align-items: center;
            }
            
            .nav-item {
                width: 100%;
                text-align: center;
            }
            
            .kasir-container {
                grid-template-columns: 1fr;
            }
            
            .keranjang-section {
                position: static;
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
                <a href="kasir.php" class="nav-item active">Kasir</a>
                <a href="produk.php" class="nav-item">Produk</a>
                <a href="transaksi.php" class="nav-item">Transaksi</a>
                <a href="informasi.php" class="nav-item">Informasi</a>
            </nav>
        </header>

        <main>
            <h2 class="section-title">Point Of Sale</h2>
            <p style="margin-bottom: 2rem; color: #718096;">Pilih produk</p>

            <div class="kasir-container">
                <!-- Produk Section -->
                <div class="produk-section">
                    <div class="search-box">
                        <input type="text" id="searchProduk" placeholder="Cari Produk...">
                    </div>

                    <div class="produk-grid" id="produkList">
                        <?php
                        if ($db):
                            try {
                                $stmt = $db->prepare("SELECT * FROM produk WHERE stok > 0 ORDER BY nama_produk");
                                $stmt->execute();
                                $produk = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                
                                if (!empty($produk)):
                                    foreach ($produk as $item): ?>
                                        <div class="produk-item" data-id="<?= $item['id'] ?>" data-nama="<?= htmlspecialchars($item['nama_produk']) ?>" data-harga="<?= $item['harga'] ?>" data-stok="<?= $item['stok'] ?>">
                                            <div class="produk-nama"><?= htmlspecialchars($item['nama_produk']) ?></div>
                                            <div class="produk-harga">Rp.<?= number_format($item['harga'], 0, ',', '.') ?></div>
                                            <div class="produk-stok">Stok: <?= $item['stok'] ?></div>
                                        </div>
                                    <?php endforeach;
                                else: ?>
                                    <div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #718096;">
                                        Tidak ada produk tersedia
                                    </div>
                                <?php endif;
                            } catch (PDOException $e) {
                                echo '<div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #e53e3e;">Error loading products</div>';
                            }
                        else: ?>
                            <div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #718096;">
                                Database tidak tersedia
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Keranjang Section -->
                <div class="keranjang-section">
                    <h3 style="margin-bottom: 1.5rem; position: relative; padding-bottom: 0.5rem;">
                        Keranjang
                        <span style="position: absolute; bottom: 0; left: 0; width: 40px; height: 3px; background: linear-gradient(90deg, var(--secondary-color), var(--primary-color)); border-radius: 3px;"></span>
                    </h3>
                    
                    <div class="keranjang-items" id="keranjangItems">
                        <div class="empty-cart">
                            <i class="fas fa-shopping-cart" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                            <p>Keranjang kosong</p>
                        </div>
                    </div>

                    <div class="total-section">
                        <div class="total-row">
                            <span>Total:</span>
                            <span class="total-amount" id="totalAmount">Rp.0</span>
                        </div>
                    </div>

                    <button class="checkout-btn" id="checkoutBtn" disabled>
                        <i class="fas fa-credit-card" style="margin-right: 0.5rem;"></i>
                        Checkout
                    </button>
                </div>
            </div>
        </main>
    </div>

    <script>
        class KasirApp {
            constructor() {
                this.keranjang = [];
                this.produkList = [];
                this.init();
            }

            init() {
                this.loadProdukData();
                this.bindEvents();
                this.updateKeranjangDisplay();
            }

            loadProdukData() {
                const produkItems = document.querySelectorAll('.produk-item');
                produkItems.forEach(item => {
                    this.produkList.push({
                        id: parseInt(item.dataset.id),
                        nama: item.dataset.nama,
                        harga: parseInt(item.dataset.harga),
                        stok: parseInt(item.dataset.stok)
                    });
                });
            }

            bindEvents() {
                // Produk item click
                document.querySelectorAll('.produk-item').forEach(item => {
                    item.addEventListener('click', () => {
                        this.tambahKeKeranjang(
                            parseInt(item.dataset.id),
                            item.dataset.nama,
                            parseInt(item.dataset.harga),
                            parseInt(item.dataset.stok)
                        );
                        
                        // Animasi feedback
                        item.style.transform = 'scale(0.95)';
                        setTimeout(() => {
                            item.style.transform = '';
                        }, 200);
                    });
                });

                // Search functionality
                document.getElementById('searchProduk').addEventListener('input', (e) => {
                    this.filterProduk(e.target.value);
                });

                // Checkout button
                document.getElementById('checkoutBtn').addEventListener('click', () => {
                    this.checkout();
                });
            }

            tambahKeKeranjang(id, nama, harga, stok) {
                const existingItem = this.keranjang.find(item => item.id === id);
                
                if (existingItem) {
                    if (existingItem.qty < stok) {
                        existingItem.qty++;
                    } else {
                        this.showNotification('Stok tidak mencukupi!', 'warning');
                        return;
                    }
                } else {
                    if (stok > 0) {
                        this.keranjang.push({
                            id: id,
                            nama: nama,
                            harga: harga,
                            qty: 1,
                            stok: stok
                        });
                        this.showNotification('Produk ditambahkan ke keranjang', 'success');
                    } else {
                        this.showNotification('Stok habis!', 'danger');
                        return;
                    }
                }

                this.updateKeranjangDisplay();
            }

            updateQty(id, change) {
                const item = this.keranjang.find(item => item.id === id);
                if (item) {
                    item.qty += change;
                    
                    if (item.qty <= 0) {
                        this.hapusDariKeranjang(id);
                    } else if (item.qty > item.stok) {
                        item.qty = item.stok;
                        this.showNotification('Stok tidak mencukupi!', 'warning');
                    }
                    
                    this.updateKeranjangDisplay();
                }
            }

            hapusDariKeranjang(id) {
                this.keranjang = this.keranjang.filter(item => item.id !== id);
                this.updateKeranjangDisplay();
                this.showNotification('Produk dihapus dari keranjang', 'info');
            }

            updateKeranjangDisplay() {
                const keranjangItems = document.getElementById('keranjangItems');
                const totalAmount = document.getElementById('totalAmount');
                const checkoutBtn = document.getElementById('checkoutBtn');

                if (this.keranjang.length === 0) {
                    keranjangItems.innerHTML = `
                        <div class="empty-cart">
                            <i class="fas fa-shopping-cart" style="font-size: 2rem; margin-bottom: 1rem; opacity: 0.5;"></i>
                            <p>Keranjang kosong</p>
                        </div>
                    `;
                    totalAmount.textContent = 'Rp.0';
                    checkoutBtn.disabled = true;
                    return;
                }

                let total = 0;
                let html = '';

                this.keranjang.forEach(item => {
                    const subtotal = item.harga * item.qty;
                    total += subtotal;

                    html += `
                        <div class="keranjang-item">
                            <div class="item-info">
                                <div class="item-nama">${item.nama}</div>
                                <div class="item-details">
                                    <span>Rp.${item.harga.toLocaleString()}</span>
                                    <span>Subtotal: Rp.${subtotal.toLocaleString()}</span>
                                </div>
                            </div>
                            <div class="item-actions">
                                <button class="qty-btn" onclick="kasirApp.updateQty(${item.id}, -1)">-</button>
                                <span class="item-qty">${item.qty}</span>
                                <button class="qty-btn" onclick="kasirApp.updateQty(${item.id}, 1)">+</button>
                                <button class="remove-btn" onclick="kasirApp.hapusDariKeranjang(${item.id})">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    `;
                });

                keranjangItems.innerHTML = html;
                totalAmount.textContent = `Rp.${total.toLocaleString()}`;
                checkoutBtn.disabled = false;
            }

            filterProduk(searchTerm) {
                const produkItems = document.querySelectorAll('.produk-item');
                const term = searchTerm.toLowerCase();

                produkItems.forEach(item => {
                    const nama = item.dataset.nama.toLowerCase();
                    if (nama.includes(term)) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            }

            checkout() {
                if (this.keranjang.length === 0) return;

                const total = this.keranjang.reduce((sum, item) => sum + (item.harga * item.qty), 0);
                
                // Simpan ke sessionStorage untuk halaman checkout
                sessionStorage.setItem('keranjang', JSON.stringify(this.keranjang));
                sessionStorage.setItem('total', total.toString());
                
                // Redirect ke halaman checkout
                window.location.href = 'checkout.php';
            }

            showNotification(message, type) {
                // Buat elemen notifikasi
                const notification = document.createElement('div');
                notification.className = `notification notification-${type}`;
                notification.innerHTML = `
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'warning' ? 'exclamation-triangle' : type === 'danger' ? 'times-circle' : 'info-circle'}"></i>
                    <span>${message}</span>
                `;
                
                // Tambahkan ke body
                document.body.appendChild(notification);
                
                // Tampilkan notifikasi
                setTimeout(() => {
                    notification.classList.add('show');
                }, 10);
                
                // Hapus notifikasi setelah 3 detik
                setTimeout(() => {
                    notification.classList.remove('show');
                    setTimeout(() => {
                        document.body.removeChild(notification);
                    }, 300);
                }, 3000);
            }
        }

        // Tambahkan CSS untuk notifikasi
        const notificationStyles = document.createElement('style');
        notificationStyles.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                color: white;
                display: flex;
                align-items: center;
                gap: 0.5rem;
                transform: translateX(120%);
                transition: transform 0.3s ease;
                z-index: 1000;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            }
            
            .notification.show {
                transform: translateX(0);
            }
            
            .notification-success {
                background-color: var(--success-color);
            }
            
            .notification-warning {
                background-color: var(--warning-color);
            }
            
            .notification-danger {
                background-color: var(--danger-color);
            }
            
            .notification-info {
                background-color: var(--primary-color);
            }
        `;
        document.head.appendChild(notificationStyles);

        // Initialize app
        const kasirApp = new KasirApp();
    </script>
</body>
</html>