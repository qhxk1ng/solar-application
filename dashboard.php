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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Solar Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3.0.0/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
   
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f8f9fa;
            color: #333;
            -webkit-text-size-adjust: 100%;
        }

        .header {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 20vh;
            background-image: url('solar.webp');
            background-size: cover;
            background-position: center;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .scroll-container {
            background-color: rgba(200, 210, 200, 0.85);
        }

        .customer {
            position: absolute;
            top: 8px;
            left: 12px;
            font-size: 1.2rem;
            font-weight: bold;
            color: white;
            text-shadow: 1px 1px 2px black;
        }

        .serial-number {
            position: absolute;
            top: 34px;
            left: 12px;
            font-size: 0.95rem;
            font-weight: normal;
            color: #eee;
            text-shadow: 1px 1px 2px black;
        }

        .datetime {
            position: absolute;
            bottom: 8px;
            right: 12px;
            font-size: 0.9rem;
            color: white;
            text-shadow: 1px 1px 2px black;
        }

        .main {
            padding: 1rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-top: 20vh;
        }

        .status-container {
            display: flex;
            align-items: center;
            justify-content: space-around;
            width: 100%;
            margin-bottom: 1rem;
        }

        .circle {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: conic-gradient(#28a745 calc(var(--percent, 0) * 1%), #ccc 0%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            font-weight: bold;
            color: white;
            text-shadow: 1px 1px 2px black;
        }

        .info-box {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding-left: 1rem;
        }

        .label-group {
            margin-bottom: 0.7rem;
        }

        .label-small {
            font-size: 0.9rem;
            color: #555;
        }

        .value-big {
            font-size: 1.6rem;
            font-weight: bold;
            color: #000;
        }

        .value-medium {
            font-size: 1.2rem;
            font-weight: bold;
            color: #000;
        }

        .label-medium {
            font-size: 0.85rem;
            color: #333;
            font-weight: normal;
        }

        .row {
            display: flex;
            justify-content: space-between;
            width: 100%;
            padding: 0.5rem 1rem;
        }

        .row div {
            font-weight: normal;
            font-size: 0.7rem;
            white-space: pre-line;
            text-align: center;
        }

        .kwh {
            font-weight: bold;
            font-size: 0.85rem;
            color: #555;
            margin-top: 0.3rem;
            display: block;
        }

        .graph-section {
            width: 95%;
            padding: 1rem;
            text-align: center;
        }

        .datetime-container {
            
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1.0rem;
            padding: 0.1rem;
            //background: rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            width: 100%;
            max-width: 300px;
            margin: 1rem auto;
            box-sizing: border-box;
            
        }

        .date-section {
           height: 2.2rem;
            line-height: 1;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: white;
            text-shadow: 0 0 4px rgba(0, 0, 0, 0.8), 1px 1px 3px rgba(0, 0, 0, 0.6);
            font-weight: 100;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            width: 80%;
            padding: 0.5rem;
            border: none;
            border-radius: 12px;
            //background: transparent;
            background: rgba(20, 20, 200, 0.5);
            
            //color: inherit;
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
          
        }

        .date-section::-webkit-calendar-picker-indicator {
            filter: invert(1);
            cursor: pointer;
            text-align: center;
        }

        .nav-button {
            background: rgba(20, 20, 200, 0.5);
            border: none;
            color: white;
            font-size: 1.4rem;
            padding: 0.5rem;
            border-radius: 12px;
            cursor: pointer;
            transition: background 0.2s;
            width: 2.5rem;
            height: 3rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .nav-button:hover {
            background: rgba(20, 20, 200, 0.5);
        }

        .nav-button:disabled {
          //  opacity: 0.5;
            cursor: not-allowed;
        }
/*
        @media screen and (max-width: 768px) {
            .date-section {
                font-size: 1.1rem;
                padding: 0.4rem;
            }

            .nav-button {
                width: 2rem;
                height: 2rem;
                font-size: 1.2rem;
            }

            .datetime-container {
                max-width: 250px;
                padding: 0.4rem;
                margin: 0.75rem auto;
            }
        }

        @media screen and (max-width: 480px) {
            .date-section {
                font-size: 1rem;
                padding: 0.3rem;
            }

            .nav-button {
                width: 1.8rem;
                height: 1.8rem;
                font-size: 1.1rem;
            }

            .datetime-container {
                max-width: 200px;
                padding: 0.3rem;
                margin: 0.5rem auto;
            }
        }
*/
        .param-section {
            width: 85%;
            padding: 0.25rem 1rem;
            text-align: center;
        }

        #powerChart,
        #monthlyChart,
        #yearlyChart,
        #totalChart {
            width: 100%;
            max-width: 900px;
            min-height: 250px;
            max-height: 500px;
            height: auto;
            aspect-ratio: 16 / 9;
            margin: 1.5rem auto;
            padding: 1rem;
            border: 1px solid #aaa;
            border-radius: 12px;
            background-color: #e6f0ff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            box-sizing: border-box;
        }

        #powerChart canvas,
        #monthlyChart canvas,
        #yearlyChart canvas,
        #totalChart canvas {
            width: 100% !important;
            height: 100% !important;
        }

        @media screen and (max-width: 768px) {
            #powerChart,
            #monthlyChart,
            #yearlyChart,
            #totalChart {
                aspect-ratio: 3 / 2;
                padding: 0.75rem;
                margin: 0.5rem auto;
                min-height: 200px;
                max-height: 400px;
            }
        }

        @media screen and (max-width: 480px) {
            #powerChart,
            #monthlyChart,
            #yearlyChart,
            #totalChart {
                aspect-ratio: 16 / 9;
                padding: 0.5rem;
                margin: 0.75rem auto;
                min-height: 180px;
                max-height: 350px;
            }
        }

        input[type="date"] {
            font-size: 1.2rem;
            padding: 0.5rem;
            margin: 0;
            display: block;
            background: transparent;
            border: none;
            color: white;
            text-shadow: 0 0 4px rgba(0, 0, 0, 0.8);
        }

        .graph-title {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .fault-alert {
            color: red;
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

        .param-display {
            font-size: 1rem;
            line-height: 1.5;
            padding: 1rem;
            background-color: #e6f0ff;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
            color: #333;
            margin: 0.5rem auto;
            word-wrap: break-word;
            text-align: left;
            width: 100%;
            max-width: 900px;
            height: auto;
        }
    </style>
</head>
<body>
    <div class="header" onclick="fetchData()">
        <div id="systemStatusMessage" style="position: absolute; bottom: 4px; left: 12px; font-weight: bold; font-size: 0.95rem; color: white; background: rgba(0,0,0,0.5); padding: 2px 6px; border-radius: 4px;">
            <!-- Status will be injected here -->
        </div>
        <div class="customer" id="customerName">
            <?php echo htmlspecialchars($_SESSION["username"]); ?>
        </div>
        <div class="serial-number" id="serialNumber">
            <?php echo htmlspecialchars($_SESSION["serial"]); ?>
        </div>
        <div class="datetime" id="lastUpdate">08/05/25 18:42:54</div>
    </div>

    <div class="scroll-container">
        <div class="main">
            <div class="status-container">
                <div class="circle" id="powerCircle" style="--percent: 0;">
                    0%
                </div>
                <div class="info-box">
                    <div class="label-group">
                        <div class="label-small">Production</div>
                        <div class="label-small">Power</div>
                        <div class="value-big" id="powerWatts">0 W</div>
                    </div>
                    <div class="label-group">
                        <div class="label-small">Capacity</div>
                        <div class="value-medium" id="capacity">0 KW</div>
                    </div>
                </div>
            </div>

            <div class="datetime-container">
                <button class="nav-button" onclick="changeDate(-1)">◀</button>
                
                <div class="date-section">
                <input type="date" id="datePicker" >
                </div>
                
                <button class="nav-button" onclick="changeDate(1)">▶</button>
            </div>

            <div class="graph-section">
                <h2 class="graph-title">Daily Production <span id="selectedDateKwh" style="font-size: 1.5rem; font-weight: bold; color: #444; margin-left: 1rem;"></span></h2>
                <canvas id="powerChart" height="200" width="300"></canvas>

                <h2 class="graph-title">Monthly Production <span id="selectedMonthKwh" style="font-size: 1.5rem; font-weight: bold; color: #444; margin-left: 1rem;"></span></h2>
                <canvas id="monthlyChart" height="200" width="300"></canvas>

                <h2 class="graph-title">Yearly Production <span id="selectedYearKwh" style="font-size: 1.5rem; font-weight: bold; color: #444; margin-left: 1rem;"></span></h2>
                <canvas id="yearlyChart" height="200" width="300"></canvas>

                <h2 class="graph-title">Total Production <span id="totalKwhdisp" style="font-size: 1.5rem; font-weight: bold; color: #444; margin-left: 1rem;"></span></h2>
                <canvas id="totalChart" height="200" width="300"></canvas>

                <div class="param-section" id="systemStatus">
                    <h2 class="graph-title">System Parameters</h2>
                    <div id="paramDisplay" class="param-display"></div>
                </div>

                <div style="text-align: center; margin: 0rem 0;">
                    <button onclick="history.back()" style="padding: 0.6rem 1.2rem; font-size: 1rem; border-radius: 8px; background-color: #007bff; color: white; border: none;">
                        ⬅ Back
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let totalKwhdisp = "0";
        function lockOrientation() {
            if (screen.orientation && screen.orientation.lock) {
                screen.orientation.lock('portrait').catch(error => {
                    console.log('Orientation lock failed: ', error);
                });
            }
        }

        window.addEventListener('load', lockOrientation);
        window.addEventListener('orientationchange', lockOrientation);

        async function fetchData() {
            try {
                const response = await fetch('http://34.195.239.143/get_live_inverter_data.php?serial=<?php echo htmlspecialchars($_SESSION["serial"] ?? "0"); ?>');
                const result = await response.json();
                const data = result.data[0];

                document.getElementById("customerName").innerText = data.Customer;
                document.getElementById("lastUpdate").innerText = `${data.Date} ${data.Time}`;

                const power = parseFloat(data.P);
                const modelKW = parseFloat(data.model || "5");
                const percentage = modelKW > 0 ? (100 * power) / (modelKW * 1000) : 0;

                document.getElementById("powerCircle").style.setProperty('--percent', percentage);
                document.getElementById("powerCircle").innerText = `${Math.round(percentage)}%`;
                document.getElementById("powerWatts").innerText = `${power} W`;
                document.getElementById("capacity").innerText = `${modelKW} KW`;

                document.getElementById("totalKwhdisp").innerText = `${data.Total} kWh`;

                setDatePickerToToday();
                loadGraphData();
                loadMonthlyChartData();
                loadYearlyChartData();
                loadTotalChartData();

                const faultMap = {
                    1: {
                        message: "Communication error with display processor",
                        action: "Wait for the system to restart automatically. If persistent, consult an electrician to check the mains supply."
                    },
                    2: {
                        message: "Grid voltage spike detected",
                        action: "Wait for the system to restart. If frequent, contact an electrician to inspect the grid connection."
                    },
                    3: {
                        message: "Grid under-voltage condition",
                        action: "Wait for the system to restart. If the issue repeats, consult an electrician to check grid conditions."
                    },
                    4: {
                        message: "Grid over-voltage condition",
                        action: "Wait for the system to restart. If the issue repeats, consult an electrician to check grid conditions."
                    },
                    5: {
                        message: "Over-temperature warning",
                        action: "Ensure the inverter is well-ventilated and free of dust. Allow it to cool, then restart. If unresolved, contact customer care."
                    },
                    6: {
                        message: "Panel voltage too high",
                        action: "This can occur during early morning, late evening, or cloudy weather. If it persists during peak sunlight hours, check PV connections or consult your installer."
                    },
                    7: {
                        message: "Panel voltage too low",
                        action: "System will restart after some time. If the fault persists, check PV connections or contact your installer."
                    },
                    8: {
                        message: "Grid power failure",
                        action: "Wait for the grid power to return. If recurring, contact customer care for inspection."
                    },
                    9: {
                        message: "Grid frequency out of upper limit",
                        action: "Wait for the grid frequency to return to normal. If ongoing, contact your utility provider."
                    },
                    11: {
                        message: "DC bus voltage too high",
                        action: "Wait for the system to restart. If persistent, consult an electrician to check grid conditions."
                    },
                    12: {
                        message: "Grid current spike detected",
                        action: "Wait for the system to restart. If recurring, contact customer care for inspection."
                    },
                    14: {
                        message: "Panel current too high",
                        action: "Verify PV array output, consult your installer if necessary."
                    },
                    15: {
                        message: "Panel leakage detected",
                        action: "Power the inverter off and inspect PV wiring for damage or water ingress. Contact your installer for support."
                    },
                    16: {
                        message: "Earth leakage detected",
                        action: "System will restart after 30 minutes. If the fault recurs, check grounding and contact customer care."
                    },
                    17: {
                        message: "DC injection into grid detected",
                        action: "Wait for the system to restart. If frequent, contact customer care for further diagnostics."
                    },
                    18: {
                        message: "Communication error with slave processor",
                        action: "Contact customer care immediately for technical support or repair."
                    },
                    20: {
                        message: "Critical DC bus overvoltage",
                        action: "Contact customer care immediately for technical support or repair."
                    }
                };

                const faultCode = parseInt(data.Fault);
                let faultMessage = "No Fault";
                let faultClass = "";

                if (faultMap[faultCode]) {
                    faultMessage = faultMap[faultCode].message;
                    faultClass = "fault-alert blink";
                }

                const paramHTML = `
                    <b>Grid Voltage:</b> ${data.Va} V<br>
                    <b>Grid Current:</b> ${data.Ia} A<br>
                    <b>Panel Voltage:</b> ${data.Vp} V<br>
                    <b>Panel Current:</b> ${data.Ip} A<br>
                    <b>Grid Frequency:</b> ${data.f} Hz<br>
                    <b>Cabin Temperature:</b> ${data.T} °C<br>
                    <b class="${faultClass}">Fault:</b> <span class="${faultClass}">${faultMessage}</span><br>
                    ${faultMap[faultCode] ? `<b>Action:</b> <span>${faultMap[faultCode].action}</span>` : ""}
                `;

                document.getElementById("paramDisplay").innerHTML = paramHTML;
                document.getElementById("lastUpdate").innerText = `${data.Date} ${data.Time}`;

                const [year, month, day] = data.Date.split("-").map(Number);
                const [hour, minute, second] = data.Time.split(":").map(Number);
                const dataTimestamp = new Date(year, month - 1, day, hour, minute, second);

                const now = new Date();
                const diffMs = now - dataTimestamp;
                const diffMinutes = diffMs / 1000 / 60;

                const statusMessageEl = document.getElementById("systemStatusMessage");
                if (diffMinutes > 5) {
                    statusMessageEl.innerHTML = '<span style="color: red;">⚠️ OFFLINE</span>';
                } else {
                    statusMessageEl.innerHTML = '<span style="color: #00ff00;">🟢 ONLINE</span>';
                }
            } catch (error) {
                console.error('Error fetching data:', error);
            }
        }

        fetchData();

        function setDatePickerToToday() {
            const today = new Date();
            const yyyy = today.getFullYear();
            const mm = String(today.getMonth() + 1).padStart(2, '0');
            const dd = String(today.getDate()).padStart(2, '0');
            const todayStr = `${yyyy}-${mm}-${dd}`;
            document.getElementById('datePicker').value = todayStr;
        }

        function changeDate(days) {
            const datePicker = document.getElementById('datePicker');
            const currentDate = new Date(datePicker.value);
            if (isNaN(currentDate)) return;
            currentDate.setDate(currentDate.getDate() + days);
            datePicker.value = currentDate.toISOString().split('T')[0];
            loadGraphData();
            loadMonthlyChartData();
            loadYearlyChartData();
            loadTotalChartData();
        }

        window.addEventListener('load', () => {
            setDatePickerToToday();
            loadGraphData();
            loadMonthlyChartData();
            loadYearlyChartData();
            loadTotalChartData();
        });

        let dailyChart;
        async function loadGraphData() {
          const dateInput = document.getElementById('datePicker').value;
          if (!dateInput) return;
    
          const dateParts = dateInput.split("-");
          const formattedDate = `${dateParts[2]}${dateParts[1]}${dateParts[0].slice(2)}`;
    
          const serial = '<?php echo $_SESSION["serial"]; ?>';
          const key = `${serial}_${formattedDate}`;
    
          try {
            const response = await fetch(`http://34.195.239.143/get_graph_data_day.php?id=${key}`);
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
                pointRadius: 0,
                pointHitRadius: 5
              }]
            };
    
    
            const options = {
              scales: {
                x: {
                  title: {
                    display: true,
                    text: 'Time',
                    font: {
                      size: 14,
                      weight: 'bold'
                    },
                    rotation: 0
                  },
                  grid: {
                    display: true,
                    drawOnChartArea: false
                  },
                  ticks: {
                    // Show labels every 2 hours (12 * 5-minute intervals = 12)
                    callback: function (value, index) {
                      return index % 12 === 0 ? this.getLabelForValue(value) : '';
                    },
                    maxRotation: 0,
                    minRotation: 0
                  }
                },
                y: {
                  title: {
                    display: true,
                    text: 'kW',
                    //align: 'start',
                    padding: { top: 0 },
                    font: {
                      size: 14,
                      weight: 'bold'
                    },
                    rotation: 0
                  },
                  ticks: {
                    callback: function (value, index, values) {
                      return (value / 1000).toFixed(1); // Convert to kW with 1 decimal
                    }
                  },
                  min: 0,
                  grid: {
                    display: true,
                    drawOnChartArea: false
                  }
                }
              },
              plugins: {
                tooltip: {
                  callbacks: {
                    label: function (context) {
                      return `${context.parsed.y}W`;
                    }
                  }
                }
              }
            };
    
            if (dailyChart) dailyChart.destroy();
            const ctx = document.getElementById('powerChart').getContext('2d');
    
            dailyChart = new Chart(ctx, {
              type: 'line',
              data: data,
              options: options,
            });
    
          } catch (error) {
            console.error('Failed to load graph data:', error);
          }
        }

        let monthlyChart;
        async function loadMonthlyChartData() {
          const dateInput = document.getElementById('datePicker').value;
          if (!dateInput) return;
    
          const dateParts = dateInput.split("-");
          const day = parseInt(dateParts[2], 10); // DD (e.g., 15)
          const month = dateParts[1];  // MM
          const year = dateParts[0].slice(2); // YY
          
          const serial = '<?php echo $_SESSION["serial"]; ?>';
          const key = `${serial}_${month}${year}`;
          
    
          try {
            const response = await fetch(`http://34.195.239.143/get_graph_data_month.php?id=${key}`);
            const result = await response.json();  // expected to be an array of 31 values
    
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
              scales: {
                y: {
                  beginAtZero: true,
                  title: {
                    display: true,
                    text: 'kWh',
                    font: {
                      size: 14,
                      weight: 'bold'
                    }
                  },
    
                  grid: {
                    display: true,
                    drawOnChartArea: false
                  }
                },
                x: {
                  title: {
                    display: true,
                    text: 'Day of Month',
                    font: {
                      size: 14,
                      weight: 'bold'
                    }
                  },
    
                  grid: {
                    display: true,
                    drawOnChartArea: false
                  },
    
                  ticks: {
                    callback: function (value, index) {
                      return index % 10 === 0 ? this.getLabelForValue(value) : '';
                    },
                    maxRotation: 0,
                    minRotation: 0,
                    min: 0
    
                  }
                }
              }
            };
    
            if (monthlyChart) monthlyChart.destroy();
    
            const ctx = document.getElementById('monthlyChart').getContext('2d');
    
            monthlyChart = new Chart(ctx, {
              type: 'bar',
              data: data,
              options: options
            });
            
            //==================================================================
            const dayIndex = day - 1; // Convert to 0-based index
            const dailyKwh = result[dayIndex] || 0; // Fallback to 0 if undefined
            document.getElementById('selectedDateKwh').innerText = `${dailyKwh} kWh`;
            //==================================================================
    
          } catch (error) {
            console.error('Failed to load monthly chart data:', error);
          }
        }
//=========================================================================
        let yearlyChart;
        //=========================================================================
        async function loadYearlyChartData() {
          const dateInput = document.getElementById('datePicker').value;
          if (!dateInput) return;
    
          const dateParts = dateInput.split("-");
          const day = parseInt(dateParts[2], 10); // DD (e.g., 15)
          const month = dateParts[1];  // MM
          const year = dateParts[0].slice(2); // YY
          
          //const year = dateInput.split("-")[0].slice(2);  // "2025" → "25"
          const serial = '<?php echo $_SESSION["serial"]; ?>';
          const key = `${serial}_${year}`;
    
          try {
            const response = await fetch(`http://34.195.239.143/get_graph_data_year.php?id=${key}`);
            const result = await response.json();  // Expected: array of 12 values
    
            const labels = [
              'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun',
              'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'
            ];
    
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
              scales: {
                y: {
                  beginAtZero: true,
                  title: {
                    display: true,
                    text: 'kWh',
                    font: { size: 14, weight: 'bold' }
                  },
                  grid: { display: true, drawOnChartArea: false }
                },
                x: {
                  title: {
                    display: true,
                    text: 'Month',
                    font: { size: 14, weight: 'bold' }
                  },
                  grid: { display: true, drawOnChartArea: false },
                  ticks: {
                    maxRotation: 0,
                    minRotation: 0
                  }
                }
              }
            };
    
            if (yearlyChart) yearlyChart.destroy();
            const ctx = document.getElementById('yearlyChart').getContext('2d');
            yearlyChart = new Chart(ctx, {
              type: 'bar',
              data: data,
              options: options
            });
    
            //==================================================================
            const monthIndex = month - 1; // Convert to 0-based index
            const monthlyKwh = result[monthIndex] || 0; // Fallback to 0 if undefined
            document.getElementById('selectedMonthKwh').innerText = `${monthlyKwh} kWh`;
            //==================================================================
            
          } catch (error) {
            console.error('Failed to load yearly chart data:', error);
          }
        }
    
    //======================================================================
        let totalChart;
        //=========================================================================
        async function loadTotalChartData() {
          const dateInput = document.getElementById('datePicker').value;
          if (!dateInput) return;
    
          const dateParts = dateInput.split("-");
          const day = parseInt(dateParts[2], 10); // DD (e.g., 15)
          const month = dateParts[1];  // MM
          const year = dateParts[0].slice(2); // YY
          
          const selectedYear = parseInt(dateInput.split("-")[0]); // yyyy
          const serial = '<?php echo $_SESSION["serial"]; ?>';
    
          try {
            const response = await fetch(`http://34.195.239.143/get_graph_data_total.php?id=${serial}`);
            const result = await response.json(); // Full array: 51 years from 2025 to 2075
    
            const baseYear = 2015;
            const startYear = Math.max(baseYear, selectedYear - 4);
            const endYear = Math.min(baseYear + 50, selectedYear);  // Always 5 years ending at selectedYear
    
            const offsetStart = startYear - baseYear;
            const offsetEnd = endYear - baseYear + 1;
    
            const slicedData = result.slice(offsetStart, offsetEnd);
            const slicedLabels = Array.from({ length: offsetEnd - offsetStart }, (_, i) => (startYear + i).toString());
    
            const data = {
              labels: slicedLabels,
              datasets: [{
                label: 'Yearly Total kWh',
                data: slicedData,
                backgroundColor: 'rgba(0, 200, 83, 0.6)',
                borderColor: 'green',
                borderWidth: 1
              }]
            };
    
            const options = {
              scales: {
                y: {
                  beginAtZero: true,
                  title: {
                    display: true,
                    text: 'kWh',
                    font: { size: 14, weight: 'bold' }
                  },
                  grid: {
                    display: true,
                    drawOnChartArea: false
                  }
                },
                x: {
                  title: {
                    display: true,
                    text: 'Year',
                    font: { size: 14, weight: 'bold' }
                  },
                  ticks: {
                    maxRotation: 0,
                    minRotation: 0
                  },
                  grid: {
                    display: true,
                    drawOnChartArea: false
                  }
                }
              }
            };
    
            if (totalChart) totalChart.destroy();
            const ctx = document.getElementById('totalChart').getContext('2d');
            totalChart = new Chart(ctx, {
              type: 'bar',
              data,
              options
            });
    
            //==================================================================
            const yearIndex = year - 15; // Convert to 0-based index
            const yearlyKwh = result[yearIndex] || 0; // Fallback to 0 if undefined
            document.getElementById('selectedYearKwh').innerText = `${yearlyKwh} kWh`;
            //==================================================================
    
          } catch (err) {
            console.error("Error loading total production chart:", err);
          }
        }
            
        
    </script>
</body>
</html>