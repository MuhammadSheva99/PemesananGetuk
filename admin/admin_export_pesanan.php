<?php
// HANDLER UNTUK EXPORT EXCEL
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    // Validasi parameter
    $export_status = isset($_GET['status']) ? trim($_GET['status']) : '';
    $date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
    $date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
    
    try {
        // Query untuk export dengan filter yang lebih fleksibel
        $export_query = "SELECT pesanan.*, 
                               users.nama_lengkap as nama_customer,
                               users.no_hp,
                               users.email as customer_email,
                               admin.email as handler_name,
                               admin.nama as handler_fullname
                        FROM pesanan 
                        LEFT JOIN users ON pesanan.user_id = users.id
                        LEFT JOIN admin ON pesanan.handled_by = admin.id";
        
        $conditions = [];
        $params = [];
        $types = '';
        
        // Filter berdasarkan status
        if (!empty($export_status)) {
            $conditions[] = "pesanan.status = ?";
            $params[] = $export_status;
            $types .= 's';
        }
        
        // Filter berdasarkan tanggal
        if (!empty($date_from)) {
            $conditions[] = "DATE(pesanan.created_at) >= ?";
            $params[] = $date_from;
            $types .= 's';
        }
        
        if (!empty($date_to)) {
            $conditions[] = "DATE(pesanan.created_at) <= ?";
            $params[] = $date_to;
            $types .= 's';
        }
        
        // Gabungkan kondisi
        if (!empty($conditions)) {
            $export_query .= " WHERE " . implode(" AND ", $conditions);
        }
        
        $export_query .= " ORDER BY pesanan.created_at DESC";
        
        // Prepare dan execute query
        $export_stmt = mysqli_prepare($conn, $export_query);
        
        if (!empty($params)) {
            mysqli_stmt_bind_param($export_stmt, $types, ...$params);
        }
        
        if (!mysqli_stmt_execute($export_stmt)) {
            throw new Exception("Error executing query: " . mysqli_stmt_error($export_stmt));
        }
        
        $export_result = mysqli_stmt_get_result($export_stmt);
        
        if (!$export_result) {
            throw new Exception("Error getting result: " . mysqli_error($conn));
        }
        
        // Set header untuk Excel CSV download
        $filename = 'pesanan_getuk_' . date('Y-m-d_H-i-s');
        if (!empty($export_status)) {
            $filename .= '_' . $export_status;
        }
        $filename .= '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
        
        // Output CSV dengan BOM untuk Excel Indonesia
        echo "\xEF\xBB\xBF";
        
        // Header CSV
        $headers = [
            'No Pesanan',
            'Tanggal Order',
            'Customer',
            'Email Customer',
            'Telepon',
            'Detail Items',
            'Total Quantity',
            'Subtotal',
            'Ongkir',
            'Total Bayar',
            'Metode Pengantaran',
            'Alamat Pengantaran',
            'Kota Tujuan',
            'Tanggal Kirim',
            'Admin Handler',
            'Status',
            'Catatan'
        ];
        
        // Output header
        fputcsv(STDOUT, $headers, ',', '"');
        
        $row_count = 0;
        
        // Process setiap pesanan
        while ($pesanan = mysqli_fetch_assoc($export_result)) {
            $row_count++;
            
            // Get items detail untuk pesanan ini
            $items_query = "SELECT pd.*, p.nama_produk, p.harga
                            FROM pesanan_detail pd 
                            LEFT JOIN produk p ON pd.produk_id = p.id 
                            WHERE pd.pesanan_id = ?
                            ORDER BY p.nama_produk";
            
            $items_stmt = mysqli_prepare($conn, $items_query);
            mysqli_stmt_bind_param($items_stmt, 'i', $pesanan['id']);
            mysqli_stmt_execute($items_stmt);
            $items_result = mysqli_stmt_get_result($items_stmt);
            
            $items_detail = [];
            $total_qty = 0;
            $subtotal = 0;
            
            while ($item = mysqli_fetch_assoc($items_result)) {
                $item_name = $item['nama_produk'] ?: 'Produk ID: ' . $item['produk_id'];
                $items_detail[] = $item_name . ' (' . $item['jumlah'] . ' x Rp' . number_format($item['harga'], 0, ',', '.') . ')';
                $total_qty += intval($item['jumlah']);
                $subtotal += ($item['jumlah'] * $item['harga']);
            }
            
            $items_string = implode('; ', $items_detail);
            
            // Format data untuk CSV
            $row = [
                $pesanan['no_pesanan'] ?: 'P-' . str_pad($pesanan['id'], 6, '0', STR_PAD_LEFT),
                $pesanan['created_at'] ? date('d/m/Y H:i', strtotime($pesanan['created_at'])) : '',
                $pesanan['nama_customer'] ?: 'User ID: ' . $pesanan['user_id'],
                $pesanan['customer_email'] ?: '',
                $pesanan['no_hp'] ?: '',
                $items_string,
                $total_qty . ' pcs',
                'Rp ' . number_format($subtotal, 0, ',', '.'),
                $pesanan['ongkir'] > 0 ? 'Rp ' . number_format($pesanan['ongkir'], 0, ',', '.') : 'Gratis',
                'Rp ' . number_format($pesanan['total_harga'], 0, ',', '.'),
                ucfirst($pesanan['metode_pengantaran'] ?: 'pickup'),
                $pesanan['alamat_pengantaran'] ?: '',
                $pesanan['kota_tujuan'] ?: '',
                $pesanan['tanggal_pengiriman'] ? date('d/m/Y', strtotime($pesanan['tanggal_pengiriman'])) : 'Belum diset',
                $pesanan['handler_fullname'] ?: $pesanan['handler_name'] ?: 'Belum diambil',
                ucfirst($pesanan['status'] ?: 'pending'),
                $pesanan['catatan'] ?: ''
            ];
            
            // Output row ke CSV
            fputcsv(STDOUT, $row, ',', '"');
            
            // Cleanup statement
            mysqli_stmt_close($items_stmt);
        }
        
        // Cleanup
        mysqli_stmt_close($export_stmt);
        
        // Log aktivitas export
        if (isset($_SESSION['admin_id'])) {
            $log_query = "INSERT INTO admin_logs (admin_id, activity, details, created_at) 
                         VALUES (?, 'export_excel', ?, NOW())";
            $log_stmt = mysqli_prepare($conn, $log_query);
            $log_details = "Exported $row_count orders" . 
                          (!empty($export_status) ? " with status: $export_status" : "") .
                          (!empty($date_from) ? " from: $date_from" : "") .
                          (!empty($date_to) ? " to: $date_to" : "");
            mysqli_stmt_bind_param($log_stmt, 'is', $_SESSION['admin_id'], $log_details);
            mysqli_stmt_execute($log_stmt);
            mysqli_stmt_close($log_stmt);
        }
        
    } catch (Exception $e) {
        // Log error
        error_log("Export Excel Error: " . $e->getMessage());
        
        // Redirect dengan error message
        header("Location: admin_dashboard.php?page=orders&export_error=" . urlencode("Terjadi kesalahan saat export data"));
        exit();
    }
    
    exit(); // Stop execution setelah export berhasil
}

// FUNGSI HELPER UNTUK FORM FILTER EXPORT
function renderExportForm() {
    ?>
    <div class="export-form mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Export Data Pesanan</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <input type="hidden" name="page" value="orders">
                    <input type="hidden" name="export" value="excel">
                    
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="pending">Pending</option>
                            <option value="dikonfirmasi">Dikonfirmasi</option>
                            <option value="diproses">Diproses</option>
                            <option value="dikirim">Dikirim</option>
                            <option value="selesai">Selesai</option>
                            <option value="dibatalkan">Dibatalkan</option>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Mulai</label>
                        <input type="date" name="date_from" class="form-control" 
                               value="<?= isset($_GET['date_from']) ? $_GET['date_from'] : '' ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Tanggal Akhir</label>
                        <input type="date" name="date_to" class="form-control"
                               value="<?= isset($_GET['date_to']) ? $_GET['date_to'] : '' ?>">
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-file-excel"></i> Export Excel
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php
}

// TOMBOL EXPORT CEPAT (untuk ditaruh di halaman list pesanan)
function renderQuickExportButtons() {
    ?>
    <div class="quick-export-buttons mb-3">
        <div class="btn-group" role="group">
            <a href="?page=orders&export=excel" class="btn btn-outline-success btn-sm">
                <i class="fas fa-file-excel"></i> Export Semua
            </a>
            <a href="?page=orders&export=excel&status=pending" class="btn btn-outline-warning btn-sm">
                <i class="fas fa-file-excel"></i> Export Pending
            </a>
            <a href="?page=orders&export=excel&status=selesai" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-file-excel"></i> Export Selesai
            </a>
            <a href="?page=orders&export=excel&date_from=<?= date('Y-m-01') ?>&date_to=<?= date('Y-m-t') ?>" 
               class="btn btn-outline-info btn-sm">
                <i class="fas fa-file-excel"></i> Export Bulan Ini
            </a>
        </div>
    </div>
    <?php
}
?>

<!-- CSS untuk styling form export -->
<style>
.export-form .card {
    border: 1px solid #e3e6f0;
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
}

.quick-export-buttons {
    text-align: right;
}

.quick-export-buttons .btn {
    margin-left: 5px;
}

@media (max-width: 768px) {
    .quick-export-buttons {
        text-align: center;
    }
    
    .quick-export-buttons .btn {
        margin: 2px;
        display: block;
        width: 100%;
    }
    
    .quick-export-buttons .btn-group {
        display: block;
    }
}
</style>

<!-- JavaScript untuk konfirmasi export -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Konfirmasi sebelum export data besar
    const exportButtons = document.querySelectorAll('a[href*="export=excel"]');
    
    exportButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!this.href.includes('status=') && !this.href.includes('date_from=')) {
                if (!confirm('Anda akan mengexport semua data pesanan. Proses ini mungkin memakan waktu beberapa menit. Lanjutkan?')) {
                    e.preventDefault();
                }
            }
        });
    });
    
    // Auto-submit form ketika tanggal berubah (opsional)
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        input.addEventListener('change', function() {
            // Auto submit bisa diaktifkan jika diinginkan
            // this.form.submit();
        });
    });
});
</script>