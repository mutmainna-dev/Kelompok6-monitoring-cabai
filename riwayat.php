<?php
date_default_timezone_set('Asia/Makassar'); 
include 'koneksi.php';

// ==========================================
// 1. LOGIKA PENCARIAN TANGGAL (FILTERING)
// ==========================================
$search_date = isset($_GET['tanggal']) ? $_GET['tanggal'] : '';

// Jika ada pencarian tanggal, sesuaikan kueri dan teks
if ($search_date != '') {
    $sql_filter = "AND DATE(waktu) = '$search_date'";
    $teks_hari = date('d M Y', strtotime($search_date));
    $teks_judul_tabel = "Log Riwayat (Tanggal: $teks_hari)";
} else {
    // Jika tidak mencari, tampilkan default hari ini untuk statistik
    $sql_filter = "AND DATE(waktu) = CURDATE()";
    $teks_hari = "Hari Ini";
    $teks_judul_tabel = "Log Riwayat (50 Data Terkini)";
}

// ==========================================
// 2. LOGIKA STATISTIK RINGKASAN (DINAMIS SESUAI TANGGAL)
// ==========================================
// A. Hitung Total Keseluruhan Log Riwayat (Tetap Global)
$q_total = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_riwayat WHERE nama_node='TANAMAN 6'");
$res_total = mysqli_fetch_assoc($q_total);
$total_logs = $res_total['total'];

// B. Hitung Rata-rata Suhu (Sesuai tanggal pencarian atau hari ini)
$q_avg_suhu = mysqli_query($conn, "SELECT AVG(suhu) as avg_s FROM tb_riwayat WHERE nama_node='TANAMAN 6' $sql_filter");
$res_avg_suhu = mysqli_fetch_assoc($q_avg_suhu);
$avg_suhu = ($res_avg_suhu['avg_s'] !== null) ? round($res_avg_suhu['avg_s'], 1) : 0;

// C. Cari Kelembapan Tanah Terendah (Sesuai tanggal pencarian atau hari ini)
$q_min_soil = mysqli_query($conn, "SELECT MIN(soil_percent) as min_sl FROM tb_riwayat WHERE nama_node='TANAMAN 6' $sql_filter");
$res_min_soil = mysqli_fetch_assoc($q_min_soil);
$min_soil = ($res_min_soil['min_sl'] !== null) ? $res_min_soil['min_sl'] : 0;

// ==========================================
// 3. AMBIL DATA LOG UNTUK TABEL
// ==========================================
if ($search_date != '') {
    // Jika mencari tanggal, tampilkan semua data di tanggal tersebut tanpa limit
    $query_tabel = mysqli_query($conn, "SELECT * FROM tb_riwayat WHERE nama_node='TANAMAN 6' AND DATE(waktu) = '$search_date' ORDER BY waktu DESC");
} else {
    // Jika tidak, tampilkan 50 terbaru saja
    $query_tabel = mysqli_query($conn, "SELECT * FROM tb_riwayat WHERE nama_node='TANAMAN 6' ORDER BY waktu DESC LIMIT 50");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <title>AgriTech | Riwayat Data Kelompok 6</title>
    <style>
        .stats-summary-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-box-mini { background: white; padding: 20px; border-radius: 15px; border: 1px solid rgba(229, 231, 235, 0.5); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); display: flex; align-items: center; gap: 15px; }
        .stat-box-icon { font-size: 30px; background: #f3f4f6; width: 55px; height: 55px; display: flex; align-items: center; justify-content: center; border-radius: 12px; }
        
        .table-container { background: white; border-radius: 20px; border: 1px solid rgba(229, 231, 235, 0.7); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.02); overflow: hidden; margin-bottom: 40px; }
        .table-header-area { padding: 20px 25px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; background: #f9fafb; flex-wrap: wrap; gap: 15px; }
        
        .search-form { display: flex; align-items: center; gap: 10px; margin-top: 8px; }
        .search-input { padding: 8px 12px; border-radius: 8px; border: 1px solid #d1d5db; outline: none; font-family: inherit; font-size: 13px; color: #374151; }
        .btn-cari { background: #3b82f6; color: white; border: none; border-radius: 8px; padding: 8px 15px; font-weight: bold; cursor: pointer; font-size: 13px; transition: 0.2s; }
        .btn-cari:hover { background: #2563eb; }
        .btn-reset { background: #ef4444; color: white; border: none; border-radius: 8px; padding: 8px 15px; font-weight: bold; cursor: pointer; font-size: 13px; text-decoration: none; display: inline-flex; align-items: center; transition: 0.2s; }
        .btn-reset:hover { background: #dc2626; }

        .custom-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 14px; color: #4b5563; }
        .custom-table th { background: #f3f4f6; padding: 16px 20px; font-weight: 700; color: #1f2937; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; border-bottom: 2px solid #e5e7eb; }
        .custom-table td { padding: 16px 20px; border-bottom: 1px solid #f3f4f6; font-weight: 500; }
        .custom-table tr:hover { background-color: #f9fafb; transition: background 0.2s ease; }
        
        .badge { padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; display: inline-block; text-align: center; }
        .badge-success { background-color: #d1fae5; color: #065f46; }
        .badge-warning { background-color: #fef3c7; color: #92400e; }
        .badge-danger { background-color: #fee2e2; color: #991b1b; }

        @media print {
            .sidebar, .filter-container, .btn-print, .sidebar-footer, .search-form { display: none !important; }
            .main-content { margin-left: 0 !important; padding: 0 !important; width: 100% !important; }
            .table-container { border: none !important; box-shadow: none !important; }
        }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-brand">🌱 AgriTech</div>
        <div class="nav-menu">
            <a href="index.php" class="nav-item">📊 Dashboard Utama</a>
            <a href="riwayat.php" class="nav-item active">📋 Riwayat Data</a>
            <a href="#" class="nav-item">⚙️ Pengaturan Node</a>
        </div>
        <div class="sidebar-footer">Dikembangkan oleh:<br><strong>Kelompok 6</strong><br>Muh Agil<br>Febrian<br>Inna<br>Rahmad</div>
    </div>

    <div class="main-content">
        <div class="header animate-fade-up">
            <div class="header-left">
                <h1>Arsip Riwayat Lahan</h1>
                <p>Kumpulan log aktivitas parameter lingkungan Tanaman 6 secara kronologis.</p>
            </div>
            <div class="header-right">
                <div class="widgets-container">
                    <div class="widget-box">🕒 <span id="clock-widget">00:00:00</span></div>
                </div>
            </div>
        </div>

        <div class="stats-summary-grid animate-fade-up delay-1">
            <div class="stat-box-mini">
                <div class="stat-box-icon" style="color: #3b82f6;">📦</div>
                <div>
                    <span style="font-size: 12px; color: #9ca3af; font-weight: 700; text-transform: uppercase;">Total Database Log</span>
                    <h3 style="margin: 3px 0 0 0; font-size: 22px; color: #1f2937;"><?php echo $total_logs; ?> <span style="font-size:14px; color:#9ca3af;">Baris</span></h3>
                </div>
            </div>
            <div class="stat-box-mini">
                <div class="stat-box-icon" style="color: #ef4444;">🌡️</div>
                <div>
                    <span style="font-size: 12px; color: #9ca3af; font-weight: 700; text-transform: uppercase;">Rata-Rata Suhu (<?php echo strtoupper($teks_hari); ?>)</span>
                    <h3 style="margin: 3px 0 0 0; font-size: 22px; color: #1f2937;"><?php echo $avg_suhu; ?> <span style="font-size:14px; color:#9ca3af;">°C</span></h3>
                </div>
            </div>
            <div class="stat-box-mini">
                <div class="stat-box-icon" style="color: #10b981;">💧</div>
                <div>
                    <span style="font-size: 12px; color: #9ca3af; font-weight: 700; text-transform: uppercase;">Tanah Terkering (<?php echo strtoupper($teks_hari); ?>)</span>
                    <h3 style="margin: 3px 0 0 0; font-size: 22px; color: #1f2937;"><?php echo $min_soil; ?> <span style="font-size:14px; color:#9ca3af;">%</span></h3>
                </div>
            </div>
        </div>

        <div class="table-container animate-fade-up delay-2">
            <div class="table-header-area">
                <div>
                    <div style="font-weight: 800; font-size: 16px; color: #1f2937;">📋 <?php echo $teks_judul_tabel; ?></div>
                    
                    <form method="GET" action="" class="search-form">
                        <input type="date" name="tanggal" value="<?php echo $search_date; ?>" class="search-input" required>
                        <button type="submit" class="btn-cari">🔍 Cari Tanggal</button>
                        
                        <?php if($search_date != ''): ?>
                            <a href="riwayat.php" class="btn-reset">✖ Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div style="display: flex; gap: 10px; align-items: flex-start;">
                    <a href="ekspor_excel.php<?php echo ($search_date != '') ? '?tanggal='.$search_date : ''; ?>" class="filter-btn btn-print" style="background: #1e7e34; color: white; border: none; font-weight: bold; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; padding: 8px 16px;">
                        📊 Ekspor ke Excel
                    </a>
                    <button onclick="window.print()" class="filter-btn btn-print" style="background: #10b981; color: white; border: none; font-weight: bold; cursor: pointer; padding: 8px 16px;">
                        🖨️ Cetak PDF / Jurnal
                    </button>
                </div>
            </div>
            
            <div style="overflow-x: auto;">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Waktu Perekaman</th>
                            <th>Suhu Udara</th>
                            <th>Kelembapan Udara</th>
                            <th>Kelembapan Tanah</th>
                            <th>Intensitas Cahaya</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($query_tabel) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($query_tabel)): ?>
                                <tr>
                                    <td style="color: #1f2937; font-weight: 600;">
                                        <?php echo date('d M Y | H:i:s', strtotime($row['waktu'])); ?>
                                    </td>
                                    
                                    <td><?php echo number_format($row['suhu'], 1); ?> °C</td>
                                    
                                    <td><?php echo number_format($row['kelembapan'], 1); ?> %</td>
                                    
                                    <td>
                                        <?php 
                                        $s = $row['soil_percent'];
                                        if ($s < 40) {
                                            echo "<span class='badge badge-danger'>$s % (Kering)</span>";
                                        } else if ($s <= 80) {
                                            echo "<span class='badge badge-success'>$s % (Optimal)</span>";
                                        } else {
                                            echo "<span class='badge badge-warning'>$s % (Basah)</span>";
                                        }
                                        ?>
                                    </td>
                                    
                                    <td>
                                        <?php 
                                        $l = $row['ldr_percent'];
                                        if ($l < 20) {
                                            echo "<span class='badge badge-danger'>$l % (Gelap)</span>";
                                        } else if ($l <= 70) {
                                            echo "<span class='badge badge-success'>$l % (Redup)</span>";
                                        } else {
                                            echo "<span class='badge badge-warning'>$l % (Terang)</span>";
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px; color: #9ca3af; font-weight: bold;">
                                    Belum ada log data riwayat untuk tanggal <?php echo ($search_date != '') ? $teks_hari : 'ini'; ?>.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            document.getElementById('clock-widget').innerHTML = now.toLocaleTimeString('id-ID', {timeZone:'Asia/Makassar'});
        }
        setInterval(updateClock, 1000); updateClock();
    </script>
</body>
</html>
<?php mysqli_close($conn); ?>