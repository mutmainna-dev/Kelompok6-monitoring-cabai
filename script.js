document.addEventListener("DOMContentLoaded", function() {
    
    // 1. Logika Toggle Menu Mobile Android
    const btnToggle = document.getElementById('btn-toggle-menu');
    if(btnToggle) {
        btnToggle.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('active');
        });
    }

    // 2. Hilangkan Loading Screen saat web selesai dimuat
    window.addEventListener('load', function() {
        const loader = document.getElementById('loader-wrapper');
        if(loader) {
            loader.style.opacity = '0';
            setTimeout(() => loader.style.display = 'none', 600);
        }
    });

    // 3. Logika Jam Waktu Realtime
    function updateClock() {
        const now = new Date();
        const clockWidget = document.getElementById('clock-widget');
        if(clockWidget) {
            clockWidget.innerHTML = now.toLocaleTimeString('id-ID', {timeZone:'Asia/Makassar'});
        }
    }
    setInterval(updateClock, 1000); 
    updateClock();

    // 4. Ambil Cuaca Makassar via API Eksternal
    async function fetchWeather() {
        try {
            const response = await fetch('https://api.open-meteo.com/v1/forecast?latitude=-5.1476&longitude=119.4327&current_weather=true');
            const data = await response.json();
            const weatherTemp = document.getElementById('weather-temp');
            if(weatherTemp) weatherTemp.innerHTML = `Makassar: ${data.current_weather.temperature}°C`;
        } catch (e) { 
            const weatherTemp = document.getElementById('weather-temp');
            if(weatherTemp) weatherTemp.innerHTML = "Cuaca Offline"; 
        }
    }
    fetchWeather();

    // 5. Animasi Indikator Bar dan Matahari
    function initIndicators() {
        setTimeout(() => {
            ['fill-soil', 'fill-suhu', 'fill-hum'].forEach(id => {
                const el = document.getElementById(id);
                if(el) el.style.height = el.getAttribute('data-height');
            });
        }, 200);
    }
    initIndicators();

    // ==========================================
    // 6. AJAX SINKRONISASI REALTIME SETIAP 1 DETIK
    // ==========================================
    setInterval(function() {
        fetch(window.location.href)
            .then(response => response.text())
            .then(html => {
                let parser = new DOMParser();
                let doc = parser.parseFromString(html, 'text/html');
                
                const idsToUpdate = ['val-soil', 'stat-soil', 'val-ldr', 'val-suhu', 'stat-suhu', 'val-hum', 'ai-title', 'ai-desc', 'maskot-bubble-text'];
                idsToUpdate.forEach(id => {
                    const oldEl = document.getElementById(id);
                    const newEl = doc.getElementById(id);
                    if(oldEl && newEl) oldEl.innerHTML = newEl.innerHTML;
                });

                // Update Class Animasi Maskot Wrapper secara Live
                const oldAvatar = document.getElementById('maskot-wrapper');
                const newAvatar = doc.getElementById('maskot-wrapper');
                if(oldAvatar && newAvatar) oldAvatar.className = newAvatar.className;

                // FIX UPDATE REALTIME GAMBAR PNG/JPG CABAI
                const oldImg = document.getElementById('maskot-img-element');
                const newImg = doc.getElementById('maskot-img-element');
                if(oldImg && newImg && oldImg.src !== newImg.src) {
                    oldImg.src = newImg.getAttribute('src');
                }

                // Update Rotasi Matahari
                const oldSun = document.getElementById('sun-core');
                const newSun = doc.getElementById('sun-core');
                if(oldSun && newSun) oldSun.style.transform = newSun.style.transform;
                
                // Update Ketinggian Air / Suhu
                ['fill-soil', 'fill-suhu', 'fill-hum'].forEach(id => {
                    const oldFill = document.getElementById(id);
                    const newFill = doc.getElementById(id);
                    if(oldFill && newFill) {
                        const newHeight = newFill.getAttribute('data-height');
                        oldFill.setAttribute('data-height', newHeight);
                        oldFill.style.height = newHeight;
                    }
                });

                // Update Warna Banner AI
                const oldBanner = document.querySelector('.ai-banner');
                const newBanner = doc.querySelector('.ai-banner');
                if(oldBanner && newBanner) oldBanner.style.borderLeft = newBanner.style.borderLeft;
            })
            .catch(err => console.error('Gagal fetch realtime data:', err));
    }, 1000);

    // ==========================================
    // 7. KONFIGURASI GRAFIK CHART.JS
    // ==========================================
    if (typeof chartDataObj !== 'undefined') {
        const trenChartCanvas = document.getElementById('trenChart');
        if (trenChartCanvas) {
            new Chart(trenChartCanvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: chartDataObj.labels,
                    datasets: [
                        { label: 'Tanah (%)', data: chartDataObj.soil, borderColor: '#10b981', tension: chartDataObj.tension, pointRadius: 4, spanGaps: true },
                        { label: 'Cahaya (%)', data: chartDataObj.ldr, borderColor: '#f59e0b', tension: chartDataObj.tension, pointRadius: 4, spanGaps: true },
                        { label: 'Suhu (°C)', data: chartDataObj.suhu, borderColor: '#ef4444', tension: chartDataObj.tension, pointRadius: 4, spanGaps: true },
                        { label: 'Lembab Udara (%)', data: chartDataObj.hum, borderColor: '#3b82f6', tension: chartDataObj.tension, pointRadius: 4, spanGaps: true }
                    ]
                },
                options: { 
                    responsive: true, 
                    maintainAspectRatio: false, 
                    interaction: { mode: 'index', intersect: false },
                    plugins: { legend: { position: 'top', labels: { usePointStyle: true, font: { weight: 'bold', family: "'Plus Jakarta Sans', sans-serif" } } }, animation: false },
                    scales: { 
                        x: { grid: { display: false } },
                        y: { type: 'linear', display: true, position: 'left', title: { display: true, text: 'Skala Persentase (0 - 100)' }, beginAtZero: true, max: 100 }
                    } 
                }
            });
        }
    }

    // ==========================================
    // 8. SNAKE GAME EASTER EGG (MINI GAME)
    // ==========================================
    const modal = document.getElementById('easter-modal'); 
    const trigger = document.getElementById('easter-trigger'); 
    const closeBtn = document.getElementById('close-easter'); 
    const canvas = document.getElementById("gameCanvas"); 
    
    if (modal && trigger && closeBtn && canvas) {
        const ctx = canvas.getContext("2d"); 
        let snake, food, dx, dy, gameLoop, score; 
        const gridSize = 20;

        function initGame() { 
            snake = [{x: 200, y: 200}]; 
            food = {x: Math.floor(Math.random() * 20) * gridSize, y: Math.floor(Math.random() * 20) * gridSize}; 
            dx = gridSize; dy = 0; score = 0; 
            if(gameLoop) clearInterval(gameLoop); 
            gameLoop = setInterval(update, 100); 
        }

        function update() { 
            const head = {x: snake[0].x + dx, y: snake[0].y + dy}; 
            if (head.x < 0) head.x = 400 - gridSize; if (head.x >= 400) head.x = 0; 
            if (head.y < 0) head.y = 400 - gridSize; if (head.y >= 400) head.y = 0; 
            
            snake.unshift(head); 
            
            if (head.x === food.x && head.y === food.y) { 
                score += 10; 
                food = {x: Math.floor(Math.random() * 20) * gridSize, y: Math.floor(Math.random() * 20) * gridSize}; 
            } else { 
                snake.pop(); 
            } 
            
            ctx.fillStyle = "#0a140d"; ctx.fillRect(0, 0, 400, 400); 
            ctx.fillStyle = "#ef4444"; ctx.fillRect(food.x, food.y, gridSize, gridSize); 
            ctx.fillStyle = "#10b981"; 
            
            snake.forEach((part, index) => { 
                ctx.fillStyle = (index === 0) ? "#34d399" : "#10b981"; 
                ctx.fillRect(part.x, part.y, gridSize - 2, gridSize - 2); 
            }); 
            
            ctx.fillStyle = "white"; ctx.font = "16px monospace"; ctx.fillText("Score: " + score, 10, 25); 
        }

        document.addEventListener("keydown", e => { 
            if(["ArrowUp","ArrowDown","ArrowLeft","ArrowRight"].indexOf(e.code) > -1 && modal.style.display === 'flex') e.preventDefault(); 
            if (e.key === 'ArrowUp' && dy === 0) { dx = 0; dy = -gridSize; } 
            if (e.key === 'ArrowDown' && dy === 0) { dx = 0; dy = gridSize; } 
            if (e.key === 'ArrowLeft' && dx === 0) { dx = -gridSize; dy = 0; } 
            if (e.key === 'ArrowRight' && dx === 0) { dx = gridSize; dy = 0; } 
        });

        trigger.addEventListener('click', () => { modal.style.display = 'flex'; initGame(); }); 
        closeBtn.addEventListener('click', () => { modal.style.display = 'none'; clearInterval(gameLoop); });
    }
});