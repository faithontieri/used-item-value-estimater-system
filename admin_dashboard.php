<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// ===== Database Connection =====
$dsn = "pgsql:host=localhost;dbname=used_item_value_estimator";
$username = "postgres";
$password = "BQfa2050*";

try {
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// ===== Fetch Summary Metrics =====
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_reports = $pdo->query("SELECT COUNT(*) FROM ai_estimations")->fetchColumn();
$total_estimations = $total_reports;

// Fetch AI Estimations & calculate performance
$labels = [];
$accuracy_values = [];
$mse_values = [];
$performance_data = [];

$stmt = $pdo->query("
    SELECT ai.ai_estimation_id, ai.ai_estimation_price_min, ai.ai_estimation_price_max, 
           i.item_title, i.item_brand, i.market_price
    FROM ai_estimations ai
    JOIN items i ON ai.ai_estimation_item_id = i.item_id
    ORDER BY ai.ai_estimation_id DESC
");

$estimations = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_accuracy = 0;
$total_mse = 0;

if ($estimations) {
    foreach ($estimations as $e) {
        $predicted_avg = ($e['ai_estimation_price_min'] + $e['ai_estimation_price_max']) / 2;
        $market_price = $e['market_price'] ?? $predicted_avg;
        $accuracy = $market_price > 0 ? max(0, 1 - abs($predicted_avg - $market_price) / $market_price) : 0;
        $mse = pow($predicted_avg - $market_price, 2);

        $total_accuracy += $accuracy;
        $total_mse += $mse;

        $performance_data[] = [
            'id' => $e['ai_estimation_id'],
            'item' => $e['item_title'] . " (" . $e['item_brand'] . ")",
            'predicted_avg' => $predicted_avg,
            'accuracy' => $accuracy * 100,
            'mse' => $mse
        ];

        $labels[] = $e['item_title'];
        $accuracy_values[] = round($accuracy * 100, 2);
        $mse_values[] = round($mse, 2);
    }
}

$avg_accuracy = $estimations ? round($total_accuracy / count($estimations) * 100, 2) : 0;
$avg_mse = $estimations ? round($total_mse / count($estimations), 2) : 0;

// Dynamic card classes
$accuracy_class = $avg_accuracy >= 80 ? 'bg-success' : ($avg_accuracy >= 50 ? 'bg-warning' : 'bg-danger');
$mse_class = $avg_mse <= 50 ? 'bg-success' : ($avg_mse <= 100 ? 'bg-warning' : 'bg-danger');
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>

<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- DataTables -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

<style>
body { background-color: #ffffff; font-family: 'Segoe UI', sans-serif; margin:0; padding:0; }
.navbar { background-color: #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
.navbar-brand { font-weight: 700; color: #007bff; }
.logout-btn { padding: 8px 18px; background-color: #dc3545; color: #fff; border-radius: 5px; font-weight: 600; text-decoration: none; transition: transform 0.3s, background 0.3s; }
.logout-btn:hover { background-color: #c82333; transform: scale(1.05); }

.kpi-card { padding: 20px; color: #fff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); text-align: center; transition: transform 0.3s, box-shadow 0.3s; }
.kpi-card:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.15); }
.kpi-card h3 { font-size: 2rem; margin-bottom: 0.5rem; }

.card-hover { transition: transform 0.3s, box-shadow 0.3s; cursor: pointer; }
.card-hover:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.15); }
.card i { font-size: 2.5rem; color: #007bff; transition: transform 0.3s, color 0.3s; }
.card i:hover { transform: scale(1.2); color: #0056b3; }

table { background-color: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
thead { background-color: #007bff; color: white; }
tbody tr:hover { background-color: #f1f1f1; }

.nav-icon-btn { width: 38px; height: 38px; display:flex; align-items:center; justify-content:center; border-radius:50%; color:#fff; margin-right:8px; }
.nav-icon-btn.pdf { background-color:#dc3545; }
.nav-icon-btn.excel { background-color:#28a745; }
.nav-icon-btn:hover { opacity:0.85; }

footer { text-align:center; color:#6c757d; margin-top:50px; }
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="#">Admin Dashboard</a>
        <div class="d-flex align-items-center">
            <!-- PDF/ Buttons as Icons with Tooltip -->
            <a href="download_report.php" class="nav-icon-btn pdf" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Download PDF">
    <i class="fas fa-download"></i>
</a>

            

            <span class="me-3 fw-bold"><?= htmlspecialchars($_SESSION['admin_username']); ?></span>
            <a href="admin_login.php" class="logout-btn">Logout</a>
        </div>
    </div>
</nav>

<!-- KPI Summary Cards -->
<div class="container mt-4">
    <div class="row g-4 text-center">
        <div class="col-12 col-md-3"><div class="kpi-card bg-primary"><h3 class="counter"><?= $total_users ?></h3><p>Total Users</p></div></div>
        <div class="col-12 col-md-3"><div class="kpi-card bg-info"><h3 class="counter"><?= $total_reports ?></h3><p>Total Reports</p></div></div>
        <div class="col-12 col-md-3"><div class="kpi-card bg-warning"><h3 class="counter"><?= $total_estimations ?></h3><p>AI Estimations</p></div></div>
        <div class="col-12 col-md-3"><div class="kpi-card <?= $accuracy_class ?>"><h3 class="counter"><?= $avg_accuracy ?>%</h3><p>Avg Accuracy</p></div></div>
    </div>

    <!-- Navigation Cards -->
    <div class="row mt-4 g-4">
        <div class="col-12 col-md-6 col-lg-3"><div class="card card-hover text-center p-4"><a href="manage_reports.php"><i class="fas fa-file-alt"></i></a><p class="mt-3 fw-bold">Manage Reports</p></div></div>
        <div class="col-12 col-md-6 col-lg-3"><div class="card card-hover text-center p-4"><a href="manage_users.php"><i class="fas fa-users-cog"></i></a><p class="mt-3 fw-bold">Manage Users</p></div></div>
        <div class="col-12 col-md-6 col-lg-3"><div class="card card-hover text-center p-4"><a href="ai_performance_dashboard.php"><i class="fas fa-robot"></i></a><p class="mt-3 fw-bold">AI Model Performance</p></div></div>
        <div class="col-12 col-md-6 col-lg-3"><div class="card card-hover text-center p-4"><a href="manage_ai_estimates.php"><i class="fas fa-chart-line"></i></a><p class="mt-3 fw-bold">Manage AI Estimates</p></div></div>
    </div>
</div>

<footer class="mt-5 mb-3">&copy; <?= date('Y'); ?> Your Company. All rights reserved.</footer>

<script>
$(document).ready(function() { 
    $('#performanceTable').DataTable(); 
    // Bootstrap tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })
});

// Animated counters
const counters = document.querySelectorAll('.counter');
counters.forEach(counter => {
    let start = 0;
    const end = parseFloat(counter.innerText);
    const increment = end / 100;
    const interval = setInterval(() => {
        start += increment;
        if(start >= end) start = end;
        counter.innerText = Math.round(start);
        if(start >= end) clearInterval(interval);
    }, 15);
});

// Chart.js
const ctx = document.getElementById('aiChart')?.getContext('2d');
if(ctx){
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [
            { label: 'Accuracy (%)', data: <?= json_encode($accuracy_values) ?>, borderColor: 'green', fill: false, tension:0.3, pointHoverRadius:7 },
            { label: 'MSE', data: <?= json_encode($mse_values) ?>, borderColor: 'red', fill: false, tension:0.3, pointHoverRadius:7 }
        ]
    },
    options: { responsive:true, plugins:{ legend:{ position:'top' } }, scales:{ y:{ beginAtZero:true } } }
});
}
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
