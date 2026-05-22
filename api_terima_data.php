<?php
// Set zona waktu sesuai lokasi kalian di Makassar
date_default_timezone_set('Asia/Makassar');
include 'koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Ambil data dengan perlindungan
    $node  = isset($_POST['node']) ? $_POST['node'] : 'TANAMAN 6';
    
    // Perbaiki nama jika spasinya berubah jadi plus (+) atau underscore (_) saat dikirim
    if ($node == 'TANAMAN+6' || $node == 'TANAMAN_6') {
        $node = 'TANAMAN 6';
    }

    $suhu  = isset($_POST['suhu']) ? $_POST['suhu'] : 0;
    $hum   = isset($_POST['hum']) ? $_POST['hum'] : 0;
    $soil  = isset($_POST['soil']) ? $_POST['soil'] : 0;
    $ldr   = isset($_POST['ldr']) ? $_POST['ldr'] : 0;
    
    $jenis = isset($_POST['jenis']) ? $_POST['jenis'] : 'realtime'; 

    // 2. Proteksi "NaN" dari Sensor DHT22
    // Jika sensor error dan ngirim teks "nan", kita paksa jadi angka 0 biar database gak crash
    if (strtolower($suhu) == 'nan') $suhu = 0;
    if (strtolower($hum) == 'nan') $hum = 0;

    // Pastikan semuanya jadi format angka yang benar
    $suhu = (float)$suhu;
    $hum = (float)$hum;
    $soil = (int)$soil;
    $ldr = (int)$ldr;

    // 3. Logika Simpan Database & Auto-Hapus
    if ($jenis == 'realtime') {
        $cek = mysqli_query($conn, "SELECT id FROM tb_monitoring WHERE nama_node='$node'");
        if (mysqli_num_rows($cek) > 0) {
            $query = "UPDATE tb_monitoring SET suhu='$suhu', kelembapan='$hum', soil_percent='$soil', ldr_percent='$ldr', waktu=NOW() WHERE nama_node='$node'";
        } else {
            $query = "INSERT INTO tb_monitoring (nama_node, suhu, kelembapan, soil_percent, ldr_percent, waktu) VALUES ('$node', '$suhu', '$hum', '$soil', '$ldr', NOW())";
        }
        
        // Eksekusi untuk realtime
        if (mysqli_query($conn, $query)) {
            echo "Data [realtime] Sukses Masuk DB!";
        } else {
            echo "Error DB Realtime: " . mysqli_error($conn);
        }
    } 
    else if ($jenis == 'riwayat') {
        $query = "INSERT INTO tb_riwayat (nama_node, suhu, kelembapan, soil_percent, ldr_percent, waktu) VALUES ('$node', '$suhu', '$hum', '$soil', '$ldr', NOW())";
        
        // Eksekusi insert riwayat dulu
        if (mysqli_query($conn, $query)) {
            // 4. FITUR AUTO-HAPUS (Hapus data yang umurnya > 30 hari)
            $cleanup = "DELETE FROM tb_riwayat WHERE waktu < DATE_SUB(NOW(), INTERVAL 30 DAY)";
            mysqli_query($conn, $cleanup);
            
            echo "Data [riwayat] Masuk & DB Lama Dibersihkan!";
        } else {
            echo "Error DB Riwayat: " . mysqli_error($conn);
        }
    }

} else {
    echo "Hanya menerima metode POST dari ESP32.";
}
?>