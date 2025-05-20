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
        // Your existing JavaScript code remains unchanged
        // Only the HTML/CSS structure has been updated
        // ...
        // [Rest of your existing JavaScript code]
        // ...
    </script>
</body>
</html>