<?php
session_start();
if (!isset($_SESSION["username"]) {
    header("Location: login.html");
    exit();
}

// Check if user is manufacturer/admin
if ($_SESSION["user_type"] !== "manufacturer") {
    header("Location: unauthorized.html");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manufacturer Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns@3.0.0/dist/chartjs-adapter-date-fns.bundle.min.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse">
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
                            <a class="nav-link" href="#" id="usersTab">
                                <i class="bi bi-people me-2"></i> User Management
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Global variables
        let customers = [];
        let dailyChart, monthlyChart, yearlyChart, totalChart;
        const modal = new bootstrap.Modal(document.getElementById('customerModal'));

        // Initialize dashboard
        document.addEventListener('DOMContentLoaded', function() {
            setupTabNavigation();
            loadCustomerData();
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
            
            document.getElementById('usersTab').addEventListener('click', function() {
                showTab('users');
            });
        }

        function showTab(tabName) {
            // Hide all content
            document.getElementById('overviewContent').style.display = 'none';
            document.getElementById('chartsContent').style.display = 'none';
            document.getElementById('usersContent').style.display = 'none';
            
            // Remove active class from all tabs
            document.getElementById('overviewTab').classList.remove('active');
            document.getElementById('chartsTab').classList.remove('active');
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
                const response = await fetch('http://indexinformatics.in/get_all_customers.php');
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
                const lastUpdate = new Date(customer.last_update);
                const minutesDiff = (now - lastUpdate) / (1000 * 60);
                const isOnline = minutesDiff <= 5;
                const hasFault = parseInt(customer.fault) > 0;
                
                if (isOnline) onlineCount++;
                if (hasFault) faultyCount++;
                
                totalCapacity += parseFloat(customer.model) || 0;
                todayProduction += parseFloat(customer.today) || 0;
                totalProduction += parseFloat(customer.total) || 0;
                
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${customer.id}</td>
                    <td>${customer.serial}</td>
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
                const lastUpdate = new Date(c.last_update);
                return (new Date() - lastUpdate) / (1000 * 60) <= 5;
            }).length;
            
            document.getElementById('onlineToday').textContent = onlineCount;
            
            const faultyCount = customers.filter(c => parseInt(c.fault) > 0).length;
            document.getElementById('faultySystems').textContent = faultyCount;
            
            const todayProduction = customers.reduce((sum, c) => sum + (parseFloat(c.today) || 0, 0).toFixed(2);
            document.getElementById('todayProduction').textContent = todayProduction + ' kWh';
            
            // These would need separate API calls for monthly/yearly totals
            // For now we'll just show placeholders
            document.getElementById('monthProduction').textContent = (todayProduction * 30).toFixed(2) + ' kWh';
            document.getElementById('yearProduction').textContent = (todayProduction * 365).toFixed(2) + ' kWh';
            document.getElementById('totalProduction').textContent = customers.reduce((sum, c) => sum + (parseFloat(c.total) || 0), 0).toFixed(2) + ' kWh';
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
                const dailyResponse = await fetch(`http://indexinformatics.in/get_graph_data_day.php?serial=${serial}`);
                const dailyData = await dailyResponse.json();
                updateDailyChart(dailyData);
                
                // Load monthly chart
                const monthlyResponse = await fetch(`http://indexinformatics.in/get_graph_data_month.php?serial=${serial}`);
                const monthlyData = await monthlyResponse.json();
                updateMonthlyChart(monthlyData);
                
                // Load yearly chart
                const yearlyResponse = await fetch(`http://indexinformatics.in/get_graph_data_year.php?serial=${serial}`);
                const yearlyData = await yearlyResponse.json();
                updateYearlyChart(yearlyData);
                
                // Load total production chart
                const totalResponse = await fetch(`http://indexinformatics.in/get_graph_data_total.php?serial=${serial}`);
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
                const response = await fetch(`http://indexinformatics.in/get_customer_data.php?serial=${serial}`);
                const result = await response.json();
                
                if (result.status === 'success') {
                    const customer = result.data;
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
                                <p><strong>Serial Number:</strong> ${customer.serial}</p>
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
                    
                    modal.show();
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
                const response = await fetch('http://indexinformatics.in/get_all_users.php');
                const result = await response.json();
                
                if (result.status === 'success') {
                    renderUserTable(result.data);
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
                    <td>${user.id}</td>
                    <td>${user.phone}</td>
                    <td>${user.user_type}</td>
                    <td>${user.created_at}</td>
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
                const response = await fetch('http://indexinformatics.in/create_user.php', {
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
                const response = await fetch(`http://indexinformatics.in/delete_user.php?id=${userId}`);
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
                const response = await fetch('http://indexinformatics.in/reset_password.php', {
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

        // Chart update functions (similar to your dashboard.php)
        function updateDailyChart(data) {
            // Implement similar to your dashboard.php
        }

        function updateMonthlyChart(data) {
            // Implement similar to your dashboard.php
        }

        function updateYearlyChart(data) {
            // Implement similar to your dashboard.php
        }

        function updateTotalChart(data) {
            // Implement similar to your dashboard.php
        }

        function clearCharts() {
            // Clear all charts
        }
    </script>
</body>
</html>