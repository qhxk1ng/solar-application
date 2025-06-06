<<<<<<< HEAD
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'dart:convert';
import 'package:charts_flutter/flutter.dart' as charts;
import 'package:intl/intl.dart';

class OwnerDashboard extends StatefulWidget {
  final String serialNumber;
  final String username;

  const OwnerDashboard({Key? key, required this.serialNumber, required this.username}) : super(key: key);

  @override
  _OwnerDashboardState createState() => _OwnerDashboardState();
=======
<?php

session_start();
if (!isset($_SESSION["username"])) {
    header("Location: login.html");
    exit();
>>>>>>> 0041998e37b617e5ffa625b4c64a09bbed8e7f18
}

class _OwnerDashboardState extends State<OwnerDashboard> {
  Map<String, dynamic> systemData = {};
  List<double> dailyData = [];
  List<double> monthlyData = [];
  List<double> yearlyData = [];
  List<double> totalData = [];
  DateTime selectedDate = DateTime.now();
  bool isLoading = true;
  bool isOnline = false;

  @override
  void initState() {
    super.initState();
    fetchData();
    loadGraphData();
    loadMonthlyChartData();
    loadYearlyChartData();
    loadTotalChartData();
  }

  Future<void> fetchData() async {
    try {
      final response = await http.get(Uri.parse(
          'http://indexinformatics.in/get_customer_data.php?serial=${widget.serialNumber}'));
      
      if (response.statusCode == 200) {
        final result = json.decode(response.body);
        
        if (result['status'] == 'success' && result['data'] != null && result['data'].length > 0) {
          setState(() {
            systemData = result['data'][0];
            checkOnlineStatus();
            isLoading = false;
          });
        } else {
          throw Exception('No data available');
        }
      } else {
        throw Exception('Failed to load data');
      }
    } catch (error) {
      setState(() {
        isLoading = false;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error fetching data: $error')),
      );
    }
  }

  void checkOnlineStatus() {
    if (systemData['Date'] != null && systemData['Time'] != null) {
      final now = DateTime.now();
      final dataDateParts = systemData['Date'].toString().split('-');
      final dataTimeParts = systemData['Time'].toString().split(':');
      
      final dataDateTime = DateTime(
        int.parse(dataDateParts[0]),
        int.parse(dataDateParts[1]),
        int.parse(dataDateParts[2]),
        int.parse(dataTimeParts[0]),
        int.parse(dataTimeParts[1]),
        int.parse(dataTimeParts[2]),
      );
      
      final diffMinutes = now.difference(dataDateTime).inMinutes;
      setState(() {
        isOnline = diffMinutes <= 5;
      });
    }
  }

  Future<void> loadGraphData() async {
    final formattedDate = DateFormat('ddMMyy').format(selectedDate);
    final key = '${widget.serialNumber}_$formattedDate';

    try {
      final response = await http.get(Uri.parse(
          'http://indexinformatics.in/get_graph_data_day.php?id=$key'));
      
      if (response.statusCode == 200) {
        final result = json.decode(response.body);
        if (result is List) {
          setState(() {
            dailyData = result.map((e) => e.toDouble()).toList();
          });
        } else if (result is Map && result.containsKey('error')) {
          throw Exception(result['error']);
        } else {
          throw Exception('Invalid data format');
        }
      } else {
        throw Exception('Failed to load graph data');
      }
    } catch (error) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error loading daily graph: $error')),
      );
    }
  }

<<<<<<< HEAD
  Future<void> loadMonthlyChartData() async {
    final formattedDate = DateFormat('MMyy').format(selectedDate);
    final key = '${widget.serialNumber}_$formattedDate';
=======
        // Fetch system data
        async function fetchData() {
            try {
                const response = await fetch(`http://50.16.148.91/get_customer_data.php?serial=<?php echo htmlspecialchars($_SESSION["serial"] ?? "0"); ?>`);
                const result = await response.json();
                
                if (result.status !== 'success' || !result.data || result.data.length === 0) {
                    throw new Error('No data available');
                }
>>>>>>> 0041998e37b617e5ffa625b4c64a09bbed8e7f18

    try {
      final response = await http.get(Uri.parse(
          'http://indexinformatics.in/get_graph_data_month.php?id=$key'));
      
      if (response.statusCode == 200) {
        final result = json.decode(response.body);
        if (result is List) {
          setState(() {
            monthlyData = result.map((e) => e.toDouble()).toList();
          });
        } else if (result is Map && result.containsKey('error')) {
          throw Exception(result['error']);
        } else {
          throw Exception('Invalid data format');
        }
      } else {
        throw Exception('Failed to load monthly data');
      }
    } catch (error) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error loading monthly data: $error')),
      );
    }
  }

  Future<void> loadYearlyChartData() async {
    final formattedDate = DateFormat('yy').format(selectedDate);
    final key = '${widget.serialNumber}_$formattedDate';

<<<<<<< HEAD
    try {
      final response = await http.get(Uri.parse(
          'http://indexinformatics.in/get_graph_data_year.php?id=$key'));
      
      if (response.statusCode == 200) {
        final result = json.decode(response.body);
        if (result is List) {
          setState(() {
            yearlyData = result.map((e) => e.toDouble()).toList();
          });
        } else if (result is Map && result.containsKey('error')) {
          throw Exception(result['error']);
        } else {
          throw Exception('Invalid data format');
=======
            const dateParts = dateInput.split("-");
            const formattedDate = `${dateParts[2]}${dateParts[1]}${dateParts[0].slice(2)}`;
            const serial = '<?php echo $_SESSION["serial"]; ?>';
            const key = `${serial}_${formattedDate}`;

            try {
                const response = await fetch(`http://50.16.148.91/get_graph_data_day.php?id=${key}`);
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
>>>>>>> 0041998e37b617e5ffa625b4c64a09bbed8e7f18
        }
      } else {
        throw Exception('Failed to load yearly data');
      }
    } catch (error) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error loading yearly data: $error')),
      );
    }
  }

<<<<<<< HEAD
  Future<void> loadTotalChartData() async {
    try {
      final response = await http.get(Uri.parse(
          'http://indexinformatics.in/get_graph_data_total.php?id=${widget.serialNumber}'));
      
      if (response.statusCode == 200) {
        final result = json.decode(response.body);
        if (result is List) {
          setState(() {
            totalData = result.map((e) => e.toDouble()).toList();
          });
        } else if (result is Map && result.containsKey('error')) {
          throw Exception(result['error']);
        } else {
          throw Exception('Invalid data format');
=======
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
                const response = await fetch(`http://50.16.148.91/get_graph_data_month.php?id=${key}`);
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
>>>>>>> 0041998e37b617e5ffa625b4c64a09bbed8e7f18
        }
      } else {
        throw Exception('Failed to load total production data');
      }
    } catch (error) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Error loading total production: $error')),
      );
    }
  }

  void changeDate(int days) {
    setState(() {
      selectedDate = selectedDate.add(Duration(days: days));
      loadGraphData();
      loadMonthlyChartData();
      loadYearlyChartData();
    });
  }

  List<charts.Series<TimeSeriesData, DateTime>> _createDailyChartData() {
    final data = List.generate(dailyData.length, (index) {
      final hour = (index * 5 ~/ 60).toString().padLeft(2, '0');
      final minute = (index * 5 % 60).toString().padLeft(2, '0');
      final time = '$hour:$minute';
      
      final dateTime = DateTime(
        selectedDate.year,
        selectedDate.month,
        selectedDate.day,
        int.parse(hour),
        int.parse(minute),
      );
      
      return TimeSeriesData(dateTime, dailyData[index]);
    });

<<<<<<< HEAD
    return [
      charts.Series<TimeSeriesData, DateTime>(
        id: 'Power',
        colorFn: (_, __) => charts.MaterialPalette.blue.shadeDefault,
        domainFn: (TimeSeriesData data, _) => data.time,
        measureFn: (TimeSeriesData data, _) => data.value / 1000, // Convert to kW
        data: data,
      )
    ];
  }
=======
            try {
                const response = await fetch(`http://50.16.148.91/get_graph_data_year.php?id=${key}`);
                const result = await response.json();
>>>>>>> 0041998e37b617e5ffa625b4c64a09bbed8e7f18

  List<charts.Series<OrdinalData, String>> _createMonthlyChartData() {
    final data = List.generate(monthlyData.length, (index) {
      return OrdinalData('Day ${index + 1}', monthlyData[index]);
    });

    return [
      charts.Series<OrdinalData, String>(
        id: 'Monthly',
        colorFn: (_, __) => charts.MaterialPalette.blue.shadeDefault,
        domainFn: (OrdinalData data, _) => data.day,
        measureFn: (OrdinalData data, _) => data.value,
        data: data,
      )
    ];
  }

  List<charts.Series<OrdinalData, String>> _createYearlyChartData() {
    final months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    final data = List.generate(yearlyData.length, (index) {
      return OrdinalData(months[index], yearlyData[index]);
    });

    return [
      charts.Series<OrdinalData, String>(
        id: 'Yearly',
        colorFn: (_, __) => charts.MaterialPalette.orange.shadeDefault,
        domainFn: (OrdinalData data, _) => data.day,
        measureFn: (OrdinalData data, _) => data.value,
        data: data,
      )
    ];
  }

  List<charts.Series<OrdinalData, String>> _createTotalChartData() {
    final currentYear = DateTime.now().year;
    final labels = List.generate(5, (index) => (currentYear - 4 + index).toString());
    final data = List.generate(totalData.length, (index) {
      return OrdinalData(labels[index], totalData[index]);
    });

<<<<<<< HEAD
    return [
      charts.Series<OrdinalData, String>(
        id: 'Total',
        colorFn: (_, __) => charts.MaterialPalette.green.shadeDefault,
        domainFn: (OrdinalData data, _) => data.day,
        measureFn: (OrdinalData data, _) => data.value,
        data: data,
      )
    ];
  }
=======
            try {
                const response = await fetch(`http://50.16.148.91/get_graph_data_total.php?id=${serial}`);
                const result = await response.json();
>>>>>>> 0041998e37b617e5ffa625b4c64a09bbed8e7f18

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF7FAFC),
      body: isLoading
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Header
                  Container(
                    padding: const EdgeInsets.all(24),
                    decoration: BoxDecoration(
                      color: const Color(0xFF6C63FF),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        Text(
                          'Welcome, ${widget.username}',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 24,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Text(
                          'Last updated: ${systemData['Date']} ${systemData['Time']}',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 16,
                          ),
                        ),
                        const SizedBox(height: 8),
                        Container(
                          padding: const EdgeInsets.symmetric(
                              horizontal: 12, vertical: 6),
                          decoration: BoxDecoration(
                            color: isOnline
                                ? const Color(0xFF38A169)
                                : const Color(0xFFE53E3E),
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Text(
                            isOnline ? 'ONLINE' : 'OFFLINE',
                            style: const TextStyle(
                              color: Colors.white,
                              fontWeight: FontWeight.bold,
                              fontSize: 12,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Power Status Card
                  Container(
                    padding: const EdgeInsets.all(24),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withOpacity(0.05),
                          blurRadius: 12,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Column(
                      children: [
                        // Power Circle
                        Container(
                          width: 150,
                          height: 150,
                          decoration: BoxDecoration(
                            shape: BoxShape.circle,
                            gradient: SweepGradient(
                              colors: [
                                const Color(0xFF6C63FF),
                                const Color(0xFFE2E8F0).withOpacity(0.1),
                              ],
                              stops: [
                                (systemData['P'] != null &&
                                        systemData['model'] != null)
                                    ? (double.parse(systemData['P'].toString()) /
                                            (double.parse(
                                                    systemData['model'].toString()) *
                                                10))
                                        .clamp(0.0, 1.0)
                                    : 0.0,
                                1.0
                              ],
                            ),
                          ),
                          child: Center(
                            child: Text(
                              (systemData['P'] != null &&
                                      systemData['model'] != null)
                                  ? '${((double.parse(systemData['P'].toString()) / (double.parse(systemData['model'].toString()) * 10)) * 100).toStringAsFixed(0)}%'
                                  : '0%',
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 32,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(height: 24),

                        // Stats Grid
                        GridView.count(
                          crossAxisCount: 2,
                          shrinkWrap: true,
                          physics: const NeverScrollableScrollPhysics(),
                          childAspectRatio: 1.5,
                          crossAxisSpacing: 20,
                          mainAxisSpacing: 20,
                          children: [
                            _buildStatItem(
                                'Current Power', '${systemData['P'] ?? 0} W'),
                            _buildStatItem('System Capacity',
                                '${systemData['model'] ?? 0} KW'),
                            _buildStatItem(
                                'Today\'s Production', '${systemData['Today'] ?? 0} kWh'),
                            _buildStatItem(
                                'Total Production', '${systemData['Total'] ?? 0} kWh'),
                          ],
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 24),

                  // Date Navigation
                  Row(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      IconButton(
                        onPressed: () => changeDate(-1),
                        icon: const Icon(Icons.chevron_left),
                        style: IconButton.styleFrom(
                          backgroundColor: const Color(0xFF6C63FF),
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(8),
                          ),
                        ),
                      ),
                      const SizedBox(width: 16),
                      Text(
                        DateFormat('MMMM d, yyyy').format(selectedDate),
                        style: const TextStyle(
                          fontSize: 16,
                          fontWeight: FontWeight.bold,
                        ),
                      ),
                      const SizedBox(width: 16),
                      IconButton(
                        onPressed: () => changeDate(1),
                        icon: const Icon(Icons.chevron_right),
                        style: IconButton.styleFrom(
                          backgroundColor: const Color(0xFF6C63FF),
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(8),
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 24),

                  // Daily Production Chart
                  _buildChartContainer(
                    title: 'Daily Production',
                    chart: dailyData.isNotEmpty
                        ? charts.TimeSeriesChart(
                            _createDailyChartData(),
                            animate: true,
                            defaultRenderer: charts.LineRendererConfig(
                              includeArea: true,
                              stacked: true,
                            ),
                            behaviors: [
                              charts.ChartTitle('Time',
                                  behaviorPosition: charts.BehaviorPosition.bottom,
                                  titleOutsideJustification:
                                      charts.OutsideJustification.middleDrawArea),
                              charts.ChartTitle('kW',
                                  behaviorPosition: charts.BehaviorPosition.start,
                                  titleOutsideJustification:
                                      charts.OutsideJustification.middleDrawArea),
                            ],
                            domainAxis: const charts.DateTimeAxisSpec(
                              renderSpec: charts.NoneRenderSpec(),
                            ),
                          )
                        : const Center(
                            child: Text('No data available for selected date')),
                  ),
                  const SizedBox(height: 24),

                  // Monthly Production Chart
                  _buildChartContainer(
                    title: 'Monthly Production',
                    chart: monthlyData.isNotEmpty
                        ? charts.BarChart(
                            _createMonthlyChartData(),
                            animate: true,
                            behaviors: [
                              charts.ChartTitle('Day of Month',
                                  behaviorPosition: charts.BehaviorPosition.bottom,
                                  titleOutsideJustification:
                                      charts.OutsideJustification.middleDrawArea),
                              charts.ChartTitle('kWh',
                                  behaviorPosition: charts.BehaviorPosition.start,
                                  titleOutsideJustification:
                                      charts.OutsideJustification.middleDrawArea),
                            ],
                          )
                        : const Center(child: Text('No monthly data available')),
                  ),
                  const SizedBox(height: 24),

                  // Yearly Production Chart
                  _buildChartContainer(
                    title: 'Yearly Production',
                    chart: yearlyData.isNotEmpty
                        ? charts.BarChart(
                            _createYearlyChartData(),
                            animate: true,
                            behaviors: [
                              charts.ChartTitle('Month',
                                  behaviorPosition: charts.BehaviorPosition.bottom,
                                  titleOutsideJustification:
                                      charts.OutsideJustification.middleDrawArea),
                              charts.ChartTitle('kWh',
                                  behaviorPosition: charts.BehaviorPosition.start,
                                  titleOutsideJustification:
                                      charts.OutsideJustification.middleDrawArea),
                            ],
                          )
                        : const Center(child: Text('No yearly data available')),
                  ),
                  const SizedBox(height: 24),

                  // Total Production Chart
                  _buildChartContainer(
                    title: 'Total Production',
                    chart: totalData.isNotEmpty
                        ? charts.BarChart(
                            _createTotalChartData(),
                            animate: true,
                            behaviors: [
                              charts.ChartTitle('Year',
                                  behaviorPosition: charts.BehaviorPosition.bottom,
                                  titleOutsideJustification:
                                      charts.OutsideJustification.middleDrawArea),
                              charts.ChartTitle('kWh',
                                  behaviorPosition: charts.BehaviorPosition.start,
                                  titleOutsideJustification:
                                      charts.OutsideJustification.middleDrawArea),
                            ],
                          )
                        : const Center(child: Text('No total production data')),
                  ),
                  const SizedBox(height: 24),

                  // System Parameters
                  Container(
                    padding: const EdgeInsets.all(24),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(12),
                      boxShadow: [
                        BoxShadow(
                          color: Colors.black.withOpacity(0.05),
                          blurRadius: 12,
                          offset: const Offset(0, 4),
                        ),
                      ],
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'System Parameters',
                          style: TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.bold,
                            color: Color(0xFF6C63FF),
                          ),
                        ),
                        const SizedBox(height: 16),
                        GridView.count(
                          crossAxisCount: 2,
                          shrinkWrap: true,
                          physics: const NeverScrollableScrollPhysics(),
                          childAspectRatio: 2,
                          crossAxisSpacing: 16,
                          mainAxisSpacing: 16,
                          children: [
                            _buildParamItem('Grid Voltage', '${systemData['Va'] ?? 0} V'),
                            _buildParamItem('Grid Current', '${systemData['Ia'] ?? 0} A'),
                            _buildParamItem('Panel Voltage', '${systemData['Vp'] ?? 0} V'),
                            _buildParamItem('Panel Current', '${systemData['Ip'] ?? 0} A'),
                            _buildParamItem('Grid Frequency', '${systemData['f'] ?? 0} Hz'),
                            _buildParamItem('Temperature', '${systemData['T'] ?? 0} °C'),
                            _buildParamItem(
                              'Fault Status',
                              _getFaultMessage(systemData['Fault'] ?? 0),
                              isFault: (systemData['Fault'] ?? 0) != 0,
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
    );
  }

  Widget _buildStatItem(String label, String value) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: const Color(0xFFF7FAFC),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Text(
            label,
            style: const TextStyle(
              color: Color(0xFF718096),
              fontSize: 14,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            value,
            style: const TextStyle(
              fontSize: 22,
              fontWeight: FontWeight.bold,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildChartContainer({required String title, required Widget chart}) {
    return Container(
      padding: const EdgeInsets.all(24),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 12,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: const TextStyle(
              fontSize: 20,
              fontWeight: FontWeight.bold,
              color: Color(0xFF6C63FF),
            ),
          ),
          const SizedBox(height: 16),
          SizedBox(
            height: 300,
            child: chart,
          ),
        ],
      ),
    );
  }

  Widget _buildParamItem(String label, String value, {bool isFault = false}) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFF7FAFC),
        borderRadius: BorderRadius.circular(8),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(
              color: Color(0xFF718096),
              fontSize: 14,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.bold,
              color: isFault ? const Color(0xFFE53E3E) : null,
            ),
          ),
        ],
      ),
    );
  }

  String _getFaultMessage(dynamic faultCode) {
    final faultMap = {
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

    final code = faultCode is String ? int.tryParse(faultCode) ?? 0 : faultCode ?? 0;
    return faultMap[code] ?? "No Fault";
  }
}

class TimeSeriesData {
  final DateTime time;
  final double value;

  TimeSeriesData(this.time, this.value);
}

class OrdinalData {
  final String day;
  final double value;

  OrdinalData(this.day, this.value);
}