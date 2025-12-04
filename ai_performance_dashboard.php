<?php
session_start();

// Redirect if not admin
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

// ===== Fetch AI Estimations & Items =====
$performance_data = [];
$labels = [];
$accuracy_values = [];
$mse_values = [];
$sum_accuracy = 0;
$sum_mse = 0;

try {
    $stmt = $pdo->query("
        SELECT 
            ai.ai_estimation_id,
            ai.ai_estimation_price_min,
            ai.ai_estimation_price_max,
            i.item_title,
            i.item_brand,
            i.market_price
        FROM ai_estimations ai
        JOIN items i ON ai.ai_estimation_item_id = i.item_id
        ORDER BY ai.ai_estimation_id DESC
    ");
    $estimations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($estimations) {
        foreach ($estimations as $e) {
            $predicted_avg = ($e['ai_estimation_price_min'] + $e['ai_estimation_price_max']) / 2;
            $market_price = $e['market_price'] ?? $predicted_avg;

            $accuracy = $market_price > 0 ? max(0, 1 - abs($predicted_avg - $market_price) / $market_price) : 0;
            $mse = pow($predicted_avg - $market_price, 2);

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

            $sum_accuracy += $accuracy * 100;
            $sum_mse += $mse;
        }

        $total_estimations = count($estimations);
        $average_accuracy = $total_estimations > 0 ? round($sum_accuracy / $total_estimations, 2) : 0;
        $average_mse = $total_estimations > 0 ? round($sum_mse / $total_estimations, 2) : 0;
    }
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// ===== Function to get card color dynamically =====
function getCardColor($type, $value) {
    if ($type === 'accuracy') {
        return $value >= 80 ? 'bg-success' : ($value >= 50 ? 'bg-warning' : 'bg-danger');
    } elseif ($type === 'mse') {
        return $value <= 50 ? 'bg-success' : ($value <= 100 ? 'bg-warning' : 'bg-danger');
    } else {
        return 'bg-primary';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AI Model Performance Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { font-family: Arial, sans-serif; background: #f4f6f9; margin:0; padding:0; }

/* Navbar */
.navbar { background-color: #fff; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
.navbar-brand { font-weight: bold; color: #007bff; }

/* Container */
.container-card { width: 95%; margin: 30px auto; background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 3px 10px rgba(0,0,0,0.1); }

/* Summary Cards */
.summary-cards { display: flex; gap: 20px; margin-bottom: 30px; flex-wrap: wrap; }
.summary-card { flex: 1; min-width: 180px; color: #fff; padding: 15px 20px; border-radius: 10px; text-align: center; box-shadow: 0 4px 8px rgba(0,0,0,0.1);}
.summary-card h3 { margin: 0; font-size: 1.8rem; }
.summary-card p { margin: 5px 0 0; font-weight: 500; }

/* Table */
table { width: 100%; border-collapse: collapse; }
th, td { padding: 12px; border: 1px solid #ddd; text-align: left;}
th { background-color: #007bff; color: white; }
tr:nth-child(even) { background-color: #f9f9f9; }

/* Buttons */
a.button { padding: 6px 12px; border-radius: 5px; color: #fff; text-decoration: none; margin-right:5px; }
.edit { background: #ffc107; }
.delete { background: #dc3545; }
.back-btn { background: #007bff; }
</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="admin_dashboard.php">Admin Dashboard</a>
        <div class="d-flex align-items-center ms-auto">
            <span class="me-3 fw-bold"><?= htmlspecialchars($_SESSION['admin_username']); ?></span>
            <a href="admin_dashboard.php" class="btn btn-danger">⬅ Dashboard</a>
        </div>
    </div>
</nav>

<div class="container-card">
    <h1 class="text-center mb-4">🤖 AI Model Performance Dashboard</h1>

    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="summary-card <?= getCardColor('primary',0) ?>">
            <h3><?= $total_estimations ?></h3>
            <p>Total Estimations</p>
        </div>
        <div class="summary-card <?= getCardColor('accuracy',$average_accuracy) ?>">
            <h3><?= $average_accuracy ?>%</h3>
            <p>Average Accuracy</p>
        </div>
        <div class="summary-card <?= getCardColor('mse',$average_mse) ?>">
            <h3><?= $average_mse ?></h3>
            <p>Average MSE</p>
        </div>
    </div>

    <!-- Chart -->
    <canvas id="performanceChart" height="120"></canvas>

    <br><br>

    <!-- Table -->
    <table class="table table-bordered table-hover align-middle">
        <thead>
            <tr>
                <th>#</th>
                <th>Item</th>
                <th>Predicted Avg (KES)</th>
                <th>Accuracy (%)</th>
                <th>MSE</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (!empty($performance_data)): ?>
            <?php foreach ($performance_data as $i => $p): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= htmlspecialchars($p['item']) ?></td>
                <td><?= number_format($p['predicted_avg'], 2) ?></td>
                <td><?= number_format($p['accuracy'], 2) ?></td>
                <td><?= number_format($p['mse'], 2) ?></td>
                <td>
                    <a href="edit_ai_estimate.php?id=<?= $p['id'] ?>" class="button edit">Edit</a>
                    <a href="delete_ai_estimate.php?id=<?= $p['id'] ?>" class="button delete"
                       onclick="return confirm('Are you sure you want to delete this estimate?');">Delete</a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="6" style="text-align:center;">No estimation data available.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>

    <br>
    <a href="admin_dashboard.php" class="button back-btn">← Back</a>
</div>

<script>
new Chart(document.getElementById('performanceChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [
            {
                label: 'Accuracy (%)',
                data: <?= json_encode($accuracy_values) ?>,
                borderColor: 'green',
                fill: false,
                tension: 0.3
            },
            {
                label: 'MSE',
                data: <?= json_encode($mse_values) ?>,
                borderColor: 'red',
                fill: false,
                tension: 0.3
            }
        ]
    },
    options: {
        responsive: true,
        plugins: { 
            title: { display: true, text: 'AI Estimation Performance per Item' },
            legend: { position: 'top' } 
        },
        scales: { y: { beginAtZero: true } }
    }
});
</script>

</body>
</html>
