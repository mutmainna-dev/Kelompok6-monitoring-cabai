<?php
date_default_timezone_set('Asia/Makassar'); 
include 'koneksi.php';

// ==========================================
// PENGATURAN HEADER AGAR AUTO-DOWNLOAD EXCEL
// ==========================================
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=Laporan_Riwayat_AgriTech_Kelompok6_" . date('Y-m-d') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// Ambil SELURUH data riwayat tanpa limit untuk laporan lengkap
$query_excel = mysqli_query($conn, "SELECT * FROM tb_riwayat WHERE nama_node='TANAMAN 6' ORDER BY waktu DESC");
?>

<table border="1">
    <thead>
        <tr>
            <th colspan="6" style="font-size: 16px; font-weight: bold; text-align: center; height: 40px; background-color: #10b981; color: white;">
                LAPORAN DATA RIWAYAT MONITORING LAHAN - KELOMPOK 6
            </th>
        </tr>
        <tr style="background-color: #f3f4f6; font-weight: bold; text-align: center;">
            <th style="width: 50px;">No</th>
            <th style="width: 200px;">Waktu Perekaman</th>
            <th>Suhu Udara (&deg;C)</th>
            <th>Kelembapan Udara (%)</th>
            <th>Kelembapan Tanah (%)</th>
            <th>Intensitas Cahaya (%)</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        if (mysqli_num_rows($query_excel) > 0) {
            $no = 1;
            while ($row = mysqli_fetch_assoc($query_excel)) {
                echo "<tr>";
                echo "<td style='text-align:center;'>" . $no++ . "</td>";
                echo "<td>" . date('d M Y | H:i:s', strtotime($row['waktu'])) . "</td>";
                echo "<td>" . number_format($row['suhu'], 1) . "</td>";
                echo "<td>" . number_format($row['kelembapan'], 1) . "</td>";
                echo "<td>" . $row['soil_percent'] . "%</td>";
                echo "<td>" . $row['ldr_percent'] . "%</td>";
                echo "</tr>";
            }
        } else {
            echo "<tr><td colspan='6' style='text-align:center;'>Belum ada data log riwayat.</td></tr>";
        }
        ?>
    </tbody>
</table>