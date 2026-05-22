<?php
date_default_timezone_set('Asia/Makassar'); 
include 'koneksi.php';

// ==========================================
// 1. AMBIL DATA KARTU ATAS (REALTIME TERAKHIR)
// ==========================================
$suhu = 0; $hum = 0; $soil = 0; $ldr = 0;
$query_latest = mysqli_query($conn, "SELECT * FROM tb_monitoring WHERE nama_node='TANAMAN 6' LIMIT 1");
if (mysqli_num_rows($query_latest) > 0) {
    $latest = mysqli_fetch_assoc($query_latest);
    $suhu = $latest['suhu'];
    $hum = $latest['kelembapan'];
    $soil = $latest['soil_percent'];
    $ldr = $latest['ldr_percent'];
}

// LOGIKA STATUS KARTU SENSOR
if ($soil < 40) { $soil_text = "Kering (Butuh Air)"; $soil_color = "text-danger"; } 
else if ($soil <= 80) { $soil_text = "Optimal"; $soil_color = "text-success"; } 
else { $soil_text = "Terlalu Basah"; $soil_color = "text-warning"; }

if ($suhu > 35) { $suhu_text = "Panas"; $suhu_color = "text-danger"; } 
else if ($suhu < 20) { $suhu_text = "Dingin"; $suhu_color = "text-warning"; } 
else { $suhu_text = "Normal"; $suhu_color = "text-success"; }

// ==========================================
// LOGIKA MASKOT TANAMAN DINAMIS (FORMAT PNG)
// ==========================================
$maskot_img = "Normal.png"; 
$maskot_class = "state-happy";
$maskot_text = "Wah, cuaca dan tanahnya pas banget! Aku merasa segar!";

// Jalankan percabangan kondisi ekstrem
if ($soil < 40) {
    $maskot_img = "Kekeringan.png"; 
    $maskot_class = "state-wilted"; 
    $maskot_text = "Waduh, lemes kerontang nih! Tolong siram aku, cepat!";
} else if ($soil > 80) {
    $maskot_img = "Kebasahan.png"; 
    $maskot_class = "state-drowning"; 
    $maskot_text = "Glub glub... Tolong, airnya kebanyakan! Aku bisa busuk!";
} else if ($ldr > 70 && $suhu > 30) {
    $maskot_img = "Kepanasan.png"; 
    $maskot_class = "state-dazzled"; 
    $maskot_text = "Panas dan silau banget cuy! Gosong deh aku lama-lama!";
}

// ==========================================
// 2. MODUL FUZZY LOGIC / SISTEM PAKAR AI
// ==========================================
$ai_status = ""; $ai_message = ""; $ai_color = "";
if ($soil < 40 && $suhu > 32) {
    $ai_status = "Kritis (Kekeringan Ekstrem)";
    $ai_message = "Sistem mendeteksi tanah sangat kering diiringi suhu udara panas. Tanaman berisiko dehidrasi permanen. Segera lakukan penyiraman maksimal!";
    $ai_color = "var(--red-accent)";
} else if ($soil < 40 && $suhu <= 32) {
    $ai_status = "Kurang Air (Dehidrasi Ringan)";
    $ai_message = "Kelembapan tanah berada di bawah batas optimal, namun suhu lingkungan masih aman. Lakukan penyiraman standar.";
    $ai_color = "var(--orange-accent)";
} else if ($soil >= 40 && $soil <= 80 && $suhu > 32) {
    $ai_status = "Waspada (Evaporasi Tinggi)";
    $ai_message = "Kadar air tanah optimal, namun suhu udara yang panas akan mempercepat proses penguapan. Pantau ketat beberapa jam ke depan.";
    $ai_color = "var(--orange-accent)";
} else if ($soil >= 40 && $soil <= 80 && $suhu <= 32) {
    $ai_status = "Ideal (Kondisi Sempurna)";
    $ai_message = "Kondisi lingkungan sangat mendukung pertumbuhan tanaman. Suhu dan kelembapan berada pada rasio seimbang. Pertahankan!";
    $ai_color = "var(--green-accent)";
} else {
    $ai_status = "Rawan Tergenang (Overwatering)";
    $ai_message = "Sistem mendeteksi kadar air berlebih pada tanah. Segera hentikan penyiraman untuk mencegah akar membusuk.";
    $ai_color = "var(--blue-accent)";
}

// ==========================================
// 3. LOGIKA GRAFIK DINAMIS (FIXED PERIODE)
// ==========================================
$filter = isset($_GET['filter']) ? $_GET['filter'] : '24jam';
$label_waktu = []; $g_suhu = []; $g_hum = []; $g_soil = []; $g_ldr = [];
$subtitle_grafik = "";

if ($filter == '7hari') {
    $subtitle_grafik = "Visualisasi tren rata-rata periode Minggu Ini (Senin - Minggu).";
    $hari_ini_angka = date('N'); 
    $tgl_senin = date('Y-m-d', strtotime('-' . ($hari_ini_angka - 1) . ' days'));
    $nama_hari_id = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    for ($i = 0; $i < 7; $i++) {
        $tgl_target = date('Y-m-d', strtotime($tgl_senin . " +$i days"));
        $label_waktu[] = $nama_hari_id[$i] . " (" . date('d/m', strtotime($tgl_target)) . ")";
        if ($tgl_target <= date('Y-m-d')) {
            $query_blok = mysqli_query($conn, "SELECT AVG(suhu) as s, AVG(kelembapan) as h, AVG(soil_percent) as sl, AVG(ldr_percent) as l FROM tb_riwayat WHERE nama_node='TANAMAN 6' AND DATE(waktu) = '$tgl_target'");
            $res = mysqli_fetch_assoc($query_blok);
            $g_suhu[] = ($res['s'] !== null) ? round($res['s'], 1) : null;
            $g_hum[]  = ($res['h'] !== null) ? round($res['h'], 1) : null;
            $g_soil[] = ($res['sl'] !== null) ? round($res['sl'], 1) : null;
            $g_ldr[]  = ($res['l'] !== null) ? round($res['l'], 1) : null;
        } else { $g_suhu[] = null; $g_hum[] = null; $g_soil[] = null; $g_ldr[] = null; }
    }
} else if ($filter == '30hari') {
    $subtitle_grafik = "Visualisasi tren rata-rata periode Bulan Ini.";
    $jumlah_hari = (int)date('t'); 
    $bulan_tahun = date('Y-m-');
    for ($i = 1; $i <= $jumlah_hari; $i++) {
        $tgl_target = $bulan_tahun . str_pad($i, 2, '0', STR_PAD_LEFT);
        $label_waktu[] = (string)$i;
        if ($tgl_target <= date('Y-m-d')) {
            $query_blok = mysqli_query($conn, "SELECT AVG(suhu) as s, AVG(kelembapan) as h, AVG(soil_percent) as sl, AVG(ldr_percent) as l FROM tb_riwayat WHERE nama_node='TANAMAN 6' AND DATE(waktu) = '$tgl_target'");
            $res = mysqli_fetch_assoc($query_blok);
            $g_suhu[] = ($res['s'] !== null) ? round($res['s'], 1) : null;
            $g_hum[]  = ($res['h'] !== null) ? round($res['h'], 1) : null;
            $g_soil[] = ($res['sl'] !== null) ? round($res['sl'], 1) : null;
            $g_ldr[]  = ($res['l'] !== null) ? round($res['l'], 1) : null;
        } else { $g_suhu[] = null; $g_hum[] = null; $g_soil[] = null; $g_ldr[] = null; }
    }
} else {
    $subtitle_grafik = "Visualisasi ongoing data harian Kelompok 6 setiap 2 jam (Skala Persentase).";
    $current_hour = (int)date('H');
    $label_jam = ['00:00', '02:00', '04:00', '06:00', '08:00', '10:00', '12:00', '14:00', '16:00', '18:00', '20:00', '22:00'];
    foreach ($label_jam as $idx => $jam_teks) {
        $label_waktu[] = $jam_teks;
        $jam_awal = $idx * 2; $jam_akhir = $jam_awal + 1;
        if ($jam_awal <= $current_hour) {
            $query_blok = mysqli_query($conn, "SELECT AVG(suhu) as s, AVG(kelembapan) as h, AVG(soil_percent) as sl, AVG(ldr_percent) as l FROM tb_riwayat WHERE nama_node='TANAMAN 6' AND DATE(waktu) = CURDATE() AND HOUR(waktu) BETWEEN $jam_awal AND $jam_akhir");
            $res = mysqli_fetch_assoc($query_blok);
            $g_suhu[] = ($res['s'] !== null) ? round($res['s'], 1) : null;
            $g_hum[]  = ($res['h'] !== null) ? round($res['h'], 1) : null;
            $g_soil[] = ($res['sl'] !== null) ? round($res['sl'], 1) : null;
            $g_ldr[]  = ($res['l'] !== null) ? round($res['l'], 1) : null;
        } else { $g_suhu[] = null; $g_hum[] = null; $g_soil[] = null; $g_ldr[] = null; }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <title>AgriTech | Dashboard Kelompok 6</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

    <div id="loader-wrapper">
        <div class="loader-content">
            <div class="loader-sprout">🌱</div>
            <div class="loader-bar"></div>
            <p style="font-weight: 700; letter-spacing: 1px;">Membangunkan Sistem...</p>
        </div>
    </div>

    <div class="mobile-nav">
        <div class="mobile-logo">🌱 AgriTech</div>
        <button class="menu-toggle" id="btn-toggle-menu">☰</button>
    </div>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-brand">🌱 AgriTech</div>
        <div class="nav-menu">
            <a href="index.php" class="nav-item active">📊 Dashboard Utama</a>
            <a href="riwayat.php" class="nav-item">📋 Riwayat Data</a>
            <a href="#" class="nav-item">⚙️ Pengaturan Node</a>
        </div>
        <div class="sidebar-footer">Dikembangkan oleh:<br><strong>Kelompok 6</strong><br><span id="easter-trigger">Muh Agil</span><br>Febrian<br>Inna<br>Rahmad</div>
    </div>

    <div class="main-content" id="main-content">
        <div class="header">
            <div class="header-left"><h1>Monitoring Lahan 6</h1><p>Pantau kondisi tanah dan udara secara realtime.</p></div>
            <div class="header-right">
                <div class="widgets-container">
                    <div class="widget-box"><span id="weather-icon">🌤️</span> <span id="weather-temp">Memuat...</span></div>
                    <div class="widget-box">🕒 <span id="clock-widget">00:00:00</span></div>
                </div>
                <div class="status"><div class="pulse-dot"></div> Sinkronisasi Aktif</div>
            </div>
        </div>

        <div class="interactive-panel">
            <div class="maskot-card" id="live-maskot-container">
                <div class="maskot-img-wrapper <?php echo $maskot_class; ?>" id="maskot-wrapper" style="width: 140px; height: 140px; display: flex; justify-content: center; align-items: flex-end;">
                    <img src="<?php echo $maskot_img; ?>?v=<?php echo time(); ?>" id="maskot-img-element" alt="Mascot" class="maskot-img" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                </div>
                
                <div class="maskot-bubble">
                    <div class="bubble-arrow"></div>
                    <p id="maskot-bubble-text">"<?php echo $maskot_text; ?>"</p>
                </div>
            </div>

            <div class="ai-banner" style="border-left: 8px solid <?php echo $ai_color; ?>;">
                <div class="ai-bot-icon">🤖</div>
                <div>
                    <div class="ai-tag">Integritas Logika Fuzzy</div>
                    <div class="ai-title" id="ai-title">Diagnosis Lahan: <span style="color: <?php echo $ai_color; ?>;"><?php echo $ai_status; ?></span></div>
                    <div class="ai-desc" id="ai-desc"><?php echo $ai_message; ?></div>
                </div>
            </div>
        </div>

        <div class="cards-grid">
            <div class="sensor-card card-soil">
                <div class="card-icon">💧</div><div class="card-title">Kelembapan Tanah</div>
                <div class="card-value" id="val-soil"><?php echo $soil; ?> <span class="card-unit">%</span></div>
                <div class="indicator-wrapper">
                    <div class="v-container"><div class="v-fill liquid-fx" id="fill-soil" data-height="<?php echo $soil; ?>%" style="background: var(--green-accent);"></div></div>
                    <span style="font-size: 30px; margin-left: 12px;">🪴</span>
                </div>
                <div class="card-raw" id="stat-soil">Status: <span class="<?php echo $soil_color; ?>"><?php echo $soil_text; ?></span></div>
            </div>

            <div class="sensor-card card-ldr">
                <div class="card-icon">☀️</div><div class="card-title">Intensitas Cahaya</div>
                <div class="card-value" id="val-ldr"><?php echo $ldr; ?> <span class="card-unit">%</span></div>
                <div class="indicator-wrapper">
                    <div class="sun-container"><div class="sun-core" id="sun-core" style="transform: translate(-50%, -50%) scale(<?php echo 0.4 + ($ldr/180); ?>);"></div></div>
                </div>
                <div class="card-raw">Sensor: Modul LDR</div>
            </div>

            <div class="sensor-card card-suhu">
                <div class="card-icon">🌡️</div><div class="card-title">Suhu Udara</div>
                <div class="card-value" id="val-suhu"><?php echo $suhu; ?> <span class="card-unit">°C</span></div>
                <div class="indicator-wrapper">
                    <div class="thermo-body"><div class="thermo-fill" id="fill-suhu" data-height="<?php echo min(100, $suhu * 2); ?>%"></div><div class="thermo-bulb"></div></div>
                    <span style="font-size: 26px; margin-left: 15px;">🌡️</span>
                </div>
                <div class="card-raw" id="stat-suhu">Kondisi: <span class="<?php echo $suhu_color; ?>"><?php echo $suhu_text; ?></span></div>
            </div>

            <div class="sensor-card card-hum">
                <div class="card-icon">☁️</div><div class="card-title">Kelembapan Udara</div>
                <div class="card-value" id="val-hum"><?php echo $hum; ?> <span class="card-unit">%</span></div>
                <div class="indicator-wrapper">
                    <span style="font-size: 26px; margin-right: 12px;">💧</span>
                    <div class="v-container" style="border-radius: 50% 50% 15% 15% / 85% 85% 15% 15%;"><div class="v-fill liquid-fx" id="fill-hum" data-height="<?php echo $hum; ?>%" style="background: var(--blue-accent);"></div></div>
                </div>
                <div class="card-raw">Sensor: Module DHT22</div>
            </div>
        </div>

        <div class="filter-container">
            <span class="filter-label">Rentang Grafik:</span>
            <div class="filter-buttons">
                <a href="?filter=24jam" class="filter-btn <?php echo ($filter == '24jam') ? 'active' : ''; ?>">Hari Ini</a>
                <a href="?filter=7hari" class="filter-btn <?php echo ($filter == '7hari') ? 'active' : ''; ?>">Minggu Ini</a>
                <a href="?filter=30hari" class="filter-btn <?php echo ($filter == '30hari') ? 'active' : ''; ?>">Bulan Ini</a>
            </div>
            <a href="riwayat.php" class="filter-btn text-link-btn">📋 Tabel Riwayat</a>
        </div>

        <div class="chart-container">
            <div class="chart-title">Analisis Komparasi 4 Nilai Lahan</div>
            <div class="chart-subtitle"><?php echo $subtitle_grafik; ?></div>
            <div class="chart-canvas-wrapper"><canvas id="trenChart"></canvas></div>
        </div>
    </div>

    <div id="easter-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 999999; justify-content: center; align-items: center; flex-direction: column; backdrop-filter: blur(5px);">
        <div style="background: #112518; padding: 20px; border-radius: 12px; text-align: center; border: 2px solid #10b981; box-shadow: 0 0 25px rgba(16, 185, 129, 0.5);">
            <h3 style="color: #10b981; margin-top: 0; font-family: monospace; letter-spacing: 2px;">🐍 AgriTech Secret Area 🐍</h3>
            <canvas id="gameCanvas" width="400" height="400" style="background: #0a140d; border-radius: 8px; border: 1px solid #1f3e2b; box-shadow: inset 0 0 10px #000;"></canvas>
            <br>
            <p style="color: #6b7280; font-size: 12px; margin: 10px 0;">Gunakan tombol Arah (Arrow Keys) di keyboard untuk bermain.</p>
            <button id="close-easter" style="margin-top: 5px; padding: 8px 20px; background: #ef4444; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; transition: 0.2s;">Tutup</button>
        </div>
    </div>

    <script>
        const chartDataObj = {
            labels: <?php echo json_encode($label_waktu); ?>,
            soil: <?php echo json_encode($g_soil); ?>,
            ldr: <?php echo json_encode($g_ldr); ?>,
            suhu: <?php echo json_encode($g_suhu); ?>,
            hum: <?php echo json_encode($g_hum); ?>,
            tension: <?php echo ($filter == '24jam' || $filter == '7hari') ? '0.4' : '0.2'; ?>
        };
    </script>
    
    <script src="script.js?v=<?php echo time(); ?>"></script>
</body>
</html>