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
            
            // Refresh data every 60 seconds
            setInterval(fetchData, 60000);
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

        // Fetch system data with robust error handling
        async function fetchData() {
            try {
                const response = await fetch(`http://indexinformatics.in/get_customer_data.php?serial=<?php echo htmlspecialchars($_SESSION["serial"] ?? "0"); ?>`);
                
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const result = await response.json();
                
                console.log("API Response:", result); // Debug log
                
                if (result.status !== 'success' || !result.data || result.data.length === 0) {
                    throw new Error('No data available in response');
                }

                const data = result.data[0];
                
                // Debug log to check received data
                console.log("Parsed Data:", data);

                // Update header information with null checks
                const updateTime = data.date && data.time ? `${data.date} ${data.time}` : 'No timestamp available';
                document.getElementById("lastUpdate").textContent = `Last updated: ${updateTime}`;
                
                // Update power circle with safe parsing
                const power = parseFloat(data.power) || 0;
                const modelKW = parseFloat(data.model) || 3.3; // Default to 3.3KW if not specified
                const percentage = modelKW > 0 ? Math.min(100, (100 * power) / (modelKW * 1000)) : 0;
                
                document.getElementById("powerCircle").style.setProperty('--percent', percentage);
                document.getElementById("powerCircle").textContent = `${Math.round(percentage)}%`;
                document.getElementById("powerWatts").textContent = `${power} W`;
                document.getElementById("capacity").textContent = `${modelKW} KW`;
                document.getElementById("todayKwh").textContent = `${data.today || 0} kWh`;
                document.getElementById("totalKwh").textContent = `${data.total || 0} kWh`;
                
                let status = "OFFLINE";
        let statusClass = "status-offline";
        
        if (data.date && data.time) {
            try {
                const now = new Date();
        
                // Normalize date (e.g., dd/mm/yyyy → yyyy-mm-dd)
                const parts = data.date.includes('/') ? data.date.split('/') : data.date.split('-');
                // Normalize date (e.g., dd/mm/yy → yyyy-mm-dd)
                   let yyyy, mm, dd;
                   
                   if (data.date.includes('/')) {
                       // Handle dd/mm/yyyy or dd/mm/yy
                       const parts = data.date.split('/');
                       [dd, mm, yyyy] = parts;
                   } else {
                       // Handle yyyy-mm-dd or dd-mm-yy
                       const parts = data.date.split('-');
                       if (parts[0].length === 4) {
                           [yyyy, mm, dd] = parts;
                       } else {
                           [dd, mm, yyyy] = parts;
                       }
                   }
                   
                   // Fix 2-digit years by assuming 2000+
                   if (yyyy.length === 2) {
                       yyyy = '20' + yyyy;
                   }
                   
                   // Normalize time
                   let [hour, minute, second] = data.time.split(':');
                   second = second || '00';
                   
                   // Create proper Date object
                   const dataDate = new Date(yyyy, parseInt(mm) - 1, dd, hour, minute, second);
                   
                   // Debug logs
                   console.log("Parsed dataDate:", dataDate);
                   console.log("Now:", new Date());
                   
                   if (!isNaN(dataDate.getTime())) {
                       const now = new Date();
                       const diffMinutes = (now - dataDate) / 1000 / 60;
                       if (diffMinutes <= 5) {
                           status = "ONLINE";
                           statusClass = "status-online";
                       }
                   }

            } catch (e) {
                console.error("Date parsing error:", e);
            }
        }

                
                document.getElementById("systemStatus").textContent = status;
                document.getElementById("systemStatus").className = `status-badge ${statusClass}`;
                
                // Update system parameters with fault detection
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

                const faultCode = parseInt(data.fault) || 0;
                const faultMessage = faultMap[faultCode] || "No Fault";
                const faultClass = faultCode > 0 ? "fault-alert blink" : "";

                const paramsHTML = `
                    <div class="param-item">
                        <div class="param-label">Grid Voltage</div>
                        <div class="param-value">${data.vgrid || 0} V</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Grid Current</div>
                        <div class="param-value">${data.igrid || 0} A</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Panel Voltage</div>
                        <div class="param-value">${data.vpanel || 0} V</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Panel Current</div>
                        <div class="param-value">${data.ipanel || 0} A</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Grid Frequency</div>
                        <div class="param-value">${data.freq || 0} Hz</div>
                    </div>
                    <div class="param-item">
                        <div class="param-label">Temperature</div>
                        <div class="param-value">${data.temp || 0} °C</div>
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
                document.getElementById("lastUpdate").textContent = "Last updated: Error loading data";
            }
        }

        // Load daily production chart - uses serial_yymmdd
async function loadGraphData() {
    const dateInput = document.getElementById('datePicker').value;
    if (!dateInput) {
        console.error("No date selected");
        return;
    }

    const dateParts = dateInput.split("-");
    const year = dateParts[0].slice(-2); // Last 2 digits of year
    const month = dateParts[1];
    const day = dateParts[2];
    const serial = '<?php echo htmlspecialchars($_SESSION["serial"]); ?>';
    const key = `${serial}_${year}${month}${day}`;
    const url = `http://indexinformatics.in/get_graph_data_day.php?serial_yymmdd=${key}`;

    console.log("Attempting to fetch data from:", url);

    try {
        // First get raw response text for debugging
        const response = await fetch(url);
        const rawResponse = await response.text();
        console.log("Raw API response:", rawResponse);

        // Try to parse JSON
        let result;
        try {
            result = JSON.parse(rawResponse);
        } catch (e) {
            console.error("Failed to parse JSON:", e);
            throw new Error("Invalid JSON response from server");
        }

        console.log("Parsed API response:", result);

        // Check for empty or invalid response
        if (!result || typeof result !== 'object') {
            throw new Error("Empty or invalid response from server");
        }

        // Handle error responses
        if (result.status === 'error') {
            throw new Error(result.message || "Server returned an error");
        }

        // Check if data exists
        if (!result.data || Object.keys(result.data).length === 0) {
            console.warn("No data available for selected date");
            showNoDataMessage();
            return;
        }

        // Process data points
        let dataPoints = [];
        let hasNonZeroData = false;
        
        for (let i = 0; i < 288; i++) { // 288 = 24h * 12 (5-min intervals)
            const hour = Math.floor(i * 5 / 60).toString().padStart(2, '0');
            const minute = (i * 5 % 60).toString().padStart(2, '0');
            const colName = `val_${hour}${minute}`;
            const value = parseFloat(result.data[colName]) || 0;
            dataPoints.push(value);
            
            if (value > 0) hasNonZeroData = true;
        }

        if (!hasNonZeroData) {
            console.warn("All data points are zero for selected date");
            showNoDataMessage();
            return;
        }

        // Generate labels for the chart
        const labels = Array.from({ length: 288 }, (_, i) => {
            const hours = Math.floor(i * 5 / 60).toString().padStart(2, '0');
            const minutes = (i * 5 % 60).toString().padStart(2, '0');
            return `${hours}:${minutes}`;
        });

        // Create chart
        renderDailyChart(labels, dataPoints);

    } catch (error) {
        console.error("Failed to load daily graph data:", error);
        showErrorMessage(error.message || "Could not load daily data");
    }
}

function renderDailyChart(labels, dataPoints) {
    const data = {
        labels,
        datasets: [{
            label: 'Production Power',
            data: dataPoints,
            fill: true,
            tension: 0.4,
            borderColor: 'orange',
            borderWidth: 1,
            backgroundColor: 'rgba(255,165,0,0.2)',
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
                        return index % 24 === 0 ? this.getLabelForValue(value) : '';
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
}

function showNoDataMessage() {
    const ctx = document.getElementById('powerChart').getContext('2d');
    if (dailyChart) dailyChart.destroy();
    
    dailyChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['No data available'],
            datasets: [{
                label: 'Daily Production',
                data: [0],
                backgroundColor: 'rgba(200, 200, 200, 0.2)',
                borderColor: 'rgba(200, 200, 200, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: 'No production data for selected date',
                    color: '#666'
                }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
}

function showErrorMessage(message) {
    const ctx = document.getElementById('powerChart').getContext('2d');
    if (dailyChart) dailyChart.destroy();
    
    dailyChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: ['Error'],
            datasets: [{
                label: 'Daily Production',
                data: [0],
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                borderColor: 'rgba(255, 99, 132, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                title: {
                    display: true,
                    text: message,
                    color: 'red'
                }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
}

        // Load monthly production chart - uses serial_yymm
        async function loadMonthlyChartData() {
            const dateInput = document.getElementById('datePicker').value;
            if (!dateInput) return;

            const dateParts = dateInput.split("-");
            const year = dateParts[0].slice(-2); // Last 2 digits of year
            const month = dateParts[1];
            const serial = '<?php echo $_SESSION["serial"]; ?>';
            const key = `${serial}_${year}${month}`;

            try {
                const response = await fetch(`http://indexinformatics.in/get_graph_data_month.php?serial_yymm=${key}`);
                const result = await response.json();

                console.log("Monthly Graph API Response:", result); // Debug log

                // Extract all day_* values from the response
                let dataPoints = [];
                const daysInMonth = new Date(dateParts[0], dateParts[1], 0).getDate();
                
                if (result.data) {
                    // Handle column-based format
                    for (let day = 1; day <= daysInMonth; day++) {
                        const colName = `day_${day.toString().padStart(2, '0')}`;
                        dataPoints.push(result.data[colName] || 0);
                    }
                } else if (Array.isArray(result)) {
                    // Fallback to array format
                    dataPoints = result;
                } else {
                    throw new Error("Unexpected data format");
                }

                const labels = Array.from({ length: daysInMonth }, (_, i) => `Day ${i + 1}`);
                
                const data = {
                    labels,
                    datasets: [{
                        label: 'Daily kWh',
                        data: dataPoints,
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
                initializeEmptyChart('monthlyChart', 'Monthly Production');
            }
        }

        // Load yearly production chart - uses serial_yy
        async function loadYearlyChartData() {
            const dateInput = document.getElementById('datePicker').value;
            if (!dateInput) return;

            const year = dateInput.split("-")[0].slice(-2); // Last 2 digits of year
            const serial = '<?php echo $_SESSION["serial"]; ?>';
            const key = `${serial}_${year}`;

            try {
                const response = await fetch(`http://indexinformatics.in/get_graph_data_year.php?serial_yy=${key}`);
                const result = await response.json();

                console.log("Yearly Graph API Response:", result); // Debug log

                // Extract all month_* values from the response
                let dataPoints = [];
                if (result.data) {
                    // Handle column-based format
                    for (let month = 1; month <= 12; month++) {
                        const colName = `month_${month.toString().padStart(2, '0')}`;
                        dataPoints.push(result.data[colName] || 0);
                    }
                } else if (Array.isArray(result)) {
                    // Fallback to array format
                    dataPoints = result;
                } else {
                    throw new Error("Unexpected data format");
                }

                const labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                const data = {
                    labels,
                    datasets: [{
                        label: 'Monthly kWh',
                        data: dataPoints,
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
                initializeEmptyChart('yearlyChart', 'Yearly Production');
            }
        }

        // Load total production chart - uses serial
        async function loadTotalChartData() {
            const serial = '<?php echo $_SESSION["serial"]; ?>';

            try {
                const response = await fetch(`http://indexinformatics.in/get_graph_data_total.php?serial=${serial}`);
                const result = await response.json();

                console.log("Total Graph API Response:", result); // Debug log

                // Extract all year_* values from the response
                let dataPoints = [];
                const currentYear = new Date().getFullYear();
                const startYear = currentYear - 4;
                
                if (result.data) {
                    // Handle column-based format
                    for (let i = 0; i < 5; i++) {
                        const year = startYear + i;
                        const shortYear = year.toString().slice(-2);
                        const colName = `year_${shortYear}`;
                        dataPoints.push(result.data[colName] || 0);
                    }
                } else if (Array.isArray(result)) {
                    // Fallback to array format
                    dataPoints = result.slice(-5);
                } else {
                    throw new Error("Unexpected data format");
                }

                // Ensure we have exactly 5 data points
                while (dataPoints.length < 5) dataPoints.unshift(0);

                const labels = Array.from({ length: 5 }, (_, i) => (startYear + i).toString());

                const data = {
                    labels,
                    datasets: [{
                        label: 'Yearly kWh',
                        data: dataPoints,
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
                initializeEmptyChart('totalChart', 'Total Production');
            }
        }

        // Initialize empty chart when data loading fails
        function initializeEmptyChart(canvasId, title) {
            const ctx = document.getElementById(canvasId).getContext('2d');
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: ['No data available'],
                    datasets: [{
                        label: title,
                        data: [0],
                        backgroundColor: 'rgba(200,200,200,0.2)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
    </script>
</body>
</html>