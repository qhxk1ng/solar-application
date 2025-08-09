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
            background-color: var(--primary-color);
            color: var(--text-color);
            min-height: 100vh;
        }
        
        .sidebar {
            background-color: var(--card-color);
            min-height: 100vh;
        }
        
        .nav-link {
            color: var(--text-color);
            margin-bottom: 5px;
        }
        
        .nav-link:hover, .nav-link.active {
            background-color: var(--accent-color);
            color: var(--primary-color);
        }
        
        .card {
            background-color: var(--card-color);
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .table-dark {
            background-color: var(--card-color);
        }
        
        .status-badge {
            padding: 5px 10px;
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
            background: var(--accent-color);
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
        
        .table-container {
            background: var(--card-color);
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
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
                                <i class="bi bi-pencil-square me-2"></i> Dealer Profile Editor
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
                
                <!-- Dealer Overview -->
                <div id="overview" class="table-container">
                    <table class="table table-dark table-hover" id="dealerTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Dealer Code</th>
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
                
                <!-- Dealer Profile Editor -->
                <div id="details" class="table-container" style="display: none;">
                    <div class="action-buttons">
                        <button class="btn btn-export" onclick="exportDealerProfilePDF()">Export PDF</button>
                        <button class="btn" onclick="showCreateDealerModal()">Create Dealer</button>
                    </div>

                    <table class="table table-dark table-hover" id="dealerDataTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Dealer Code</th>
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
        
        menuToggle.addEventListener('click', () => {
            sidebar.classList.toggle('open');
        });

        const dealerStatsCache = {};

        function showTab(tabId) {
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            document.querySelector(`.nav-link[onclick="showTab('${tabId}')"]`).classList.add('active');
            
            document.querySelectorAll('.table-container').forEach(tab => {
                tab.style.display = 'none';
            });
            document.getElementById(tabId).style.display = 'block';
        }

        async function loadDealerData() {
            try {
                const dealerRes = await fetch("get_dealer_data.php");
                const dealerList = await dealerRes.json();

                const dealers = {};
                const totals = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };
                const now = new Date();

                for (const dealer of dealerList) {
                    const code = dealer.dealer_code;
                    const res = await fetch(`get_customer_data.php?appuser=${code}`);
                    const result = await res.json();
                    if (result.status !== "success") continue;

                    if (!dealers[code]) {
                        dealers[code] = { count: 0, capacity: 0, faults: 0, offline: 0, today: 0, total: 0 };
                    }

                    result.data.forEach(entry => {
                        const stats = dealers[code];

                        stats.count++;
                        stats.capacity += parseFloat(entry.model) || 0;
                        stats.today += parseFloat(entry.Today) || 0;
                        stats.total += parseFloat(entry.Total) || 0;

                        totals.count++;
                        totals.capacity += parseFloat(entry.model) || 0;
                        totals.today += parseFloat(entry.Today) || 0;
                        totals.total += parseFloat(entry.Total) || 0;

                        if (parseInt(entry.Fault) !== 0) {
                            stats.faults++;
                            totals.faults++;
                        }

                        const dataDate = new Date(entry.Date + 'T' + entry.Time);
                        const diffMins = (now - dataDate) / 1000 / 60;
                        if (diffMins > 5) {
                            stats.offline++;
                            totals.offline++;
                        }
                    });
                }

                const tableBody = document.querySelector("#dealerTable tbody");
                tableBody.innerHTML = "";
                let rowNo = 1;

                for (const [dealer, stats] of Object.entries(dealers)) {
                    dealerStatsCache[dealer] = stats;
                    const normal = stats.count - stats.faults;
                    const row = `
                        <tr>
                            <td>${rowNo++}</td>
                            <td><span class="dealer-code" onclick="viewDealer('${dealer}')">${dealer}</span></td>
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
                    const password = dealer.password || '';

                    const row = `
                        <tr>
                            <td>${rowNo++}</td>
                            <td>${code}</td>
                            <td><input type="text" id="phone_${code}" value="${phone}"></td>
                            <td><input type="text" id="name_${code}" value="${name}"></td>
                            <td><input type="email" id="email_${code}" value="${email}"></td>
                            <td><input type="text" id="password_${code}" value="${password}"></td>
                            <td><input type="text" id="captcha_${code}" placeholder="Enter 1234"></td>
                            <td><button class="btn" onclick="updateDealer('${code}')">Update</button></td>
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
                const email = document.getElementById(`email_${code}`).value;
                const password = document.getElementById(`password_${code}`).value;
                const captcha = document.getElementById(`captcha_${code}`).value;

                if (captcha !== '1234') {
                    alert("Invalid captcha");
                    return;
                }

                const formData = new FormData();
                formData.append('dealer_code', code);
                formData.append('phone', phone);
                formData.append('name', name);
                formData.append('email', email);
                formData.append('password', password);

                const response = await fetch('update_dealer_data.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();
                
                if (result.success) {
                    alert(result.message);
                    await loadDealerDataTable();
                } else {
                    alert(`Error: ${result.message}`);
                }
            } catch (error) {
                console.error("Error updating dealer:", error);
                alert("Error updating dealer");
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
            await loadDealerData();
            await loadDealerDataTable();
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
    
    if (!form) {
        console.error("Error: Form element not found!");
        return;
    }

    form.addEventListener("submit", async function(event) {
        event.preventDefault();
        event.stopImmediatePropagation();
        console.log("Form submission started");

        // Get form values
        const dealer_code = document.getElementById("new_dealer_code").value.trim();
        const phone = document.getElementById("new_phone").value.trim();
        const name = document.getElementById("new_name").value.trim();
        const email = document.getElementById("new_email").value.trim();
        const password = document.getElementById("new_password").value.trim();
        const captcha = document.getElementById("new_captcha").value.trim();

        // Validate captcha
        if (captcha !== "1234") {
            alert("Invalid captcha.");
            return;
        }

        // Validate required fields
        if (!dealer_code || !phone || !name || !password) {
            alert("Please fill all required fields");
            return;
        }

        try {
            const formData = new FormData();
            formData.append('dealer_code', dealer_code);
            formData.append('phone', phone);
            formData.append('name', name);
            formData.append('email', email);
            formData.append('password', password);

            console.log("Sending data to server...");
            const response = await fetch("create_dealer.php", {
                method: "POST",
                body: formData
            });

            console.log("Response status:", response.status);
            const result = await response.json();
            console.log("Server response:", result);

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