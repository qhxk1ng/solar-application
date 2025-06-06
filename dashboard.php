<?php
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: login.html");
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
            --primary-color: #6C63FF;
            --primary-light: rgba(108, 99, 255, 0.1);
            --text-color: #2D3748;
            --light-gray: #F7FAFC;
            --gray: #E2E8F0;
            --dark-gray: #718096;
            --offline-color: #E53E3E;
            --online-color: #38A169;
            --fault-color: #DD6B20;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
        }
        
        body {
            background-color: var(--light-gray);
            color: var(--text-color);
            min-height: 100vh;
            padding: 20px;
        }
        
        .dashboard-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            background: var(--primary-color);
            color: white;
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            text-align: center;
            position: relative;
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
        }
        
        .header p {
            font-size: 16px;
            opacity: 0.9;
        }
        
        .status-card {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .power-circle {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: conic-gradient(var(--primary-color) calc(var(--percent, 0) * 1%), var(--gray) 0%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
            color: white;
            margin-bottom: 24px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            width: 100%;
        }
        
        .stat-item {
            background: var(--light-gray);
            padding: 16px;
            border-radius: 8px;
            text-align: center;
        }
        
        .stat-label {
            font-size: 0.9rem;
            color: var(--dark-gray);
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 1.4rem;
            font-weight: bold;
        }
        
        .chart-container {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
        }
        
        .chart-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: var(--primary-color);
        }
        
        .chart-wrapper {
            width: 100%;
            height: 300px;
        }
        
        .date-navigation {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            margin-bottom: 24px;
        }
        
        .date-input {
            padding: 12px 16px;
            border: 1px solid var(--gray);
            border-radius: 8px;
            font-size: 1rem;
        }
        
        .nav-button {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .nav-button:hover {
            background: #5a52e0;
        }
        
        .params-container {
            background: white;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }
        
        .params-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 16px;
            color: var(--primary-color);
        }
        
        .params-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 16px;
        }
        
        .param-item {
            background: var(--light-gray);
            padding: 12px;
            border-radius: 8px;
        }
        
        .param-label {
            font-size: 0.9rem;
            color: var(--dark-gray);
            margin-bottom: 4px;
        }
        
        .param-value {
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .fault-alert {
            color: var(--offline-color);
            font-weight: bold;
        }
        
        .blink {
            animation: blink-animation 1s steps(2, start) infinite;
        }
        
        @keyframes blink-animation {
            to {
                visibility: hidden;
            }
        }
        
        .status-badge {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.8rem;
        }
        
        .status-online {
            background-color: var(--online-color);
            color: white;
        }
        
        .status-offline {
            background-color: var(--offline-color);
            color: white;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .params-grid {
                grid-template-columns: 1fr;
            }
            
            .power-circle {
                width: 120px;
                height: 120px;
                font-size: 1.6rem;
            }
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
            <div class="power-circle" id="powerCircle" style="--percent: 0;">
                0%
            </div>
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-label">Current Power</div>
                    <div class="stat-value" id="powerWatts">0 W</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">System Capacity</div>
                    <div class="stat-value" id="capacity">0 KW</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Today's Production</div>
                    <div class="stat-value" id="todayKwh">0 kWh</div>
                </div>
                <div class="stat-item">
                    <div class="stat-label">Total Production</div>
                    <div class="stat-value" id="totalKwh">0 kWh</div>
                </div>
            </div>
        </div>
        
        <div class="date-navigation">
            <button class="nav-button" onclick="changeDate(-1)">◀</button>
            <input type="date" id="datePicker" class="date-input">
            <button class="nav-button" onclick="changeDate(1)">▶</button>
        </div>
        
        <div class="chart-container">
            <h2 class="chart-title">Daily Production</h2>
            <div class="chart-wrapper">
                <canvas id="powerChart"></canvas>
            </div>
        </div>
        
        <div class="chart-container">
            <h2 class="chart-title">Monthly Production</h2>
            <div class="chart-wrapper">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
        
        <div class="chart-container">
            <h2 class="chart-title">Yearly Production</h2>
            <div class="chart-wrapper">
                <canvas id="yearlyChart"></canvas>
            </div>
        </div>
        
        <div class="chart-container">
            <h2 class="chart-title">Total Production</h2>
            <div class="chart-wrapper">
                <canvas id="totalChart"></canvas>
            </div>
        </div>
        
        <div class="params-container">
            <h2 class="params-title">System Parameters</h2>
            <div class="params-grid" id="paramDisplay">
                <!-- Parameters will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        // Global chart references
        let dailyChart, monthlyChart, yearlyChart, totalChart;

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            setDatePickerToToday();
            fetchData();
            loadGraphData();
            loadMonthlyChartData();
            loadYearlyChartData();
            loadTotalChartData();
        });

        // Set date picker to today's date
        function setDatePickerToToday() {
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            const todayStr = `${yyyy}-${mm}-${dd}`;
            document.getElementById('datePicker').value = todayStr;
        }

        // Change date by days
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

        // Fetch system data
        async function fetchData() {
            try {
                const response = await fetch(`http://indexinformatics.in/get_customer_data.php?serial=<?php echo htmlspecialchars($_SESSION["serial"] ?? "0"); ?>`);
                const result = await response.json();
                
                if (result.status !== 'success' || !result.data || result.data.length === 0) {
                    throw new Error('No data available');
                }

                const data = result.data[0];
                
                // Update header information
                document.getElementById("lastUpdate").textContent = `Last updated: ${data.Date} ${data.Time}`;
                
                // Update power circle
                const power = parseFloat(data.P);
                const modelKW = parseFloat(data.model || "5");
                const percentage = modelKW > 0 ? (100 * power) / (modelKW * 1000) : 0;
                
                document.getElementById("powerCircle").style.setProperty('--percent', percentage);
                document.getElementById("powerCircle").textContent = `${Math.round(percentage)}%`;
                document.getElementById("powerWatts").textContent = `${power} W`;
                document.getElementById("capacity").textContent = `${modelKW} KW`;
                document.getElementById("todayKwh").textContent = `${data.Today} kWh`;
                document.getElementById("totalKwh").textContent = `${data.Total} kWh`;
                
                // Update system status
                const now = new Date();
                const [year, month, day] = data.Date.split("-").map(Number);
                const [hour, minute, second] = data.Time.split(":").map(Number);
                const dataTimestamp = new Date(year, month - 1, day, hour, minute, second);
                const diffMinutes = (now - dataTimestamp) / 1000 / 60;
                
                const statusElement = document.getElementById("systemStatus");
                if (diffMinutes > 5) {
                    statusElement.textContent = "OFFLINE";
                    statusElement.className = "status-badge status-offline";
                } else {
                    statusElement.textContent = "ONLINE";
                    statusElement.className = "status-badge status-online";
                }
                
                // Update system parameters
                const faultMap = {
                    1: "Communication error with display processor",
                    2: "Grid voltage spike detected",
                    3: "Grid under-voltage condition",
                    4: "Grid over-voltage condition",
                    5: "Over-temperature warning",
                    6: "Panel voltage too high",
                    7: "Panel voltage too low",
                    8: "Grid power failure",
                    9: "Grid frequency out of upper limit",
                    11: "DC bus voltage too high",
                    12: "Grid current spike detected",
                    14: "Panel current too high",
                    15: "Panel leakage detected",
                    16: "Earth leakage detected",
                    17: "DC injection into grid detected",
                    18: "Communication error with slave processor",
                    20: "Critical DC bus overvoltage"
                };

                const faultCode = parseInt(data.Fault);
                const faultMessage = faultMap[faultCode] || "No Fault";
                const faultClass = faultCode > 0 ? "fault-alert blink" : "";

                const paramsHTML = `
                    <div class="param-item">
                        <div class="param-label">Grid Voltage</div>
                        <div class="param-value">${data.Va} V</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Grid Current</div>
                        <div class="param-value">${data.Ia} A</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Panel Voltage</div>
                        <div class="param-value">${data.Vp} V</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Panel Current</div>
                        <div class="param-value">${data.Ip} A</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Grid Frequency</div>
                        <div class="param-value">${data.f} Hz</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Temperature</div>
                        <div class="param-value">${data.T} °C</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Fault Status</div>
                        <div class="param-value ${faultClass}">${faultMessage}</div>
                    </div>
                `;

                document.getElementById("paramDisplay").innerHTML = paramsHTML;
                
            } catch (error) {
                console.error('Error fetching data:', error);
                document.getElementById("systemStatus").textContent = "ERROR";
                document.getElementById("systemStatus").className = "status-badge status-offline";
            }
        }

        // Load daily production chart
        async function loadGraphData() {
            const dateInput = document.getElementById('datePicker').value;
            if (!dateInput) return;

            const dateParts = dateInput.split("-");
            const formattedDate = `${dateParts[2]}${dateParts[1]}${dateParts[0].slice(2)}`;
            const serial = '<?php echo $_SESSION["serial"]; ?>';
            const key = `${serial}_${formattedDate}`;

            try {
                const response = await fetch(`http://indexinformatics.in/get_graph_data_day.php?id=${key}`);
                const result = await response.json();

                const labels = Array.from({ length: 288 }, (_, i) => {
                    const hours = Math.floor(i * 5 / 60).toString().padStart(2, '0');
                    const minutes = (i * 5 % 60).toString().padStart(2, '0');
                    return `${hours}:${minutes}`;
                });

                const data = {
                    labels,
                    datasets: [{
                        label: 'Production Power',
                        data: result,
                        fill: true,
                        tension: 0.4,
                        borderColor: 'blue',
                        borderWidth: 1,
                        backgroundColor: 'rgba(0,123,255,0.1)',
                        pointRadius: 0
                    }]
                };

                const options = {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        x: {
                            title: { display: true, text: 'Time' },
                            grid: { display: false },
                            ticks: {
                                callback: function(value, index) {
                                    return index % 12 === 0 ? this.getLabelForValue(value) : '';
                                }
                            }
                        },
                        y: {
                            title: { display: true, text: 'kW' },
                            ticks: { callback: value => (value / 1000).toFixed(1) },
                            min: 0,
                            grid: { display: false }
                        }
                    }
                };

                if (dailyChart) dailyChart.destroy();
                const ctx = document.getElementById('powerChart').getContext('2d');
                dailyChart = new Chart(ctx, { type: 'line', data, options });

            } catch (error) {
                console.error('Failed to load daily graph data:', error);
            }
        }

        // Load monthly production chart
        async function loadMonthlyChartData() {
            const dateInput = document.getElementById('datePicker').value;
            if (!dateInput) return;

            const dateParts = dateInput.split("-");
            const month = dateParts[1];
            const year = dateParts[0].slice(2);
            const serial = '<?php echo $_SESSION["serial"]; ?>';
            const key = `${serial}_${month}${year}`;

            try {
                const response = await fetch(`http://indexinformatics.in/get_graph_data_month.php?id=${key}`);
                const result = await response.json();

                const labels = Array.from({ length: 31 }, (_, i) => `Day ${i + 1}`);
                const data = {
                    labels,
                    datasets: [{
                        label: 'Daily kWh',
                        data: result,
                        backgroundColor: 'rgba(0,123,255,0.5)',
                        borderColor: 'blue',
                        borderWidth: 1
                    }]
                };

                const options = {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { title: { display: true, text: 'kWh' }, beginAtZero: true },
                        x: { title: { display: true, text: 'Day of Month' } }
                    }
                };

                if (monthlyChart) monthlyChart.destroy();
                const ctx = document.getElementById('monthlyChart').getContext('2d');
                monthlyChart = new Chart(ctx, { type: 'bar', data, options });

            } catch (error) {
                console.error('Failed to load monthly chart data:', error);
            }
        }

        // Load yearly production chart
        async function loadYearlyChartData() {
            const dateInput = document.getElementById('datePicker').value;
            if (!dateInput) return;

            const year = dateInput.split("-")[0].slice(2);
            const serial = '<?php echo $_SESSION["serial"]; ?>';
            const key = `${serial}_${year}`;

            try {
                const response = await fetch(`http://indexinformatics.in/get_graph_data_year.php?id=${key}`);
                const result = await response.json();

                const labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                const data = {
                    labels,
                    datasets: [{
                        label: 'Monthly kWh',
                        data: result,
                        backgroundColor: 'rgba(255,165,0,0.5)',
                        borderColor: 'orange',
                        borderWidth: 1
                    }]
                };

                const options = {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { title: { display: true, text: 'kWh' }, beginAtZero: true },
                        x: { title: { display: true, text: 'Month' } }
                    }
                };

                if (yearlyChart) yearlyChart.destroy();
                const ctx = document.getElementById('yearlyChart').getContext('2d');
                yearlyChart = new Chart(ctx, { type: 'bar', data, options });

            } catch (error) {
                console.error('Failed to load yearly chart data:', error);
            }
        }

        // Load total production chart
        async function loadTotalChartData() {
            const serial = '<?php echo $_SESSION["serial"]; ?>';

            try {
                const response = await fetch(`http://indexinformatics.in/get_graph_data_total.php?id=${serial}`);
                const result = await response.json();

                // Get last 5 years of data
                const currentYear = new Date().getFullYear();
                const startYear = currentYear - 4;
                const labels = Array.from({ length: 5 }, (_, i) => (startYear + i).toString());
                const dataValues = result.slice(-5); // Get last 5 years

                const data = {
                    labels,
                    datasets: [{
                        label: 'Yearly kWh',
                        data: dataValues,
                        backgroundColor: 'rgba(0,200,83,0.6)',
                        borderColor: 'green',
                        borderWidth: 1
                    }]
                };

                const options = {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { title: { display: true, text: 'kWh' }, beginAtZero: true },
                        x: { title: { display: true, text: 'Year' } }
                    }
                };

                if (totalChart) totalChart.destroy();
                const ctx = document.getElementById('totalChart').getContext('2d');
                totalChart = new Chart(ctx, { type: 'bar', data, options });

            } catch (error) {
                console.error('Failed to load total production chart:', error);
            }
        }
    </script>
</body>
</html>