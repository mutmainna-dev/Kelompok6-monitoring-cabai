<?php
date_default_timezone_set('Asia/Makassar');
include 'koneksi.php';

echo "<h2 style='font-family:sans-serif; color:#10b981;'>🌱 Sedang Men-generate Data Simulasi AgriTech...</h2>";

// 1. Kosongkan tabel riwayat agar tidak dobel kalau file ini di-refresh berkali-kali
mysqli_query($conn, "TRUNCATE TABLE tb_riwayat");
echo "<p>✅ Tabel tb_riwayat berhasil dibersihkan.</p>";

$jumlah_data = 0;
$latest_suhu = 0; $latest_hum = 0; $latest_soil = 0; $latest_ldr = 0; $latest_waktu = "";

// 2. Looping mundur dari 30 hari yang lalu sampai hari ini (0)
for ($hari = 30; $hari >= 0; $hari--) {
    
    // Ambil tanggal patokan (misal: 2026-04-15)
    $tgl_target = date('Y-m-d', strtotime("-$hari days"));
    
    // Looping jam genap setiap hari (00:00, 02:00, 04:00 ... 22:00)
    for ($jam = 0; $jam <= 22; $jam += 2) {
        
        $jam_format = str_pad($jam, 2, "0", STR_PAD_LEFT) . ":00:00";
        $waktu = $tgl_target . " " . $jam_format;
        
        // Cek: Jangan buat data untuk masa depan (jam yang belum dilewati hari ini)
        if (strtotime($waktu) > time()) {
            continue; 
        }

        // 3. LOGIKA SIMULASI REALISTIS (Siang vs Malam)
        if ($jam >= 6 && $jam <= 17) {
            // SIANG HARI: Panas, terang, kelembapan udara turun
            $suhu = rand(280, 350) / 10; // 28.0 - 35.0 °C
            $hum  = rand(400, 650) / 10; // 40.0 - 65.0 %
            $ldr  = rand(60, 100);       // 60 - 100 % (Terang)
        } else {
            // MALAM HARI: Dingin, gelap, kelembapan udara naik
            $suhu = rand(230, 270) / 10; // 23.0 - 27.0 °C
            $hum  = rand(750, 950) / 10; // 75.0 - 95.0 %
            $ldr  = rand(0, 5);          // 0 - 5 % (Gelap)
        }
        
        // Tanah disimulasikan naik turun normal (seolah disiram berkala)
        $soil = rand(45, 85); // 45 - 85 %

        // 4. Masukkan ke tabel riwayat
        $query = "INSERT INTO tb_riwayat (waktu, nama_node, suhu, kelembapan, soil_percent, ldr_percent) 
                  VALUES ('$waktu', 'TANAMAN 6', '$suhu', '$hum', '$soil', '$ldr')";
        mysqli_query($conn, $query);
        $jumlah_data++;

        // Simpan data paling akhir untuk update tb_monitoring
        $latest_suhu = $suhu;
        $latest_hum = $hum;
        $latest_soil = $soil;
        $latest_ldr = $ldr;
        $latest_waktu = $waktu;
    }
}

// 5. Update tb_monitoring dengan data paling mutakhir dari simulasi
if ($jumlah_data > 0) {
    mysqli_query($conn, "UPDATE tb_monitoring SET 
        waktu = '$latest_waktu', 
        suhu = '$latest_suhu', 
        kelembapan = '$latest_hum', 
        soil_percent = '$latest_soil', 
        ldr_percent = '$latest_ldr' 
        WHERE id = 1");
}

echo "<h3 style='font-family:sans-serif;'>🎉 Selesai! Berhasil menyuntikkan <b>$jumlah_data</b> baris data riwayat.</h3>";
echo "<a href='index.php' style='padding:10px 20px; background:#1f2937; color:white; text-decoration:none; border-radius:8px; font-family:sans-serif;'>Lihat Dashboard</a>";

mysqli_close($conn);
?>