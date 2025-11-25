<?php
// Cek apakah file sudah di-include
if (!defined('FUNCTIONS_LOADED')) {
    define('FUNCTIONS_LOADED', true);
    
    error_log("Loading functions.php from: " . __FILE__);

    function connectDB() {
        $host = 'mysql';
        $dbname = 'kasir_db';
        $username = 'kasir_user';
        $password = 'kasir_password';
        
        // Retry mechanism
        $maxAttempts = 10;
        $attempt = 0;
        
        while ($attempt < $maxAttempts) {
            try {
                $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Test connection
                $pdo->query("SELECT 1");
                return $pdo;
                
            } catch (PDOException $e) {
                $attempt++;
                if ($attempt >= $maxAttempts) {
                    error_log("Koneksi database gagal setelah $maxAttempts attempts: " . $e->getMessage());
                    return null;
                }
                sleep(2); // Tunggu 2 detik sebelum retry
            }
        }
        
        return null;
    }

    function getPenjualanHariIni($pdo) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) as total FROM transaksi WHERE DATE(created_at) = CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Error getPenjualanHariIni: " . $e->getMessage());
            return 0;
        }
    }

    function getJumlahTransaksiHariIni($pdo) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as jumlah FROM transaksi WHERE DATE(created_at) = CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['jumlah'];
        } catch (PDOException $e) {
            error_log("Error getJumlahTransaksiHariIni: " . $e->getMessage());
            return 0;
        }
    }

    function getTotalPendapatan($pdo) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) as total FROM transaksi");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Error getTotalPendapatan: " . $e->getMessage());
            return 0;
        }
    }

    function getProdukTerjual($pdo) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(td.qty), 0) as total FROM transaksi_detail td 
                                  JOIN transaksi t ON td.transaksi_id = t.id");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Error getProdukTerjual: " . $e->getMessage());
            return 0;
        }
    }

    function getTransaksiTerbaru($pdo, $limit = 5) {
        if (!$pdo) return [];
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM transaksi ORDER BY created_at DESC LIMIT ?");
            $stmt->bindValue(1, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getTransaksiTerbaru: " . $e->getMessage());
            return [];
        }
    }

    function getNamaProdukTransaksi($pdo, $transaksi_id) {
        if (!$pdo) return 'Produk';
        
        try {
            $stmt = $pdo->prepare("SELECT p.nama_produk FROM transaksi_detail td 
                                  JOIN produk p ON td.produk_id = p.id 
                                  WHERE td.transaksi_id = ? LIMIT 1");
            $stmt->execute([$transaksi_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result['nama_produk'] : 'Produk';
        } catch (PDOException $e) {
            error_log("Error getNamaProdukTransaksi: " . $e->getMessage());
            return 'Produk';
        }
    }

    function getJumlahItemTransaksi($pdo, $transaksi_id) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT SUM(qty) as total FROM transaksi_detail WHERE transaksi_id = ?");
            $stmt->execute([$transaksi_id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'] ?? 0;
        } catch (PDOException $e) {
            error_log("Error getJumlahItemTransaksi: " . $e->getMessage());
            return 0;
        }
    }

    function formatTanggal($datetime) {
        $timestamp = strtotime($datetime);
        $bulan = [
            'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
        ];
        $hari = date('d', $timestamp);
        $bulanIndex = date('n', $timestamp) - 1;
        $tahun = date('y', $timestamp);
        $waktu = date('H:i', $timestamp);
        
        return $hari . ' ' . $bulan[$bulanIndex] . ', ' . $waktu;
    }

    function isDatabaseConnected($pdo) {
        return $pdo !== null;
    }

    function generateInvoicePDF($transaksi_id, $pdo) {
        if (!$pdo) return null;
        
        try {
            // Cek apakah vendor/autoload.php ada
            $autoloadPath = __DIR__ . '/vendor/autoload.php';
            if (!file_exists($autoloadPath)) {
                // Jika tidak ada, buat invoice sederhana tanpa PDF
                error_log("vendor/autoload.php not found, creating simple invoice");
                return createSimpleInvoice($transaksi_id, $pdo);
            }
            
            require_once($autoloadPath);
            
            // Ambil data transaksi
            $stmt = $pdo->prepare("SELECT * FROM transaksi WHERE id = ?");
            $stmt->execute([$transaksi_id]);
            $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaksi) {
                error_log("Transaksi not found: " . $transaksi_id);
                return null;
            }
            
            // Ambil detail transaksi
            $stmt = $pdo->prepare("SELECT td.*, p.nama_produk FROM transaksi_detail td 
                                  JOIN produk p ON td.produk_id = p.id 
                                  WHERE td.transaksi_id = ?");
            $stmt->execute([$transaksi_id]);
            $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Buat PDF
            $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
            
            // Set document information
            $pdf->SetCreator('TOKOTA Kasir System');
            $pdf->SetAuthor('TOKOTA');
            $pdf->SetTitle('Invoice ' . $transaksi['invoice']);
            $pdf->SetSubject('Invoice Transaksi');
            
            // Add a page
            $pdf->AddPage();
            
            // Content
            $html = '
            <h1>TOKOTA\'</h1>
            <h2>INVOICE</h2>
            <hr>
            <table>
                <tr>
                    <td><strong>Invoice:</strong> ' . $transaksi['invoice'] . '</td>
                    <td><strong>Tanggal:</strong> ' . formatTanggal($transaksi['created_at']) . '</td>
                </tr>
            </table>
            <br>
            <table border="1" cellpadding="5">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Qty</th>
                        <th>Harga</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>';
            
            foreach ($details as $detail) {
                $subtotal = $detail['qty'] * $detail['harga'];
                $html .= '
                    <tr>
                        <td>' . $detail['nama_produk'] . '</td>
                        <td>' . $detail['qty'] . '</td>
                        <td>Rp ' . number_format($detail['harga'], 0, ',', '.') . '</td>
                        <td>Rp ' . number_format($subtotal, 0, ',', '.') . '</td>
                    </tr>';
            }
            
            $html .= '
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" align="right"><strong>Total:</strong></td>
                        <td><strong>Rp ' . number_format($transaksi['total'], 0, ',', '.') . '</strong></td>
                    </tr>
                    <tr>
                        <td colspan="3" align="right"><strong>Pembayaran:</strong></td>
                        <td><strong>' . $transaksi['pembayaran'] . '</strong></td>
                    </tr>
                </tfoot>
            </table>
            <br>
            <p><em>Terima kasih telah berbelanja di TOKOTA\'</em></p>';
            
            $pdf->writeHTML($html, true, false, true, false, '');
            
            // Simpan file PDF
            $filename = 'invoices/' . $transaksi['invoice'] . '.pdf';
            $pdf->Output(__DIR__ . '/' . $filename, 'F');
            
            return $filename;
        } catch (Exception $e) {
            error_log("Error generateInvoicePDF: " . $e->getMessage());
            // Fallback ke simple invoice
            return createSimpleInvoice($transaksi_id, $pdo);
        }
    }

    function createSimpleInvoice($transaksi_id, $pdo) {
        try {
            // Ambil data transaksi
            $stmt = $pdo->prepare("SELECT * FROM transaksi WHERE id = ?");
            $stmt->execute([$transaksi_id]);
            $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$transaksi) return null;
            
            // Buat file text sederhana sebagai pengganti PDF
            $filename = 'invoices/' . $transaksi['invoice'] . '.txt';
            $content = "================================\n";
            $content .= "           TOKOTA'            \n";
            $content .= "================================\n";
            $content .= "INVOICE: " . $transaksi['invoice'] . "\n";
            $content .= "Tanggal: " . formatTanggal($transaksi['created_at']) . "\n";
            $content .= "--------------------------------\n";
            
            // Ambil detail items
            $stmt = $pdo->prepare("SELECT td.*, p.nama_produk FROM transaksi_detail td 
                                  JOIN produk p ON td.produk_id = p.id 
                                  WHERE td.transaksi_id = ?");
            $stmt->execute([$transaksi_id]);
            $details = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            foreach ($details as $detail) {
                $subtotal = $detail['qty'] * $detail['harga'];
                $content .= $detail['nama_produk'] . " (" . $detail['qty'] . " x Rp" . 
                           number_format($detail['harga'], 0, ',', '.') . ") = Rp" . 
                           number_format($subtotal, 0, ',', '.') . "\n";
            }
            
            $content .= "--------------------------------\n";
            $content .= "TOTAL: Rp " . number_format($transaksi['total'], 0, ',', '.') . "\n";
            $content .= "Pembayaran: " . $transaksi['pembayaran'] . "\n";
            $content .= "================================\n";
            $content .= "Terima kasih telah berbelanja!\n";
            $content .= "================================\n";
            
            // Pastikan folder invoices ada
            if (!is_dir(__DIR__ . '/invoices')) {
                mkdir(__DIR__ . '/invoices', 0755, true);
            }
            
            file_put_contents(__DIR__ . '/' . $filename, $content);
            
            return $filename;
        } catch (Exception $e) {
            error_log("Error createSimpleInvoice: " . $e->getMessage());
            return null;
        }
    }

    // Fungsi untuk logging
    function logActivity($message, $level = 'info') {
        try {
            // Simple logging tanpa Monolog
            $logMessage = date('Y-m-d H:i:s') . " [$level] $message" . PHP_EOL;
            
            // Pastikan folder logs ada
            if (!is_dir(__DIR__ . '/logs')) {
                mkdir(__DIR__ . '/logs', 0755, true);
            }
            
            file_put_contents(__DIR__ . '/logs/system.log', $logMessage, FILE_APPEND | LOCK_EX);
        } catch (Exception $e) {
            // Fallback ke error_log jika gagal
            error_log("LOG: [$level] $message");
        }
    }

    function getTotalProduk($pdo) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM produk");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Error getTotalProduk: " . $e->getMessage());
            return 0;
        }
    }

    function getTotalKategori($pdo) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT COUNT(DISTINCT kategori) as total FROM produk");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Error getTotalKategori: " . $e->getMessage());
            return 0;
        }
    }

    function getTotalStok($pdo) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(stok), 0) as total FROM produk");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Error getTotalStok: " . $e->getMessage());
            return 0;
        }
    }

    function getAllProduk($pdo) {
        if (!$pdo) return [];
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM produk ORDER BY nama_produk");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getAllProduk: " . $e->getMessage());
            return [];
        }
    }

    // Fungsi untuk transaksi
    function getTotalTransaksi($pdo) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transaksi");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Error getTotalTransaksi: " . $e->getMessage());
            return 0;
        }
    }

    function getTransaksiHariIni($pdo) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM transaksi WHERE DATE(created_at) = CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Error getTransaksiHariIni: " . $e->getMessage());
            return 0;
        }
    }

    function getPendapatanHariIni($pdo) {
        if (!$pdo) return 0;
        
        try {
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(total), 0) as total FROM transaksi WHERE DATE(created_at) = CURDATE()");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Error getPendapatanHariIni: " . $e->getMessage());
            return 0;
        }
    }

    function getAllTransaksi($pdo) {
        if (!$pdo) return [];
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM transaksi ORDER BY created_at DESC");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getAllTransaksi: " . $e->getMessage());
            return [];
        }
    }
    
    // Tambahkan fungsi ini di functions.php

function getDetailTransaksi($pdo, $transaksi_id) {
    if (!$pdo) return null;
    
    try {
        // Ambil data transaksi
        $stmt = $pdo->prepare("SELECT * FROM transaksi WHERE id = ?");
        $stmt->execute([$transaksi_id]);
        $transaksi = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$transaksi) return null;
        
        // Ambil detail items
        $stmt = $pdo->prepare("
            SELECT td.*, p.nama_produk 
            FROM transaksi_detail td 
            JOIN produk p ON td.produk_id = p.id 
            WHERE td.transaksi_id = ?
        ");
        $stmt->execute([$transaksi_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        return [
            'transaksi' => $transaksi,
            'items' => $items
        ];
    } catch (PDOException $e) {
        error_log("Error getDetailTransaksi: " . $e->getMessage());
        return null;
    }
}

// Pastikan folder invoices ada
if (!is_dir(__DIR__ . '/invoices')) {
    mkdir(__DIR__ . '/invoices', 0755, true);
}
// Tambahkan kode ini di dalam file functions.php, sebelum penutup kurung kurawal terakhir

// Fungsi untuk export data
function exportData($pdo, $type = 'json') {
    if (!$pdo) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Database connection failed']);
        exit;
    }
    
    try {
        // Ambil data produk
        $stmt = $pdo->prepare("SELECT * FROM produk");
        $stmt->execute();
        $produk = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Ambil data transaksi
        $stmt = $pdo->prepare("SELECT * FROM transaksi");
        $stmt->execute();
        $transaksi = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Ambil data transaksi_detail
        $stmt = $pdo->prepare("SELECT * FROM transaksi_detail");
        $stmt->execute();
        $transaksi_detail = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $data = [
            'produk' => $produk,
            'transaksi' => $transaksi,
            'transaksi_detail' => $transaksi_detail,
            'export_date' => date('Y-m-d H:i:s')
        ];
        
        switch ($type) {
            case 'json':
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="kasir_backup_' . date('Y-m-d') . '.json"');
                echo json_encode($data, JSON_PRETTY_PRINT);
                break;
                
            case 'csv':
                header('Content-Type: text/csv');
                header('Content-Disposition: attachment; filename="kasir_backup_' . date('Y-m-d') . '.csv"');
                
                $output = fopen('php://output', 'w');
                
                // Export produk
                fputcsv($output, ['=== PRODUK ===']);
                if (!empty($produk)) {
                    fputcsv($output, array_keys($produk[0]));
                    foreach ($produk as $row) {
                        fputcsv($output, $row);
                    }
                }
                
                // Export transaksi
                fputcsv($output, ['=== TRANSAKSI ===']);
                if (!empty($transaksi)) {
                    fputcsv($output, array_keys($transaksi[0]));
                    foreach ($transaksi as $row) {
                        fputcsv($output, $row);
                    }
                }
                
                // Export transaksi_detail
                fputcsv($output, ['=== DETAIL TRANSAKSI ===']);
                if (!empty($transaksi_detail)) {
                    fputcsv($output, array_keys($transaksi_detail[0]));
                    foreach ($transaksi_detail as $row) {
                        fputcsv($output, $row);
                    }
                }
                
                fclose($output);
                break;
                
            case 'sql':
                header('Content-Type: text/sql');
                header('Content-Disposition: attachment; filename="kasir_backup_' . date('Y-m-d') . '.sql"');
                
                echo "-- Backup Database TOKOTA' Kasir System\n";
                echo "-- Generated on: " . date('Y-m-d H:i:s') . "\n\n";
                
                // Export produk
                echo "-- Data for table: produk\n";
                foreach ($produk as $row) {
                    $columns = implode(', ', array_keys($row));
                    $values = implode(', ', array_map(function($value) {
                        return is_null($value) ? 'NULL' : "'" . addslashes($value) . "'";
                    }, $row));
                    echo "INSERT INTO produk ($columns) VALUES ($values);\n";
                }
                echo "\n";
                
                // Export transaksi
                echo "-- Data for table: transaksi\n";
                foreach ($transaksi as $row) {
                    $columns = implode(', ', array_keys($row));
                    $values = implode(', ', array_map(function($value) {
                        return is_null($value) ? 'NULL' : "'" . addslashes($value) . "'";
                    }, $row));
                    echo "INSERT INTO transaksi ($columns) VALUES ($values);\n";
                }
                echo "\n";
                
                // Export transaksi_detail
                echo "-- Data for table: transaksi_detail\n";
                foreach ($transaksi_detail as $row) {
                    $columns = implode(', ', array_keys($row));
                    $values = implode(', ', array_map(function($value) {
                        return is_null($value) ? 'NULL' : "'" . addslashes($value) . "'";
                    }, $row));
                    echo "INSERT INTO transaksi_detail ($columns) VALUES ($values);\n";
                }
                break;
                
            default:
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Invalid export type']);
                break;
        }
        
        exit;
    } catch (PDOException $e) {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Export failed: ' . $e->getMessage()]);
        exit;
    }
}

// Fungsi untuk import data
function importData($pdo, $file) {
    if (!$pdo) {
        return ['success' => false, 'message' => 'Database connection failed'];
    }
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'File upload error: ' . $file['error']];
    }
    
    $filename = $file['tmp_name'];
    $filetype = pathinfo($file['name'], PATHINFO_EXTENSION);
    
    try {
        switch (strtolower($filetype)) {
            case 'json':
                return importFromJSON($pdo, $filename);
                
            case 'csv':
                return importFromCSV($pdo, $filename);
                
            case 'sql':
                return importFromSQL($pdo, $filename);
                
            default:
                return ['success' => false, 'message' => 'Unsupported file type'];
        }
    } catch (Exception $e) {
        return ['success' => false, 'message' => 'Import failed: ' . $e->getMessage()];
    }
}

// Fungsi helper untuk import dari JSON
function importFromJSON($pdo, $filename) {
    $json = file_get_contents($filename);
    $data = json_decode($json, true);
    
    if (!$data) {
        return ['success' => false, 'message' => 'Invalid JSON format'];
    }
    
    // Nonaktifkan foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    try {
        // Hapus data yang ada
        $pdo->exec("TRUNCATE TABLE transaksi_detail");
        $pdo->exec("TRUNCATE TABLE transaksi");
        $pdo->exec("TRUNCATE TABLE produk");
        
        // Import produk
        if (isset($data['produk']) && is_array($data['produk'])) {
            foreach ($data['produk'] as $produk) {
                $stmt = $pdo->prepare("INSERT INTO produk (id, kode_produk, nama_produk, harga, stok, created_at) 
                                      VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $produk['id'],
                    $produk['kode_produk'],
                    $produk['nama_produk'],
                    $produk['harga'],
                    $produk['stok'],
                    $produk['created_at']
                ]);
            }
        }
        
        // Import transaksi
        if (isset($data['transaksi']) && is_array($data['transaksi'])) {
            foreach ($data['transaksi'] as $transaksi) {
                $stmt = $pdo->prepare("INSERT INTO transaksi (id, invoice, total, pembayaran, created_at) 
                                      VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $transaksi['id'],
                    $transaksi['invoice'],
                    $transaksi['total'],
                    $transaksi['pembayaran'],
                    $transaksi['created_at']
                ]);
            }
        }
        
        // Import transaksi_detail
        if (isset($data['transaksi_detail']) && is_array($data['transaksi_detail'])) {
            foreach ($data['transaksi_detail'] as $detail) {
                $stmt = $pdo->prepare("INSERT INTO transaksi_detail (id, transaksi_id, produk_id, qty, harga) 
                                      VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([
                    $detail['id'],
                    $detail['transaksi_id'],
                    $detail['produk_id'],
                    $detail['qty'],
                    $detail['harga']
                ]);
            }
        }
        
        // Aktifkan kembali foreign key checks
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        
        return ['success' => true, 'message' => 'Data berhasil diimpor dari file JSON'];
    } catch (PDOException $e) {
        // Aktifkan kembali foreign key checks jika terjadi error
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        throw $e;
    }
}

// Fungsi helper untuk import dari CSV
function importFromCSV($pdo, $filename) {
    // Nonaktifkan foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    try {
        // Hapus data yang ada
        $pdo->exec("TRUNCATE TABLE transaksi_detail");
        $pdo->exec("TRUNCATE TABLE transaksi");
        $pdo->exec("TRUNCATE TABLE produk");
        
        $handle = fopen($filename, 'r');
        $currentTable = '';
        $headers = [];
        
        while (($row = fgetcsv($handle)) !== FALSE) {
            // Skip empty rows
            if (empty($row) || empty($row[0])) continue;
            
            // Check for table headers
            if (strpos($row[0], '===') === 0) {
                $currentTable = str_replace(['=== ', ' ==='], '', $row[0]);
                // Get the next row as headers
                $headers = fgetcsv($handle);
                continue;
            }
            
            // Process data based on current table
            switch ($currentTable) {
                case 'PRODUK':
                    if (count($headers) === count($row)) {
                        $data = array_combine($headers, $row);
                        $stmt = $pdo->prepare("INSERT INTO produk (" . implode(', ', $headers) . ") 
                                              VALUES (" . str_repeat('?,', count($headers)-1) . "?)");
                        $stmt->execute(array_values($data));
                    }
                    break;
                    
                case 'TRANSAKSI':
                    if (count($headers) === count($row)) {
                        $data = array_combine($headers, $row);
                        $stmt = $pdo->prepare("INSERT INTO transaksi (" . implode(', ', $headers) . ") 
                                              VALUES (" . str_repeat('?,', count($headers)-1) . "?)");
                        $stmt->execute(array_values($data));
                    }
                    break;
                    
                case 'DETAIL TRANSAKSI':
                    if (count($headers) === count($row)) {
                        $data = array_combine($headers, $row);
                        $stmt = $pdo->prepare("INSERT INTO transaksi_detail (" . implode(', ', $headers) . ") 
                                              VALUES (" . str_repeat('?,', count($headers)-1) . "?)");
                        $stmt->execute(array_values($data));
                    }
                    break;
            }
        }
        
        fclose($handle);
        
        // Aktifkan kembali foreign key checks
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        
        return ['success' => true, 'message' => 'Data berhasil diimpor dari file CSV'];
    } catch (PDOException $e) {
        // Aktifkan kembali foreign key checks jika terjadi error
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        throw $e;
    }
}

// Fungsi helper untuk import dari SQL
function importFromSQL($pdo, $filename) {
    // Nonaktifkan foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    try {
        // Hapus data yang ada
        $pdo->exec("TRUNCATE TABLE transaksi_detail");
        $pdo->exec("TRUNCATE TABLE transaksi");
        $pdo->exec("TRUNCATE TABLE produk");
        
        // Baca dan eksekusi file SQL
        $sql = file_get_contents($filename);
        
        // Hapus komentar SQL
        $sql = preg_replace('/--.*$/m', '', $sql);
        
        // Eksekusi pernyataan SQL
        $pdo->exec($sql);
        
        // Aktifkan kembali foreign key checks
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        
        return ['success' => true, 'message' => 'Data berhasil diimpor dari file SQL'];
    } catch (PDOException $e) {
        // Aktifkan kembali foreign key checks jika terjadi error
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        throw $e;
    }
}
    function getUkuranDatabase($pdo) {
        if (!$pdo) return '0.0';
        
        try {
            $stmt = $pdo->prepare("
                SELECT 
                    ROUND(SUM(data_length + index_length) / 1024, 1) as size_kb
                FROM information_schema.tables 
                WHERE table_schema = 'kasir_db'
            ");
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['size_kb'] ?? '0.0';
        } catch (PDOException $e) {
            error_log("Error getUkuranDatabase: " . $e->getMessage());
            return '0.0';
        }
    }

} // End of FUNCTIONS_LOADED check
?>