<?php
require_once 'functions.php';
$db = connectDB();

// Proses checkout jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $keranjang = json_decode($_POST['keranjang_data'], true);
    $total = floatval($_POST['total']);
    $pembayaran = $_POST['pembayaran'];
    $uang_dibayar = floatval($_POST['uang_dibayar']);
    
    if ($db && !empty($keranjang)) {
        try {
            // Generate invoice number
            $invoice = 'BRG-' . date('YmdHis');
            
            // Mulai transaction
            $db->beginTransaction();
            
            // Insert transaksi
            $stmt = $db->prepare("INSERT INTO transaksi (invoice, total, pembayaran) VALUES (?, ?, ?)");
            $stmt->execute([$invoice, $total, $pembayaran]);
            $transaksi_id = $db->lastInsertId();
            
            // Insert transaksi detail dan update stok
            foreach ($keranjang as $item) {
                // Insert detail transaksi
                $stmt = $db->prepare("INSERT INTO transaksi_detail (transaksi_id, produk_id, qty, harga) VALUES (?, ?, ?, ?)");
                $stmt->execute([$transaksi_id, $item['id'], $item['qty'], $item['harga']]);
                
                // Update stok produk
                $stmt = $db->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");
                $stmt->execute([$item['qty'], $item['id']]);
            }
            
            $db->commit();
            
            // Generate PDF invoice
            $pdf_path = generateInvoicePDF($transaksi_id, $db);
            
            // Redirect ke halaman sukses
            header("Location: checkout_success.php?invoice=" . $invoice . "&transaksi_id=" . $transaksi_id);
            exit;
            
        } catch (PDOException $e) {
            $db->rollBack();
            $error = "Error saat checkout: " . $e->getMessage();
        }
    }
}

// Ambil data dari sessionStorage (akan dihandle oleh JavaScript)
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOKOTA' - Checkout</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .checkout-container {
            max-width: 600px;
            margin: 2rem auto;
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .checkout-header {
            text-align: center;
            margin-bottom: 2rem;
            border-bottom: 2px solid #667eea;
            padding-bottom: 1rem;
        }

        .checkout-items {
            margin-bottom: 2rem;
            color: #000000ff;
        }

        .checkout-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .item-info {
            flex: 1;
        }

        .item-nama {
            font-weight: bold;
            margin-bottom: 0.25rem;
        }

        .item-details {
            color: #718096;
            font-size: 0.9rem;
        }

        .item-subtotal {
            font-weight: bold;
            color: #667eea;
        }

        .checkout-summary {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            color: #000000ff;
        }

        .summary-total {
            font-size: 1.25rem;
            font-weight: bold;
            color: #2d3748;
            border-top: 2px solid #e2e8f0;
            padding-top: 0.5rem;
            margin-top: 0.5rem;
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

        .form-group select, .form-group input {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-checkout {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-checkout:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(102, 126, 234, 0.3);
        }

        .btn-checkout:disabled {
            background: #a0aec0;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .error-message {
            background: #fed7d7;
            color: #c53030;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            text-align: center;
        }

        .empty-cart {
            text-align: center;
            padding: 2rem;
            color: #718096;
        }

        .kembalian {
            color: #38a169;
            font-weight: bold;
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
                <a href="informasi.php" class="nav-item">Informasi</a>
            </nav>
        </header>

        <main>
            <div class="checkout-container">
                <div class="checkout-header">
                    <h2 style="color: #000000ff;">Checkout</h2>
                    <p style="color: #000000ff; margin-top: 0.5rem;">Selesaikan transaksi Anda</p>
                </div>

                <?php if (isset($error)): ?>
                    <div class="error-message">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div id="checkoutContent">
                    <!-- Content akan diisi oleh JavaScript -->
                    <div class="empty-cart">
                        Keranjang kosong. Silakan kembali ke halaman kasir.
                    </div>
                </div>

                <form id="checkoutForm" method="POST" style="display: none;">
                    <input type="hidden" name="keranjang_data" id="keranjangData">
                    <input type="hidden" name="total" id="totalData">
                    
                    <div class="form-group">
                        <label for="pembayaran">Metode Pembayaran</label>
                        <select name="pembayaran" id="pembayaran" required>
                            <option value="">Pilih metode pembayaran</option>
                            <option value="Cash">Cash</option>
                            <option value="Transfer">Transfer</option>
                        </select>
                    </div>

                    <div class="form-group" id="cashGroup" style="display: none;">
                        <label for="uang_dibayar">Uang Dibayar</label>
                        <input type="number" name="uang_dibayar" id="uang_dibayar" min="0" step="1000">
                        <small style="color: #718096; display: block; margin-top: 0.25rem;">
                            Kembalian: <span id="kembalianText">Rp.0</span>
                        </small>
                    </div>

                    <button type="submit" class="btn-checkout" id="submitCheckout">
                        Proses Checkout
                    </button>
                </form>

                <div style="text-align: center; margin-top: 1rem;">
                    <a href="kasir.php" style="color: #667eea; text-decoration: none;">← Kembali ke Kasir</a>
                </div>
            </div>
        </main>
    </div>

    <script>
        class CheckoutApp {
            constructor() {
                this.keranjang = [];
                this.total = 0;
                this.init();
            }

            init() {
                this.loadFromSession();
                this.bindEvents();
                this.updateDisplay();
            }

            loadFromSession() {
                const keranjangData = sessionStorage.getItem('keranjang');
                const totalData = sessionStorage.getItem('total');
                
                if (keranjangData && totalData) {
                    this.keranjang = JSON.parse(keranjangData);
                    this.total = parseFloat(totalData);
                }
            }

            bindEvents() {
                // Pembayaran method change
                document.getElementById('pembayaran').addEventListener('change', (e) => {
                    this.toggleCashInput(e.target.value);
                });

                // Uang dibayar input
                document.getElementById('uang_dibayar').addEventListener('input', (e) => {
                    this.calculateKembalian(e.target.value);
                });

                // Form submission
                document.getElementById('checkoutForm').addEventListener('submit', (e) => {
                    e.preventDefault();
                    this.processCheckout();
                });
            }

            updateDisplay() {
                const checkoutContent = document.getElementById('checkoutContent');
                const checkoutForm = document.getElementById('checkoutForm');

                if (this.keranjang.length === 0) {
                    checkoutContent.innerHTML = '<div class="empty-cart">Keranjang kosong. Silakan kembali ke halaman kasir.</div>';
                    checkoutForm.style.display = 'none';
                    return;
                }

                // Update items display
                let itemsHtml = `
                    <div class="checkout-items">
                        <h3 style="color: #000000ff; margin-bottom: 1rem;">Items dalam Keranjang</h3>
                `;

                this.keranjang.forEach(item => {
                    const subtotal = item.harga * item.qty;
                    itemsHtml += `
                        <div class="checkout-item">
                            <div class="item-info">
                                <div class="item-nama">${item.nama}</div>
                                <div class="item-details">
                                    ${item.qty} x Rp.${item.harga.toLocaleString()}
                                </div>
                            </div>
                            <div class="item-subtotal">
                                Rp.${subtotal.toLocaleString()}
                            </div>
                        </div>
                    `;
                });

                itemsHtml += '</div>';

                // Update summary
                itemsHtml += `
                    <div class="checkout-summary">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span>Rp.${this.total.toLocaleString()}</span>
                        </div>
                        <div class="summary-row summary-total">
                            <span>Total:</span>
                            <span>Rp.${this.total.toLocaleString()}</span>
                        </div>
                    </div>
                `;

                checkoutContent.innerHTML = itemsHtml;
                checkoutForm.style.display = 'block';

                // Set hidden form values
                document.getElementById('keranjangData').value = JSON.stringify(this.keranjang);
                document.getElementById('totalData').value = this.total;
            }

            toggleCashInput(pembayaran) {
                const cashGroup = document.getElementById('cashGroup');
                const uangDibayar = document.getElementById('uang_dibayar');
                
                if (pembayaran === 'Cash') {
                    cashGroup.style.display = 'block';
                    uangDibayar.required = true;
                } else {
                    cashGroup.style.display = 'none';
                    uangDibayar.required = false;
                    document.getElementById('kembalianText').textContent = 'Rp.0';
                }
            }

            calculateKembalian(uangDibayar) {
                const uang = parseFloat(uangDibayar) || 0;
                const kembalian = uang - this.total;
                
                if (kembalian >= 0) {
                    document.getElementById('kembalianText').textContent = `Rp.${kembalian.toLocaleString()}`;
                    document.getElementById('kembalianText').className = 'kembalian';
                } else {
                    document.getElementById('kembalianText').textContent = `Kurang: Rp.${Math.abs(kembalian).toLocaleString()}`;
                    document.getElementById('kembalianText').style.color = '#e53e3e';
                }
            }

            processCheckout() {
                const pembayaran = document.getElementById('pembayaran').value;
                const uangDibayar = document.getElementById('uang_dibayar').value;

                if (pembayaran === 'Cash' && parseFloat(uangDibayar) < this.total) {
                    alert('Uang yang dibayar kurang dari total!');
                    return;
                }

                // Submit form
                document.getElementById('checkoutForm').submit();
            }
        }

        // Initialize app
        const checkoutApp = new CheckoutApp();
    </script>
</body>
</html>