<?php
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: login_new.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solar Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3.0.0/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
    <style>
        :root {
            --primary-color: #0A1E3D;
            --accent-color: #00C2FF;
            --card-color: #1A2D4D;
            --text-color: #FFFFFF;
            --offline-color: #E53E3E;
            --online-color: #38A169;
            --fault-color: #DD6B20;
            --bg-color: #0A1E3D;
            --light-gray: #132644;
            --gray: #2C3F63;
            --dark-gray: #A0AEC0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif; }
        body { 
            background: linear-gradient(135deg, #0a1e3d 0%, #1a3a5c 50%, #0a1e3d 100%); 
            color: var(--text-color); 
            min-height: 100vh; 
            padding: 20px;
            overflow-x: hidden;
            position: relative;
            animation: fadeIn 0.6s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; }
        }
        body.fade-out {
            animation: fadeOut 0.4s ease-out forwards;
        }
        .dashboard-container { max-width: 1200px; margin: 0 auto; position: relative; z-index: 10; }
        .header { 
            background: rgba(0,194,255,0.15);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(0,194,255,0.3);
            color: var(--text-color); 
            padding: 24px; 
            border-radius: 16px; 
            margin-bottom: 24px; 
            text-align: center; 
            position: relative;
            box-shadow: 0 8px 32px rgba(0,194,255,0.1);
        }
        .header h1 { font-size: 24px; font-weight: 700; margin-bottom: 8px; color: #00C2FF; }
        .header p { font-size: 16px; opacity: 0.9; }
        .status-card { 
            background: rgba(26,45,77,0.4);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px; 
            padding: 24px; 
            box-shadow: 0 8px 32px rgba(0,0,0,0.3); 
            margin-bottom: 24px; 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
        }
        .power-circle { width: 150px; height: 150px; border-radius: 50%; background: conic-gradient(var(--accent-color) calc(var(--percent, 0) * 1%), var(--gray) 0%); display: flex; align-items: center; justify-content: center; font-size: 2rem; font-weight: bold; color: #0A1E3D; margin-bottom: 24px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; width: 100%; }
        .stat-item { background: var(--light-gray); padding: 16px; border-radius: 8px; text-align: center; }
        .stat-label { font-size: 0.9rem; color: var(--dark-gray); margin-bottom: 8px; }
        .stat-value { font-size: 1.4rem; font-weight: bold; color: var(--text-color); }
        .chart-container { 
            background: rgba(26,45,77,0.4);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px; 
            padding: 24px; 
            box-shadow: 0 8px 32px rgba(0,0,0,0.3); 
            margin-bottom: 24px; 
        }
        .chart-title { font-size: 1.2rem; font-weight: 600; margin-bottom: 16px; color: var(--accent-color); }
        .chart-wrapper { width: 100%; height: 300px; }
        .date-navigation { display: flex; align-items: center; justify-content: center; gap: 16px; margin-bottom: 24px; }
        .date-input { padding: 12px 16px; border: 1px solid var(--gray); border-radius: 8px; font-size: 1rem; background: #0F2240; color: var(--text-color); }
        .nav-button { background: var(--accent-color); color: #0A1E3D; border: none; border-radius: 8px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: background 0.2s; }
        .nav-button:hover { background: #00A3D8; }
        .params-container { 
            background: rgba(26,45,77,0.4);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px; 
            padding: 24px; 
            box-shadow: 0 8px 32px rgba(0,0,0,0.3); 
        }
        .params-title { font-size: 1.2rem; font-weight: 600; margin-bottom: 16px; color: var(--accent-color); }
        .params-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px; }
        .param-item { background: var(--light-gray); padding: 12px; border-radius: 8px; }
        .param-label { font-size: 0.9rem; color: var(--dark-gray); margin-bottom: 4px; }
        .param-value { font-size: 1.1rem; font-weight: 600; }

        .fault-alert { color: var(--offline-color); font-weight: bold; }
        .blink { animation: blink-animation 1s steps(2, start) infinite; }
        @keyframes blink-animation { to { visibility: hidden; } }
        .status-badge { position: absolute; top: 20px; right: 20px; padding: 6px 12px; border-radius: 20px; font-weight: bold; font-size: 0.8rem; }
        .status-online { background-color: var(--online-color); color: white; }
        .status-offline { background-color: var(--offline-color); color: white; }
        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .params-grid { grid-template-columns: 1fr; }
            .power-circle { width: 120px; height: 120px; font-size: 1.6rem; }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="header">
            <h1>Welcome, <?php echo htmlspecialchars($_SESSION["username"]); ?></h1>
            <p id="lastUpdate">Last updated: Loading...</p>
            <div id="systemStatus" class="status-badge">Loading...</div>
        </div>
        
        <div class="status-card">
            <div class="power-circle" id="powerCircle" style="--percent: 0;">0%</div>
            <div class="stats-grid">
                <div class="stat-item"><div class="stat-label">Current Power</div><div class="stat-value" id="powerWatts">0 W</div></div>
                <div class="stat-item"><div class="stat-label">System Capacity</div><div class="stat-value" id="capacity">0 KW</div></div>
                <div class="stat-item"><div class="stat-label">Today's Production</div><div class="stat-value" id="todayKwh">0 kWh</div></div>
                <div class="stat-item"><div class="stat-label">Total Production</div><div class="stat-value" id="totalKwh">0 kWh</div></div>
            </div>
        </div>
        
        <div class="date-navigation">
            <button class="nav-button" onclick="changeDate(-1)">◀</button>
            <input type="date" id="datePicker" class="date-input">
            <button class="nav-button" onclick="changeDate(1)">▶</button>
        </div>
        
        <div class="chart-container">
            <h2 class="chart-title">Daily Production</h2>
            <div class="chart-wrapper"><canvas id="powerChart"></canvas></div>
        </div>
        
        <div class="chart-container">
            <h2 class="chart-title">Monthly Production</h2>
            <div class="chart-wrapper"><canvas id="monthlyChart"></canvas></div>
        </div>
        
        <div class="chart-container">
            <h2 class="chart-title">Yearly Production</h2>
            <div class="chart-wrapper"><canvas id="yearlyChart"></canvas></div>
        </div>
        
        <div class="chart-container">
            <h2 class="chart-title">Total Production</h2>
            <div class="chart-wrapper"><canvas id="totalChart"></canvas></div>
        </div>
        
        <div class="params-container">
            <h2 class="params-title">System Parameters</h2>
            <div class="params-grid" id="paramDisplay"></div>
        </div>
    </div>

    <script>
        // Pull params from URL; fall back to session for serial
        const SERIAL  = '<?php echo htmlspecialchars($_GET["serial"]  ?? ($_SESSION["serial"] ?? "")); ?>';
        const APPUSER = '<?php echo htmlspecialchars($_GET["appuser"] ?? ""); ?>';
        const PHONE   = '<?php echo htmlspecialchars($_GET["phone"]   ?? ""); ?>';

        // Global chart references
        let dailyChart, monthlyChart, yearlyChart, totalChart;

        function applyChartTheme() {
            const styles = getComputedStyle(document.documentElement);
            const colorText = styles.getPropertyValue('--text-color').trim() || '#ffffff';
            const colorGrid = styles.getPropertyValue('--gray').trim() || '#2C3F63';
            Chart.defaults.color = colorText;
            Chart.defaults.borderColor = colorGrid;
            Chart.defaults.font.family = 'Segoe UI, -apple-system, BlinkMacSystemFont, sans-serif';
        }

        document.addEventListener('DOMContentLoaded', function() {
            applyChartTheme();
            setDatePickerToToday();
            fetchData();
            loadGraphData();
            loadMonthlyChartData();
            loadYearlyChartData();
            loadTotalChartData();
            setInterval(fetchData, 60000);
        });

        function setDatePickerToToday() {
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            document.getElementById('datePicker').value = `${yyyy}-${mm}-${dd}`;
        }

        function changeDate(days) {
            const datePicker = document.getElementById('datePicker');
            const currentDate = new Date(datePicker.value);
            currentDate.setDate(currentDate.getDate() + days);
            datePicker.value = currentDate.toISOString().split('T')[0];
            loadGraphData();
            loadMonthlyChartData();
            loadYearlyChartData();
            loadTotalChartData();
        }

        // Build the correct list URL: prefer serial; else appuser; else phone
        function buildListUrl() {
            const base = 'https://indexinformatics.in/get_customer_data.php';
            if (SERIAL)  return `${base}?serial=${encodeURIComponent(SERIAL)}`;
            if (APPUSER) return `${base}?appuser=${encodeURIComponent(APPUSER)}`;
            if (PHONE)   return `${base}?phone=${encodeURIComponent(PHONE)}`;
            return ''; // handled below
        }

        async function fetchData() {
            try {
                if (!SERIAL && !APPUSER && !PHONE) {
                    throw new Error('Missing parameters: serial OR appuser OR phone is required');
                }
                const url = buildListUrl();
                if (!url) throw new Error('Missing parameters');

                const response = await fetch(url);
                if (!response.ok) throw new Error(`HTTP error! status: ${response.status}`);
                const result = await response.json();

                console.log("API Response:", result);

                if (result.status !== 'success' || !result.data || result.data.length === 0) {
                    throw new Error('No data available in response');
                }

                // If result is a list (appuser/phone), pick row matching SERIAL
                let data = result.data[0];
                if ((APPUSER || PHONE) && SERIAL) {
                    const found = result.data.find(r => (r.serial || r.Serial || '') === SERIAL);
                    if (found) data = found;
                }

                console.log("Parsed Data:", data);

                const updateTime = data.date && data.time ? `${data.date} ${data.time}` : 'No timestamp available';
                document.getElementById("lastUpdate").textContent = `Last updated: ${updateTime}`;

                const power = parseFloat(data.power) || 0;
                const modelKW = parseFloat(data.model) || 3.3;
                const percentage = modelKW > 0 ? Math.min(100, (100 * power) / (modelKW * 1000)) : 0;

                document.getElementById("powerCircle").style.setProperty('--percent', percentage);
                document.getElementById("powerCircle").textContent = `${Math.round(percentage)}%`;
                document.getElementById("powerWatts").textContent = `${power} W`;
                document.getElementById("capacity").textContent = `${modelKW} KW`;
                document.getElementById("todayKwh").textContent = `${data.today || data.Today || 0} kWh`;
                document.getElementById("totalKwh").textContent = `${data.total || data.Total || 0} kWh`;

                // Online/offline from timestamp (≤15 min = online)
                let status = "OFFLINE", statusClass = "status-offline";
                let dataDate = null;
                const lu = data.last_update || data.lastupdate || data.Last_Update || data.updated_at;
                if (lu) {
                    const dt = new Date(String(lu).replace(' ', 'T'));
                    if (!isNaN(dt.getTime())) dataDate = dt;
                }
                if (!dataDate && data.date && data.time) {
                    try {
                        let yyyy, mm, dd;
                        if (String(data.date).includes('/')) {
                            const parts = String(data.date).split('/');
                            if (parts[0].length === 4) { yyyy = parts[0]; mm = parts[1]; dd = parts[2]; }
                            else { dd = parts[0]; mm = parts[1]; yyyy = parts[2]; }
                        } else {
                            const parts = String(data.date).split('-');
                            if (parts[0].length === 4) [yyyy, mm, dd] = parts;
                            else [dd, mm, yyyy] = parts;
                        }
                        if (String(yyyy).length === 2) yyyy = '20' + yyyy;
                        let [hour, minute, second] = String(data.time).split(':');
                        second = second || '00';
                        dataDate = new Date(yyyy, parseInt(mm) - 1, dd, hour, minute, second);
                    } catch (e) { console.error("Date parsing error:", e); }
                }
                if (dataDate && !isNaN(dataDate.getTime())) {
                    const diffMinutes = Math.abs((Date.now() - dataDate.getTime()) / 60000);
                    if (diffMinutes <= 15) { status = "ONLINE"; statusClass = "status-online"; }
                }
                document.getElementById("systemStatus").textContent = status;
                document.getElementById("systemStatus").className = `status-badge ${statusClass}`;

                // Parameters with fault mapping
                const faultMap = {
                    1:"Communication error with display processor",
                    2:"Grid voltage spike detected",
                    3:"Grid under-voltage condition",
                    4:"Grid over-voltage condition",
                    5:"Over-temperature warning",
                    6:"Panel voltage too high",
                    7:"Panel voltage too low",
                    8:"Grid power failure",
                    9:"Grid frequency out of upper limit",
                    11:"DC bus voltage too high",
                    12:"Grid current spike detected",
                    14:"Panel current too high",
                    15:"Panel leakage detected",
                    16:"Earth leakage detected",
                    17:"DC injection into grid detected",
                    18:"Communication error with slave processor",
                    20:"Critical DC bus overvoltage"
                };
                const faultCode = parseInt(data.fault || data.Fault) || 0;
                const faultMessage = faultMap[faultCode] || "No Fault";
                const faultClass = faultCode > 0 ? "fault-alert blink" : "";

                const paramsHTML = `
                    <div class="param-item"><div class="param-label">Grid Voltage</div><div class="param-value">${data.vgrid || 0} V</div></div>
                    <div class="param-item"><div class="param-label">Grid Current</div><div class="param-value">${data.igrid || 0} A</div></div>
                    <div class="param-item"><div class="param-label">Panel Voltage</div><div class="param-value">${data.vpanel || 0} V</div></div>
                    <div class="param-item"><div class="param-label">Panel Current</div><div class="param-value">${data.ipanel || 0} A</div></div>
                    <div class="param-item"><div class="param-label">Grid Frequency</div><div class="param-value">${data.freq || 0} Hz</div></div>
                    <div class="param-item"><div class="param-label">Temperature</div><div class="param-value">${data.temp || 0} °C</div></div>
                    <div class="param-item"><div class="param-label">Fault Status</div><div class="param-value ${faultClass}">${faultMessage}</div></div>
                `;
                document.getElementById("paramDisplay").innerHTML = paramsHTML;

            } catch (error) {
                console.error('Error fetching data:', error);
                document.getElementById("systemStatus").textContent = "ERROR";
                document.getElementById("systemStatus").className = "status-badge status-offline";
                document.getElementById("lastUpdate").textContent = "Last updated: Error loading data";
            }
        }

        // Load daily production chart - uses serial_yymmdd
        async function loadGraphData() {
            const dateInput = document.getElementById('datePicker').value;
            if (!dateInput || !SERIAL) return;

            const [yyyy, mm, dd] = dateInput.split("-");
            const key = `${SERIAL}_${yyyy.slice(-2)}${mm}${dd}`;

            try {
                const response = await fetch(`https://indexinformatics.in/get_graph_data_day.php?serial_yymmdd=${key}`);
                const result = await response.json();

                let dataPoints = new Array(288).fill(0);
                if (result.data) {
                    for (let i = 0; i < 288; i++) {
                        const hour = Math.floor(i * 5 / 60).toString().padStart(2, '0');
                        const minute = (i * 5 % 60).toString().padStart(2, '0');
                        const colName = `val_${hour}${minute}`;
                        if (result.data[colName] !== undefined && result.data[colName] !== null) {
                            dataPoints[i] = parseFloat(result.data[colName]) || 0;
                        }
                    }
                }

                const labels = Array.from({ length: 288 }, (_, i) => {
                    const h = Math.floor(i * 5 / 60).toString().padStart(2, '0');
                    const m = (i * 5 % 60).toString().padStart(2, '0');
                    return `${h}:${m}`;
                });

                // Calculate dynamic Y-axis based on max value
                const maxVal = Math.max(...dataPoints, 0);
                let stepSize, maxY;
                if (maxVal <= 1000) {
                    // 0-1kW: use 100W increments
                    stepSize = 100;
                    maxY = Math.ceil(maxVal / stepSize) * stepSize || 1000;
                } else if (maxVal <= 3000) {
                    // 1kW-3kW: use 500W increments
                    stepSize = 500;
                    maxY = Math.ceil(maxVal / stepSize) * stepSize;
                } else {
                    // >3kW: use 1000W increments
                    stepSize = 1000;
                    maxY = Math.ceil(maxVal / stepSize) * stepSize;
                }

                const styles = getComputedStyle(document.documentElement);
                const colorText = styles.getPropertyValue('--text-color').trim() || '#ffffff';
                const colorGrid = styles.getPropertyValue('--gray').trim() || '#2C3F63';

                const data = {
                    labels,
                    datasets: [{ 
                        data: dataPoints, 
                        fill: true, 
                        tension: 0.4, 
                        borderColor: '#00C2FF', 
                        borderWidth: 2, 
                        backgroundColor: 'rgba(0,194,255,0.15)', 
                        pointRadius: 0, 
                        pointHitRadius: 20, 
                        pointHoverRadius: 0, 
                        pointHoverBackgroundColor: '#00C2FF',
                        pointHoverBorderColor: '#ffffff',
                        pointHoverBorderWidth: 0
                    }]
                };
                const options = {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { 
                        mode: 'index', 
                        intersect: false,
                        axis: 'x'
                    },
                    plugins: {
                        tooltip: {
                            enabled: true,
                            mode: 'index',
                            intersect: false,
                            backgroundColor: 'rgba(26, 45, 77, 0.95)',
                            titleColor: '#00C2FF',
                            bodyColor: '#ffffff',
                            borderColor: '#00C2FF',
                            borderWidth: 1,
                            padding: 12,
                            displayColors: false,
                            caretSize: 6,
                            cornerRadius: 8,
                            callbacks: {
                                label: (ctx) => ` Power: ${ctx.parsed.y.toFixed(0)} W (${(ctx.parsed.y/1000).toFixed(2)} kW)`,
                                title: (items) => `Time: ${items[0]?.label || ''}`
                            }
                        },
                        legend: { 
                            display: false
                        }
                    },
                    scales: {
                        x: { 
                            title: { display: true, text: 'Time', color: colorText, font: { size: 14 } }, 
                            grid: { color: colorGrid, drawOnChartArea: true }, 
                            ticks: { 
                                color: colorText, 
                                maxRotation: 0,
                                autoSkip: true,
                                callback: function(v,i){ return i%24===0? this.getLabelForValue(v):''; } 
                            } 
                        },
                        y: { 
                            title: { display: true, text: 'Power (W)', color: colorText, font: { size: 14 } }, 
                            ticks: { 
                                color: colorText, 
                                stepSize: stepSize, 
                                callback: val => val.toFixed(0) + ' W' 
                            }, 
                            min: 0, 
                            max: maxY, 
                            grid: { color: colorGrid } 
                        }
                    },
                    animation: {
                        duration: 750,
                        easing: 'easeInOutQuart'
                    }
                };

                if (dailyChart) dailyChart.destroy();
                const ctx = document.getElementById('powerChart').getContext('2d');
                dailyChart = new Chart(ctx, { type: 'line', data, options });

            } catch (error) {
                console.error('Failed to load daily graph data:', error);
                const ctx = document.getElementById('powerChart').getContext('2d');
                if (dailyChart) dailyChart.destroy();
                dailyChart = new Chart(ctx, {
                    type: 'line',
                    data: { labels: ['Error'], datasets: [{ label: 'Daily Production', data: [0], backgroundColor: 'rgba(255, 99, 132, 0.2)', borderColor: 'rgba(255, 99, 132, 1)', borderWidth: 1 }] },
                    options: { responsive: true, plugins: { title: { display: true, text: 'Error loading data - try another date', color: 'red' } }, scales: { y: { beginAtZero: true } } }
                });
            }
        }

        // Load monthly production chart - uses serial_yymm
        async function loadMonthlyChartData() {
            const dateInput = document.getElementById('datePicker').value;
            if (!dateInput || !SERIAL) return;

            const [yyyy, mm] = dateInput.split("-");
            const key = `${SERIAL}_${yyyy.slice(-2)}${mm}`;

            try {
                const response = await fetch(`https://indexinformatics.in/get_graph_data_month.php?serial_yymm=${key}`);
                const result = await response.json();

                console.log("Monthly Graph API Response:", result);

                let dataPoints = [];
                const daysInMonth = new Date(yyyy, mm, 0).getDate();
                if (result.data) {
                    for (let day = 1; day <= daysInMonth; day++) {
                        const colName = `day_${day.toString().padStart(2, '0')}`;
                        dataPoints.push(result.data[colName] || 0);
                    }
                } else if (Array.isArray(result)) {
                    dataPoints = result;
                } else {
                    throw new Error("Unexpected data format");
                }

                const labels = Array.from({ length: daysInMonth }, (_, i) => `Day ${i + 1}`);
                const data = { labels, datasets: [{ data: dataPoints, backgroundColor: 'rgba(0,123,255,0.5)', borderColor: 'blue', borderWidth: 1 }] };
                const options = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { enabled: true } }, scales: { y: { title: { display: true, text: 'kWh' }, beginAtZero: true }, x: { title: { display: true, text: 'Day of Month' } } } };

                if (monthlyChart) monthlyChart.destroy();
                const ctx = document.getElementById('monthlyChart').getContext('2d');
                monthlyChart = new Chart(ctx, { type: 'bar', data, options });

            } catch (error) {
                console.error('Failed to load monthly chart data:', error);
                initializeEmptyChart('monthlyChart', 'Monthly Production');
            }
        }

        // Load yearly production chart - uses serial_yy
        async function loadYearlyChartData() {
            const dateInput = document.getElementById('datePicker').value;
            if (!dateInput || !SERIAL) return;

            const year = dateInput.split("-")[0].slice(-2);
            const key = `${SERIAL}_${year}`;

            try {
                const response = await fetch(`https://indexinformatics.in/get_graph_data_year.php?serial_yy=${key}`);
                const result = await response.json();

                console.log("Yearly Graph API Response:", result);

                let dataPoints = [];
                if (result.data) {
                    for (let m = 1; m <= 12; m++) {
                        const colName = `month_${m.toString().padStart(2, '0')}`;
                        dataPoints.push(result.data[colName] || 0);
                    }
                } else if (Array.isArray(result)) {
                    dataPoints = result;
                } else {
                    throw new Error("Unexpected data format");
                }

                const labels = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
                const data = { labels, datasets: [{ data: dataPoints, backgroundColor: 'rgba(255,165,0,0.5)', borderColor: 'orange', borderWidth: 1 }] };
                const options = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { enabled: true } }, scales: { y: { title: { display: true, text: 'kWh' }, beginAtZero: true }, x: { title: { display: true, text: 'Month' } } } };

                if (yearlyChart) yearlyChart.destroy();
                const ctx = document.getElementById('yearlyChart').getContext('2d');
                yearlyChart = new Chart(ctx, { type: 'bar', data, options });

            } catch (error) {
                console.error('Failed to load yearly chart data:', error);
                initializeEmptyChart('yearlyChart', 'Yearly Production');
            }
        }

        // Load total production chart - uses serial
        async function loadTotalChartData() {
            if (!SERIAL) return;
            try {
                const response = await fetch(`https://indexinformatics.in/get_graph_data_total.php?serial=${encodeURIComponent(SERIAL)}`);
                const result = await response.json();

                console.log("Total Graph API Response:", result);

                let dataPoints = [];
                const currentYear = new Date().getFullYear();
                const startYear = currentYear - 4;
                if (result.data) {
                    for (let i = 0; i < 5; i++) {
                        const year = startYear + i;
                        const sy = year.toString().slice(-2);
                        const colName = `year_${sy}`;
                        dataPoints.push(result.data[colName] || 0);
                    }
                } else if (Array.isArray(result)) {
                    dataPoints = result.slice(-5);
                } else {
                    throw new Error("Unexpected data format");
                }
                while (dataPoints.length < 5) dataPoints.unshift(0);

                const labels = Array.from({ length: 5 }, (_, i) => (startYear + i).toString());
                const data = { labels, datasets: [{ data: dataPoints, backgroundColor: 'rgba(0,200,83,0.6)', borderColor: 'green', borderWidth: 1 }] };
                const options = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { enabled: true } }, scales: { y: { title: { display: true, text: 'kWh' }, beginAtZero: true }, x: { title: { display: true, text: 'Year' } } } };

                if (totalChart) totalChart.destroy();
                const ctx = document.getElementById('totalChart').getContext('2d');
                totalChart = new Chart(ctx, { type: 'bar', data, options });

            } catch (error) {
                console.error('Failed to load total production chart:', error);
                initializeEmptyChart('totalChart', 'Total Production');
            }
        }

        function initializeEmptyChart(canvasId, title) {
            const ctx = document.getElementById(canvasId).getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: { labels: ['No data available'], datasets: [{ label: title, data: [0], backgroundColor: 'rgba(200,200,200,0.2)' }] },
                options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
            });
        }
        
        // Smooth video looping
        const bgVideo = document.getElementById('bgVideo');
        if (bgVideo) {
            bgVideo.addEventListener('loadeddata', function() {
                this.currentTime = 0.1; // Start slightly after beginning to avoid black frame
            });
            
            bgVideo.addEventListener('timeupdate', function() {
                // Loop seamlessly by restarting before the end
                if (this.currentTime >= this.duration - 0.1) {
                    this.currentTime = 0.1;
                }
            });
            
            // Ensure video plays smoothly
            bgVideo.addEventListener('canplaythrough', function() {
                this.play().catch(e => console.log('Video autoplay prevented'));
            });
        }
    </script>
</body>
</html>