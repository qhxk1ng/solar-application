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
    <title>Manufacturer Dashboard</title>
    <!-- jsPDF + autoTable -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.29/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root {
            --primary-color: #0A1E3D;
            --accent-color: #00C2FF;
            --card-color: #1A2D4D;
            --text-color: #FFFFFF;
            --offline-color: #E53E3E;
            --online-color: #38A169;
            --fault-color: #DD6B20;
            --light-gray: #F7FAFC;
        }
        
        body {
            background: #0a0e1a;
            color: var(--text-color);
            min-height: 100vh;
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
        /* Video Background */
        .video-bg{
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            overflow: hidden;
        }
        .video-bg video{
            position: absolute;
            top: 50%;
            left: 50%;
            min-width: 100%;
            min-height: 100%;
            width: auto;
            height: auto;
            transform: translate(-50%, -50%);
            object-fit: cover;
            opacity: 0.3;
        }
        
        .sidebar {
            background: rgba(26,45,77,0.4);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            min-height: 100vh;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        }
        
        .nav-link {
            color: var(--text-color);
            margin-bottom: 5px;
        }
        
        .nav-link:hover, .nav-link.active {
            background: rgba(0,194,255,0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(0,194,255,0.4);
            color: var(--text-color);
            border-radius: 8px;
        }
        
        .card {
            background: rgba(26,45,77,0.4);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        }
        
        .table-dark {
            background: rgba(26,45,77,0.4);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.8rem;
        }
        
        .status-online {
            background: rgba(72,187,120,0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(72,187,120,0.4);
            color: #48bb78;
            text-shadow: 0 0 10px rgba(72,187,120,0.5);
        }
        
        .status-offline {
            background: rgba(252,129,129,0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(252,129,129,0.4);
            color: #fc8181;
            text-shadow: 0 0 10px rgba(252,129,129,0.5);
        }
        
        .fault-alert {
            color: var(--fault-color);
            font-weight: bold;
        }
        
        .blink {
            animation: blink-animation 1s steps(2, start) infinite;
        }
        
        @keyframes blink-animation {
            to { visibility: hidden; }
        }
        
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
            box-shadow: 0 8px 32px rgba(0,194,255,0.1);
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
            color: #00C2FF;
        }
        
        .table-container {
            background: rgba(26,45,77,0.4);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
            margin-bottom: 24px;
            overflow-x: auto;
        }
        
        .dealer-code {
            color: var(--accent-color);
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
        }
        
        .dealer-code:hover {
            text-decoration: underline;
        }
        
        .btn {
            display: inline-block;
            padding: 8px 16px;
            background-color: var(--accent-color);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .btn:hover {
            background-color: #0099cc;
        }
        
        .btn-export {
            background-color: #38A169;
        }
        
        .btn-export:hover {
            background-color: #2F855A;
        }
        
        .btn-back {
            background-color: #718096;
        }
        
        .btn-back:hover {
            background-color: #5A6C7D;
        }
        
        input[type="text"], input[type="email"] {
            padding: 8px 12px;
            border: 1px solid var(--card-color);
            border-radius: 6px;
            width: 100%;
            background-color: var(--primary-color);
            color: var(--text-color);
        }
        
        .action-buttons {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-bottom: 24px;
        }
        
        .mobile-menu-btn {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            background: var(--accent-color);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 10px;
            z-index: 1000;
        }
        
        @media (max-width: 991px) {
            .mobile-menu-btn {
                display: block;
            }
            
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                height: 100vh;
                z-index: 999;
                transform: translateX(-100%);
                transition: transform 0.3s ease;
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                padding: 80px 24px 24px;
            }
        }
        
        .total-row {
            background-color: rgba(0, 194, 255, 0.1);
            font-weight: 600;
        }
    </style>
</head>
<body>
    <!-- Video Background -->
    <div class="video-bg">
        <video autoplay muted loop playsinline preload="auto" onloadeddata="this.play()" onended="this.play()">
            <source src="1851190-uhd_3840_2160_25fps.mp4" type="video/mp4">
            Your browser does not support the video tag.
        </video>
    </div>
    <button class="mobile-menu-btn" id="menuToggle">
        <i class="bi bi-list"></i>
    </button>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar" id="sidebar">
                <div class="position-sticky pt-3">
                    <div class="sidebar-header text-center mb-4">
                        <h4>Manufacturer</h4>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a href="#" class="nav-link active" onclick="showTab('overview')">
                                <i class="bi bi-speedometer2 me-2"></i> Dealer Overview
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" onclick="showTab('details')">
                                <i class="bi bi-pencil-square me-2"></i> Installer Profile Editor
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="settings_all.php" class="nav-link">
                                <i class="bi bi-person-gear me-2"></i> User Profile Editor
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="logout.php" class="nav-link">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="header">
                    <h1>Manufacturer Dashboard</h1>
                    <p>Index Informatics</p>
                </div>
                
                <!-- Dealer / Installer Overview -->
                <div id="overview" class="table-container">
                    <div id="loadingIndicator" style="text-align:center;padding:40px;display:block;">
                        <div style="font-size:3rem;margin-bottom:16px;">⏳</div>
                        <div style="font-size:1.2rem;color:var(--accent-color);">Loading installer data...</div>
                        <div style="font-size:0.9rem;color:var(--dark-gray);margin-top:8px;">This may take a moment</div>
                    </div>
                    <table class="table table-dark table-hover" id="dealerTable" style="display:none;">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Installer Code</th>
                                <th># Inverters</th>
                                <th>Capacity (KW)</th>
                                <th>Faulty</th>
                                <th>Normal</th>
                                <th>Offline</th>
                                <th>Today (kWh)</th>
                                <th>Total (kWh)</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                    <div style="text-align: center; margin-top: 24px;">
                        <button class="btn btn-back" onclick="window.location.href='login_new.php'">Back</button>
                    </div>
                </div>
                
                <!-- Installer Profile Editor -->
                <div id="details" class="table-container" style="display: none;">
                    <div class="action-buttons">
                        <button class="btn btn-export" onclick="exportDealerProfilePDF()">Export PDF</button>
                        <button class="btn" onclick="showCreateDealerModal()">Create Installer</button>
                    </div>

                    <table class="table table-dark table-hover" id="dealerDataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Installer Code</th>
                                <th>Phone</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Password</th>
                                <th>Captcha</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="dealerDataBody"></tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile menu toggle
        const menuToggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        menuToggle.addEventListener('click', () => { sidebar.classList.toggle('open'); });

        const dealerStatsCache = {};

        let dealerDataLoaded = false;

        function showTab(tabId) {
            document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
            document.querySelector(`.nav-link[onclick="showTab('${tabId}')"]`).classList.add('active');
            document.querySelectorAll('.table-container').forEach(tab => { tab.style.display = 'none'; });
            document.getElementById(tabId).style.display = 'block';
            
            // Lazy load dealer data table when switching to details tab
            if (tabId === 'details' && !dealerDataLoaded) {
                loadDealerDataTable();
                dealerDataLoaded = true;
            }
        }

        // ===== helpers (no UI changes) =====
        const parseNum = v => { const n = Number(v); return Number.isFinite(n) ? n : 0; };
        const pick = (o, keys) => { for (const k of keys) { const v = o?.[k]; if (v !== undefined && String(v).trim() !== '') return v; } return ''; };
        const getRawPhone = e => pick(e, ['phone','Phone','mobile','Mobile','phoneno','phoneNo']);
        const normalizePhone = p => {
            const d = String(p || '').replace(/\D/g, '');
            return d.length >= 10 ? d.slice(-10) : d;
        };

        // ---- performance utils ----
        const appuserCache = new Map();   // dealer_code -> {status,data}
        const phoneCache   = new Map();   // rawPhone -> {status,data}
        const DEFAULT_TIMEOUT = 15000;

        async function fetchJSON(url, timeoutMs = DEFAULT_TIMEOUT) {
            const ctrl = new AbortController();
            const to = setTimeout(() => ctrl.abort(), timeoutMs);
            try {
                const r = await fetch(url, { signal: ctrl.signal });
                return await r.json();
            } finally {
                clearTimeout(to);
            }
        }

        async function runWithConcurrency(items, limit, taskFn) {
            const results = new Array(items.length);
            let idx = 0;
            const workers = new Array(Math.min(limit, items.length)).fill(0).map(async () => {
                while (idx < items.length) {
                    const cur = idx++;
                    results[cur] = await taskFn(items[cur], cur);
                }
            });
            await Promise.all(workers);
            return results;
        }

        async function loadDealerData() {
            try {
                const dealerRes = await fetch("get_dealer_data.php");
                const dealerList = await dealerRes.json();

                const dealers = {};
                const totals = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };
                const now = new Date();

                // process a single dealer (keeps exact logic, just faster & cached)
                async function processDealer(dealer) {
                    const code = dealer.dealer_code;
                    // 1) appuser (cached)
                    let result = appuserCache.get(code);
                    if (!result) {
                        result = await fetchJSON(`get_customer_data.php?appuser=${encodeURIComponent(code)}`);
                        appuserCache.set(code, result);
                    }
                    if (result.status !== "success" || !Array.isArray(result.data)) return [code, null];

                    // 2) collect raw phones per normalized number
                    const phoneGroups = {};
                    for (const entry of result.data) {
                        const raw = getRawPhone(entry);
                        const key = normalizePhone(raw) || '(missing)';
                        if (!phoneGroups[key]) phoneGroups[key] = new Set();
                        if (raw) phoneGroups[key].add(raw);
                    }

                    // 3) phone API per raw (cached) with per-dealer concurrency
                    const bySerial = new Map();
                    const rawPhones = [...new Set(Object.values(phoneGroups).flatMap(set => [...set]))];

                    await runWithConcurrency(rawPhones, 15, async (raw) => {
                        try {
                            let pj = phoneCache.get(raw);
                            if (!pj) {
                                pj = await fetchJSON(`get_customer_data.php?phone=${encodeURIComponent(raw)}`);
                                phoneCache.set(raw, pj);
                            }
                            if (pj?.status === 'success' && Array.isArray(pj.data)) {
                                pj.data.forEach(rec => {
                                    const serial = String(pick(rec, ['serial','Serial']) || '');
                                    if (serial && !bySerial.has(serial)) bySerial.set(serial, rec);
                                });
                            }
                        } catch(_) {}
                    });

                    // 4) compute stats from merged unique serials
                    const stats = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };
                    for (const rec of bySerial.values()) {
                        const capacity = parseNum(pick(rec, ['model','Model','capacity','Capacity']));
                        const today    = parseNum(pick(rec, ['Today','today']));
                        const total    = parseNum(pick(rec, ['Total','total']));
                        const fault    = String(pick(rec, ['Fault','fault']) || '');
                        const lu = pick(rec, ['last_update', 'lastupdate', 'Last_Update', 'updated_at']);
                        let dtObj = null;
                        if (lu) {
                            const parsedLu = new Date(String(lu).replace(' ', 'T'));
                            if (!isNaN(parsedLu.getTime())) dtObj = parsedLu;
                        }
                        if (!dtObj) {
                            const dVal = pick(rec, ['Date', 'date']);
                            const tVal = pick(rec, ['Time', 'time']) || '00:00:00';
                            if (dVal) {
                                let yyyy, mm, dd;
                                if (String(dVal).includes('/')) {
                                    const parts = String(dVal).split('/');
                                    if (parts[0].length === 4) { yyyy = parts[0]; mm = parts[1]; dd = parts[2]; }
                                    else { dd = parts[0]; mm = parts[1]; yyyy = parts[2]; }
                                } else if (String(dVal).includes('-')) {
                                    const parts = String(dVal).split('-');
                                    if (parts[0].length === 4) { yyyy = parts[0]; mm = parts[1]; dd = parts[2]; }
                                    else { dd = parts[0]; mm = parts[1]; yyyy = parts[2]; }
                                }
                                if (yyyy && yyyy.length === 2) yyyy = '20' + yyyy;
                                if (yyyy && mm && dd) {
                                    dtObj = new Date(`${yyyy}-${String(mm).padStart(2,'0')}-${String(dd).padStart(2,'0')}T${tVal}`);
                                }
                            }
                        }
                        const isOffline = dtObj && !isNaN(dtObj.getTime()) ? (Math.abs((now - dtObj.getTime()) / 60000) > 15) : false;

                        stats.count   += 1;
                        stats.capacity += capacity;
                        stats.today   += today;
                        stats.total   += total;
                        if (fault && fault !== '0') stats.faults += 1;
                        if (isOffline) stats.offline += 1;
                    }

                    return [code, stats];
                }

                // Run all dealers with optimized concurrency limit
                const CONCURRENCY = 10;
                const pairs = await runWithConcurrency(dealerList, CONCURRENCY, processDealer);

                // Aggregate + cache
                for (const [code, stats] of pairs) {
                    if (!stats) continue;
                    dealers[code] = stats;
                    dealerStatsCache[code] = stats;

                    totals.count   += stats.count;
                    totals.capacity += stats.capacity;
                    totals.faults  += stats.faults;
                    totals.offline += stats.offline;
                    totals.today   += stats.today;
                    totals.total   += stats.total;
                }

                // Hide loading indicator and show table
                document.getElementById('loadingIndicator').style.display = 'none';
                document.getElementById('dealerTable').style.display = 'table';

                // Render table (unchanged)
                const tableBody = document.querySelector("#dealerTable tbody");
                tableBody.innerHTML = "";
                let rowNo = 1;

                for (const [dealerCode, stats] of Object.entries(dealers)) {
                    const normal = stats.count - stats.faults;
                    const row = `
                        <tr>
                            <td>${rowNo++}</td>
                            <td><span class="dealer-code" onclick="viewDealer('${dealerCode}')">${dealerCode}</span></td>
                            <td>${stats.count}</td>
                            <td>${stats.capacity.toFixed(2)}</td>
                            <td>${stats.faults}</td>
                            <td>${normal}</td>
                            <td>${stats.offline}</td>
                            <td>${stats.today.toFixed(2)}</td>
                            <td>${stats.total.toFixed(2)}</td>
                        </tr>
                    `;
                    tableBody.insertAdjacentHTML("beforeend", row);
                }

                const totalNormal = totals.count - totals.faults;
                const totalRow = `
                    <tr class="total-row">
                        <td>Total</td>
                        <td>-</td>
                        <td>${totals.count}</td>
                        <td>${totals.capacity.toFixed(2)}</td>
                        <td>${totals.faults}</td>
                        <td>${totalNormal}</td>
                        <td>${totals.offline}</td>
                        <td>${totals.today.toFixed(2)}</td>
                        <td>${totals.total.toFixed(2)}</td>
                    </tr>
                `;
                tableBody.insertAdjacentHTML("beforeend", totalRow);

            } catch (error) {
                console.error("Error loading dealer data:", error);
            }
        }

        function viewDealer(code) {
            window.location.href = `dealer.php?appuser=${encodeURIComponent(code)}`;
        }

        async function loadDealerDataTable() {
            try {
                const response = await fetch('get_dealer_data.php');
                const result = await response.json();

                const tbody = document.getElementById("dealerDataBody");
                tbody.innerHTML = "";

                let rowNo = 1;
                result.forEach(dealer => {
                    const code = dealer.dealer_code || '';
                    const phone = dealer.phone || '';
                    const name = dealer.name || '';
                    const email = dealer.email || '';

                    const row = `
                        <tr id="row_${code}">
                            <td>${rowNo++}</td>
                            <td><strong>${code}</strong></td>
                            <td><input type="text" id="phone_${code}" value="${phone}"></td>
                            <td><input type="text" id="name_${code}" value="${name}"></td>
                            <td><input type="email" id="email_${code}" value="${email}"></td>
                            <td><input type="password" id="password_${code}" placeholder="Leave blank to keep password" style="width:100%;"></td>
                            <td><input type="text" id="captcha_${code}" placeholder="Enter 1234" style="width:100px;"></td>
                            <td>
                                <button class="btn btn-sm" style="background-color:#00c2ff;color:#000;font-weight:bold;margin-right:4px;" onclick="updateDealer('${code}')">Update</button>
                                <button class="btn btn-sm btn-danger" style="font-weight:bold;" onclick="deleteDealerAccount('${code}')">Delete</button>
                            </td>
                        </tr>`;
                    tbody.insertAdjacentHTML("beforeend", row);
                });
            } catch (error) {
                console.error("Error loading dealer data table:", error);
            }
        }

        async function updateDealer(code) {
            try {
                const phone = document.getElementById(`phone_${code}`).value;
                const name = document.getElementById(`name_${code}`).value;
                const password = document.getElementById(`password_${code}`).value;
                const captcha = document.getElementById(`captcha_${code}`).value;

                if (captcha !== '1234') {
                    alert("Invalid captcha. Please enter 1234.");
                    return;
                }

                const response = await fetch('update_dealer_data.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ dealer_code: code, phone, name, password })
                });

                const result = await response.text();
                alert(result);
                document.getElementById(`password_${code}`).value = "";
                document.getElementById(`captcha_${code}`).value = "";
            } catch (error) {
                console.error("Error updating dealer:", error);
                alert("Error updating dealer");
            }
        }

        async function deleteDealerAccount(code) {
            const phone = document.getElementById(`phone_${code}`)?.value || '';
            const confirmDelete = confirm(`Are you sure you want to COMPLETELY DELETE installer account '${code}'? This action cannot be undone.`);
            if (!confirmDelete) return;

            const captcha = prompt("Enter 1234 to confirm deletion:");
            if (captcha !== '1234') {
                alert("Invalid captcha. Account deletion cancelled.");
                return;
            }

            try {
                const response = await fetch('delete_account.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ type: 'installer', dealer_code: code, phone: phone })
                });

                const data = await response.json();
                if (data.status === 'success') {
                    alert(`✓ Installer ${code} has been completely deleted.`);
                    const row = document.getElementById(`row_${code}`);
                    if (row) row.remove();
                } else {
                    alert("Error: " + (data.message || "Failed to delete installer account"));
                }
            } catch (error) {
                console.error("Error deleting installer:", error);
                alert("Error connecting to server to delete account.");
            }
        }

        async function exportDealerProfilePDF() {
            try {
                const { jsPDF } = window.jspdf;
                const doc = new jsPDF();

                const headers = [["No", "Dealer Code", "Phone", "Name", "Email", "Password"]];
                const data = [];

                const rows = document.querySelectorAll("#dealerDataBody tr");
                rows.forEach(row => {
                    const cols = row.querySelectorAll("td");
                    const rowData = [
                        cols[0]?.innerText || '',
                        cols[1]?.innerText || '',
                        cols[2]?.querySelector("input")?.value || '',
                        cols[3]?.querySelector("input")?.value || '',
                        cols[4]?.querySelector("input")?.value || '',
                        cols[5]?.querySelector("input")?.value || ''
                    ];
                    data.push(rowData);
                });

                doc.text("Dealer Profile List", 14, 15);
                doc.autoTable({
                    head: headers,
                    body: data,
                    startY: 20,
                    styles: { fontSize: 10 }
                });

                doc.save("dealer_profile.pdf");
            } catch (error) {
                console.error("Error exporting PDF:", error);
                alert("Error exporting PDF");
            }
        }

        window.onload = async () => {
            // Only load overview tab initially for faster load
            await loadDealerData();
            // Dealer data table will load lazily when user switches to that tab
        }
    </script>
    <script>
    function showCreateDealerModal() {
        const modal = new bootstrap.Modal(document.getElementById('createDealerModal'));
        modal.show();
    }

    // Make sure this runs AFTER DOM is fully loaded
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById("createDealerForm");
        if (!form) { console.error("Error: Form element not found!"); return; }

        form.addEventListener("submit", async function(event) {
            event.preventDefault();
            event.stopImmediatePropagation();

            const dealer_code = document.getElementById("new_dealer_code").value.trim();
            const phone = document.getElementById("new_phone").value.trim();
            const name = document.getElementById("new_name").value.trim();
            const email = document.getElementById("new_email").value.trim();
            const password = document.getElementById("new_password").value.trim();
            const captcha = document.getElementById("new_captcha").value.trim();

            if (captcha !== "1234") { alert("Invalid captcha."); return; }
            if (!dealer_code || !phone || !name || !password) { alert("Please fill all required fields"); return; }

            try {
                const formData = new FormData();
                formData.append('dealer_code', dealer_code);
                formData.append('phone', phone);
                formData.append('name', name);
                formData.append('email', email);
                formData.append('password', password);

                const response = await fetch("create_dealer.php", { method: "POST", body: formData });
                const result = await response.json();

                if (result.success) {
                    alert("Dealer created successfully!");
                    await loadDealerDataTable();
                    const modal = bootstrap.Modal.getInstance(document.getElementById('createDealerModal'));
                    modal.hide();
                    form.reset();
                } else {
                    alert("Error: " + (result.message || "Failed to create dealer"));
                }
            } catch (error) {
                console.error("Error:", error);
                alert("Network error - check console for details");
            }
        });
    });
    </script>
    
    <!-- Create Dealer Modal -->
    <div class="modal fade" id="createDealerModal" tabindex="-1" aria-labelledby="createDealerModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content text-dark">
                <div class="modal-header">
                    <h5 class="modal-title" id="createDealerModalLabel">Create New Dealer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="createDealerForm">
                        <div class="mb-3">
                            <label class="form-label">Dealer Code*</label>
                            <input type="text" class="form-control" id="new_dealer_code" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone*</label>
                            <input type="text" class="form-control" id="new_phone" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Name*</label>
                            <input type="text" class="form-control" id="new_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="new_email">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password*</label>
                            <input type="text" class="form-control" id="new_password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Captcha (Enter 1234)*</label>
                            <input type="text" class="form-control" id="new_captcha" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Create Dealer</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
