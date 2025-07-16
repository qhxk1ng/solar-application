<?php
session_start();
if (!isset($_SESSION["username"])) {
    header("Location: login.html");
    exit();
}

// Check if user is manufacturer/admin
if ($_SESSION["user_type"] !== "manufacturer") {
    header("Location: unauthorized.html");
    exit();
}

// Database connection
require_once 'database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manufacturer Dashboard</title>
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
        
        .chart-container {
            background: var(--card-color);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .customer-select {
            max-width: 300px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="#" id="overviewTab">
                                <i class="bi bi-speedometer2 me-2"></i> Customer Overview
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" id="chartsTab">
                                <i class="bi bi-graph-up me-2"></i> Production Charts
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" id="dealersTab">
                                <i class="bi bi-people me-2"></i> Dealer Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" id="usersTab">
                                <i class="bi bi-person-gear me-2"></i> User Management
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <h2 class="mb-4">Manufacturer Dashboard</h2>
                
                <!-- Overview Tab -->
                <div id="overviewContent">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">System Summary</h5>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="mb-3">
                                                <h6>Total Customers</h6>
                                                <h3 id="totalCustomers">0</h3>
                                            </div>
                                            <div class="mb-3">
                                                <h6>Total Capacity</h6>
                                                <h3 id="totalCapacity">0 KW</h3>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="mb-3">
                                                <h6>Online Today</h6>
                                                <h3 id="onlineToday">0</h3>
                                            </div>
                                            <div class="mb-3">
                                                <h6>Faulty Systems</h6>
                                                <h3 id="faultySystems">0</h3>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title">Production Summary</h5>
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="mb-3">
                                                <h6>Today's Production</h6>
                                                <h3 id="todayProduction">0 kWh</h3>
                                            </div>
                                            <div class="mb-3">
                                                <h6>This Month</h6>
                                                <h3 id="monthProduction">0 kWh</h3>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="mb-3">
                                                <h6>This Year</h6>
                                                <h3 id="yearProduction">0 kWh</h3>
                                            </div>
                                            <div class="mb-3">
                                                <h6>Total Production</h6>
                                                <h3 id="totalProduction">0 kWh</h3>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Customer List</h5>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover" id="customersTable">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Serial Number</th>
                                            <th>Dealer</th>
                                            <th>Capacity</th>
                                            <th>Status</th>
                                            <th>Today</th>
                                            <th>Total</th>
                                            <th>Last Update</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Customer data will be loaded here -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Tab -->
                <div id="chartsContent" style="display: none;">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <select class="form-select customer-select" id="customerSelect">
                                <option value="">Select Customer</option>
                                <!-- Customers will be loaded here -->
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <div class="chart-container">
                                <h5>Daily Production</h5>
                                <canvas id="dailyChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="chart-container">
                                <h5>Monthly Production</h5>
                                <canvas id="monthlyChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="chart-container">
                                <h5>Yearly Production</h5>
                                <canvas id="yearlyChart"></canvas>
                            </div>
                        </div>
                        <div class="col-md-12">
                            <div class="chart-container">
                                <h5>Total Production</h5>
                                <canvas id="totalProductionChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Dealer Management Tab -->
                <div id="dealersContent" style="display: none;">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Dealer List</h5>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover" id="dealersTable">
                                    <thead>
                                        <tr>
                                            <th>Dealer Code</th>
                                            <th>Name</th>
                                            <th>Phone</th>
                                            <th>Total Customers</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Dealer data will be loaded here -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Management Tab -->
                <div id="usersContent" style="display: none;">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Create New User</h5>
                            <form id="createUserForm">
                                <div class="row mb-3">
                                    <div class="col-md-4">
                                        <label class="form-label">Phone Number</label>
                                        <input type="text" class="form-control" name="phone" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Password</label>
                                        <input type="password" class="form-control" name="password" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">User Type</label>
                                        <select class="form-select" name="user_type" required>
                                            <option value="customer">Customer</option>
                                            <option value="dealer">Dealer</option>
                                            <option value="manufacturer">Manufacturer</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">Create User</button>
                            </form>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">User List</h5>
                            <div class="table-responsive">
                                <table class="table table-dark table-hover" id="usersTable">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Phone</th>
                                            <th>User Type</th>
                                            <th>Created At</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <!-- Users will be loaded here -->
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Customer Details Modal -->
    <div class="modal fade" id="customerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content bg-dark">
                <div class="modal-header">
                    <h5 class="modal-title">Customer Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="customerDetails">
                    <!-- Customer details will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Dealer Edit Modal -->
    <div class="modal fade" id="dealerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content bg-dark">
                <div class="modal-header">
                    <h5 class="modal-title">Edit Dealer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="dealerDetails">
                    <form id="editDealerForm">
                        <input type="hidden" id="editDealerCode">
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" class="form-control" id="editDealerName" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" class="form-control" id="editDealerPhone" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" id="editDealerPassword">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" id="editDealerPasswordConfirm">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="updateDealer()">Save Changes</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global variables
        let customers = [];
        let dealers = [];
        let users = [];
        let dailyChart, monthlyChart, yearlyChart, totalChart;
        const customerModal = new bootstrap.Modal(document.getElementById('customerModal'));
        const dealerModal = new bootstrap.Modal(document.getElementById('dealerModal'));

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            setupTabNavigation();
            loadCustomerData();
            loadDealerData();
            loadUsers();
            
            // Set up form submission
            document.getElementById('createUserForm').addEventListener('submit', function(e) {
                e.preventDefault();
                createUser();
            });
        });

        // Tab navigation setup
        function setupTabNavigation() {
            document.getElementById('overviewTab').addEventListener('click', function() {
                showTab('overview');
            });
            
            document.getElementById('chartsTab').addEventListener('click', function() {
                showTab('charts');
            });
            
            document.getElementById('dealersTab').addEventListener('click', function() {
                showTab('dealers');
            });
            
            document.getElementById('usersTab').addEventListener('click', function() {
                showTab('users');
            });
        }

        function showTab(tabName) {
            // Hide all content
            document.getElementById('overviewContent').style.display = 'none';
            document.getElementById('chartsContent').style.display = 'none';
            document.getElementById('dealersContent').style.display = 'none';
            document.getElementById('usersContent').style.display = 'none';
            
            // Remove active class from all tabs
            document.getElementById('overviewTab').classList.remove('active');
            document.getElementById('chartsTab').classList.remove('active');
            document.getElementById('dealersTab').classList.remove('active');
            document.getElementById('usersTab').classList.remove('active');
            
            // Show selected tab and mark as active
            document.getElementById(tabName + 'Content').style.display = 'block';
            document.getElementById(tabName + 'Tab').classList.add('active');
            
            // Load data if needed
            if (tabName === 'charts' && document.getElementById('customerSelect').options.length <= 1) {
                populateCustomerDropdown();
            }
        }

        // Load all customer data
        async function loadCustomerData() {
            try {
                const response = await fetch('get_all_customers.php');
                const result = await response.json();
                
                if (result.status === 'success') {
                    customers = result.data;
                    renderCustomerTable();
                    updateSummaryStats();
                } else {
                    throw new Error(result.message || 'Failed to load customer data');
                }
            } catch (error) {
                console.error('Error loading customer data:', error);
                alert('Error loading customer data: ' + error.message);
            }
        }

        // Render customer table
        function renderCustomerTable() {
            const tbody = document.querySelector('#customersTable tbody');
            tbody.innerHTML = '';
            
            let totalCapacity = 0;
            let onlineCount = 0;
            let faultyCount = 0;
            let todayProduction = 0;
            let totalProduction = 0;
            
            customers.forEach(customer => {
                // Calculate status
                const now = new Date();
                const lastUpdate = customer.last_update ? new Date(customer.last_update) : null;
                const isOnline = lastUpdate && ((now - lastUpdate) / (1000 * 60) <= 5);
                const hasFault = parseInt(customer.fault) > 0;
                
                if (isOnline) onlineCount++;
                if (hasFault) faultyCount++;
                
                totalCapacity += parseFloat(customer.model) || 0;
                todayProduction += parseFloat(customer.today) || 0;
                totalProduction += parseFloat(customer.total) || 0;
                
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${customer.id || ''}</td>
                    <td>${customer.serial || ''}</td>
                    <td>${customer.dealer || 'N/A'}</td>
                    <td>${customer.model || '0'} KW</td>
                    <td>
                        <span class="status-badge ${isOnline ? 'status-online' : 'status-offline'}">
                            ${isOnline ? 'ONLINE' : 'OFFLINE'}
                        </span>
                        ${hasFault ? '<span class="fault-alert blink ms-2">FAULT</span>' : ''}
                    </td>
                    <td>${customer.today || '0'} kWh</td>
                    <td>${customer.total || '0'} kWh</td>
                    <td>${customer.last_update || 'Never'}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" onclick="viewCustomerDetails('${customer.serial}')">
                            View
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        // Update summary statistics
        function updateSummaryStats() {
            document.getElementById('totalCustomers').textContent = customers.length;
            document.getElementById('totalCapacity').textContent = customers.reduce((sum, c) => sum + (parseFloat(c.model) || 0), 0).toFixed(2) + ' KW';
            
            const onlineCount = customers.filter(c => {
                const lastUpdate = c.last_update ? new Date(c.last_update) : null;
                return lastUpdate && ((new Date() - lastUpdate) / (1000 * 60) <= 5;
            }).length;
            
            document.getElementById('onlineToday').textContent = onlineCount;
            
            const faultyCount = customers.filter(c => parseInt(c.fault) > 0).length;
            document.getElementById('faultySystems').textContent = faultyCount;
            
            const todayProduction = customers.reduce((sum, c) => sum + (parseFloat(c.today) || 0), 0).toFixed(2);
            document.getElementById('todayProduction').textContent = todayProduction + ' kWh';
            
            // These would need separate API calls for monthly/yearly totals
            // For now we'll just show placeholders
            document.getElementById('monthProduction').textContent = (todayProduction * 30).toFixed(2) + ' kWh';
            document.getElementById('yearProduction').textContent = (todayProduction * 365).toFixed(2) + ' kWh';
            document.getElementById('totalProduction').textContent = customers.reduce((sum, c) => sum + (parseFloat(c.total) || 0), 0).toFixed(2) + ' kWh';
        }

        // Load all dealer data
        async function loadDealerData() {
            try {
                const response = await fetch('get_dealer_data.php');
                const result = await response.json();
                
                if (Array.isArray(result)) {
                    dealers = result;
                    renderDealerTable();
                } else {
                    throw new Error('Failed to load dealer data');
                }
            } catch (error) {
                console.error('Error loading dealer data:', error);
                alert('Error loading dealer data: ' + error.message);
            }
        }

        // Render dealer table
        function renderDealerTable() {
            const tbody = document.querySelector('#dealersTable tbody');
            tbody.innerHTML = '';
            
            dealers.forEach(dealer => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${dealer.dealer_code || ''}</td>
                    <td>${dealer.name || ''}</td>
                    <td>${dealer.phone || ''}</td>
                    <td>${dealer.total_customers || '0'}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary" onclick="editDealer('${dealer.dealer_code}')">
                            Edit
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        // Edit dealer information
        function editDealer(dealerCode) {
            const dealer = dealers.find(d => d.dealer_code === dealerCode);
            if (!dealer) return;
            
            document.getElementById('editDealerCode').value = dealer.dealer_code;
            document.getElementById('editDealerName').value = dealer.name || '';
            document.getElementById('editDealerPhone').value = dealer.phone || '';
            document.getElementById('editDealerPassword').value = '';
            document.getElementById('editDealerPasswordConfirm').value = '';
            
            dealerModal.show();
        }

        // Update dealer information
        async function updateDealer() {
            const dealerCode = document.getElementById('editDealerCode').value;
            const name = document.getElementById('editDealerName').value;
            const phone = document.getElementById('editDealerPhone').value;
            const password = document.getElementById('editDealerPassword').value;
            const passwordConfirm = document.getElementById('editDealerPasswordConfirm').value;
            
            if (password && password !== passwordConfirm) {
                alert('Passwords do not match');
                return;
            }
            
            try {
                const response = await fetch('update_dealer_data.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        dealer_code: dealerCode,
                        name: name,
                        phone: phone,
                        password: password || undefined
                    })
                });
                
                const result = await response.json();
                
                if (result.status === 'success') {
                    alert('Dealer updated successfully');
                    dealerModal.hide();
                    loadDealerData();
                } else {
                    throw new Error(result.message || 'Failed to update dealer');
                }
            } catch (error) {
                console.error('Error updating dealer:', error);
                alert('Error updating dealer: ' + error.message);
            }
        }

        // Populate customer dropdown for charts
        function populateCustomerDropdown() {
            const select = document.getElementById('customerSelect');
            select.innerHTML = '<option value="">Select Customer</option>';
            
            customers.forEach(customer => {
                const option = document.createElement('option');
                option.value = customer.serial;
                option.textContent = `${customer.serial} (${customer.dealer || 'No dealer'})`;
                select.appendChild(option);
            });
            
            // Add event listener for selection change
            select.addEventListener('change', function() {
                if (this.value) {
                    loadCustomerCharts(this.value);
                } else {
                    clearCharts();
                }
            });
        }

        // Load charts for specific customer
        async function loadCustomerCharts(serial) {
            try {
                // Load daily chart
                const dailyResponse = await fetch(`get_graph_data_day.php?serial=${serial}`);
                const dailyData = await dailyResponse.json();
                updateDailyChart(dailyData);
                
                // Load monthly chart
                const monthlyResponse = await fetch(`get_graph_data_month.php?serial=${serial}`);
                const monthlyData = await monthlyResponse.json();
                updateMonthlyChart(monthlyData);
                
                // Load yearly chart
                const yearlyResponse = await fetch(`get_graph_data_year.php?serial=${serial}`);
                const yearlyData = await yearlyResponse.json();
                updateYearlyChart(yearlyData);
                
                // Load total production chart
                const totalResponse = await fetch(`get_graph_data_total.php?serial=${serial}`);
                const totalData = await totalResponse.json();
                updateTotalChart(totalData);
                
            } catch (error) {
                console.error('Error loading charts:', error);
                alert('Error loading charts: ' + error.message);
            }
        }

        // View customer details
        async function viewCustomerDetails(serial) {
            try {
                const response = await fetch(`get_customer_data.php?serial=${serial}`);
                const result = await response.json();
                
                if (result.status === 'success') {
                    const customer = result.data[0] || result.data; // Handle both formats
                    const detailsDiv = document.getElementById('customerDetails');
                    
                    // Format last update time
                    const lastUpdate = customer.last_update ? new Date(customer.last_update) : null;
                    const isOnline = lastUpdate && ((new Date() - lastUpdate) / (1000 * 60) <= 5);
                    const hasFault = parseInt(customer.fault) > 0;
                    
                    // Fault description mapping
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
                    
                    const faultMessage = hasFault ? (faultMap[customer.fault] || `Unknown fault (${customer.fault})`) : "No faults detected";
                    
                    detailsDiv.innerHTML = `
                        <div class="row">
                            <div class="col-md-6">
                                <h6>Basic Information</h6>
                                <p><strong>Serial Number:</strong> ${customer.serial || ''}</p>
                                <p><strong>Dealer:</strong> ${customer.dealer || 'N/A'}</p>
                                <p><strong>System Capacity:</strong> ${customer.model || '0'} KW</p>
                                <p><strong>Installation Date:</strong> ${customer.installation_date || 'Unknown'}</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Status Information</h6>
                                <p>
                                    <strong>Status:</strong> 
                                    <span class="status-badge ${isOnline ? 'status-online' : 'status-offline'}">
                                        ${isOnline ? 'ONLINE' : 'OFFLINE'}
                                    </span>
                                    ${hasFault ? '<span class="fault-alert blink ms-2">FAULT</span>' : ''}
                                </p>
                                <p><strong>Fault Status:</strong> ${faultMessage}</p>
                                <p><strong>Last Update:</strong> ${customer.last_update || 'Never'}</p>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <h6>Production Data</h6>
                                <p><strong>Today's Production:</strong> ${customer.today || '0'} kWh</p>
                                <p><strong>This Month:</strong> ${customer.month || '0'} kWh</p>
                            </div>
                            <div class="col-md-6">
                                <h6>System Parameters</h6>
                                <p><strong>Grid Voltage:</strong> ${customer.vgrid || '0'} V</p>
                                <p><strong>Panel Voltage:</strong> ${customer.vpanel || '0'} V</p>
                                <p><strong>Temperature:</strong> ${customer.temp || '0'} °C</p>
                            </div>
                        </div>
                    `;
                    
                    customerModal.show();
                } else {
                    throw new Error(result.message || 'Failed to load customer details');
                }
            } catch (error) {
                console.error('Error loading customer details:', error);
                alert('Error loading customer details: ' + error.message);
            }
        }

        // Load all users
        async function loadUsers() {
            try {
                const response = await fetch('get_all_users.php');
                const result = await response.json();
                
                if (result.status === 'success' || Array.isArray(result)) {
                    users = Array.isArray(result) ? result : result.data;
                    renderUserTable(users);
                } else {
                    throw new Error(result.message || 'Failed to load users');
                }
            } catch (error) {
                console.error('Error loading users:', error);
                alert('Error loading users: ' + error.message);
            }
        }

        // Render user table
        function renderUserTable(users) {
            const tbody = document.querySelector('#usersTable tbody');
            tbody.innerHTML = '';
            
            users.forEach(user => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${user.id || ''}</td>
                    <td>${user.phone || ''}</td>
                    <td>${user.user_type || ''}</td>
                    <td>${user.created_at || ''}</td>
                    <td>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteUser(${user.id})">
                            Delete
                        </button>
                        <button class="btn btn-sm btn-outline-warning" onclick="resetPassword(${user.id})">
                            Reset Password
                        </button>
                    </td>
                `;
                tbody.appendChild(row);
            });
        }

        // Create new user
        async function createUser() {
            const form = document.getElementById('createUserForm');
            const formData = new FormData(form);
            
            try {
                const response = await fetch('create_user.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.status === 'success') {
                    alert('User created successfully');
                    form.reset();
                    loadUsers();
                } else {
                    throw new Error(result.message || 'Failed to create user');
                }
            } catch (error) {
                console.error('Error creating user:', error);
                alert('Error creating user: ' + error.message);
            }
        }

        // Delete user
        async function deleteUser(userId) {
            if (!confirm('Are you sure you want to delete this user?')) return;
            
            try {
                const response = await fetch(`delete_user.php?id=${userId}`);
                const result = await response.json();
                
                if (result.status === 'success') {
                    alert('User deleted successfully');
                    loadUsers();
                } else {
                    throw new Error(result.message || 'Failed to delete user');
                }
            } catch (error) {
                console.error('Error deleting user:', error);
                alert('Error deleting user: ' + error.message);
            }
        }

        // Reset user password
        async function resetPassword(userId) {
            const newPassword = prompt('Enter new password:');
            if (!newPassword) return;
            
            try {
                const response = await fetch('reset_password.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        id: userId,
                        password: newPassword
                    })
                });
                
                const result = await response.json();
                
                if (result.status === 'success') {
                    alert('Password reset successfully');
                } else {
                    throw new Error(result.message || 'Failed to reset password');
                }
            } catch (error) {
                console.error('Error resetting password:', error);
                alert('Error resetting password: ' + error.message);
            }
        }

        // Chart update functions
        function updateDailyChart(data) {
            const ctx = document.getElementById('dailyChart').getContext('2d');
            
            if (dailyChart) dailyChart.destroy();
            
            // Process data based on your API response format
            const labels = [];
            const values = [];
            
            if (data.data) {
                // Handle column-based format
                for (let i = 0; i < 288; i++) {
                    const hour = Math.floor(i * 5 / 60).toString().padStart(2, '0');
                    const minute = (i * 5 % 60).toString().padStart(2, '0');
                    const colName = `val_${hour}${minute}`;
                    values.push(data.data[colName] || 0);
                    labels.push(`${hour}:${minute}`);
                }
            } else if (Array.isArray(data)) {
                // Handle array format
                data.forEach((item, index) => {
                    values.push(item.value || 0);
                    labels.push(item.time || index);
                });
            }
            
            dailyChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Power (W)',
                        data: values,
                        borderColor: '#00C2FF',
                        backgroundColor: 'rgba(0, 194, 255, 0.1)',
                        tension: 0.1,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'Power (W)'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Time'
                            }
                        }
                    }
                }
            });
        }

        function updateMonthlyChart(data) {
            const ctx = document.getElementById('monthlyChart').getContext('2d');
            
            if (monthlyChart) monthlyChart.destroy();
            
            const labels = [];
            const values = [];
            
            if (data.data) {
                // Handle column-based format
                for (let day = 1; day <= 31; day++) {
                    const colName = `day_${day.toString().padStart(2, '0')}`;
                    values.push(data.data[colName] || 0);
                    labels.push(`Day ${day}`);
                }
            } else if (Array.isArray(data)) {
                // Handle array format
                data.forEach((item, index) => {
                    values.push(item.value || 0);
                    labels.push(`Day ${index + 1}`);
                });
            }
            
            monthlyChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Daily Production (kWh)',
                        data: values,
                        backgroundColor: 'rgba(0, 194, 255, 0.5)',
                        borderColor: '#00C2FF',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'kWh'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Day of Month'
                            }
                        }
                    }
                }
            });
        }

        function updateYearlyChart(data) {
            const ctx = document.getElementById('yearlyChart').getContext('2d');
            
            if (yearlyChart) yearlyChart.destroy();
            
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const values = [];
            
            if (data.data) {
                // Handle column-based format
                for (let month = 1; month <= 12; month++) {
                    const colName = `month_${month.toString().padStart(2, '0')}`;
                    values.push(data.data[colName] || 0);
                }
            } else if (Array.isArray(data)) {
                // Handle array format
                data.forEach(item => {
                    values.push(item.value || 0);
                });
            }
            
            yearlyChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: months,
                    datasets: [{
                        label: 'Monthly Production (kWh)',
                        data: values,
                        backgroundColor: 'rgba(0, 194, 255, 0.5)',
                        borderColor: '#00C2FF',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'kWh'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Month'
                            }
                        }
                    }
                }
            });
        }

        function updateTotalChart(data) {
            const ctx = document.getElementById('totalProductionChart').getContext('2d');
            
            if (totalChart) totalChart.destroy();
            
            const currentYear = new Date().getFullYear();
            const labels = [];
            const values = [];
            
            if (data.data) {
                // Handle column-based format
                for (let i = 0; i < 5; i++) {
                    const year = currentYear - 4 + i;
                    const shortYear = year.toString().slice(-2);
                    const colName = `year_${shortYear}`;
                    values.push(data.data[colName] || 0);
                    labels.push(year.toString());
                }
            } else if (Array.isArray(data)) {
                // Handle array format
                data.forEach((item, index) => {
                    values.push(item.value || 0);
                    labels.push((currentYear - 4 + index).toString());
                });
            }
            
            totalChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Yearly Production (kWh)',
                        data: values,
                        backgroundColor: 'rgba(0, 194, 255, 0.5)',
                        borderColor: '#00C2FF',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            title: {
                                display: true,
                                text: 'kWh'
                            }
                        },
                        x: {
                            title: {
                                display: true,
                                text: 'Year'
                            }
                        }
                    }
                }
            });
        }

        function clearCharts() {
            if (dailyChart) dailyChart.destroy();
            if (monthlyChart) monthlyChart.destroy();
            if (yearlyChart) yearlyChart.destroy();
            if (totalChart) totalChart.destroy();
        }
    </script>
</body>
</html>