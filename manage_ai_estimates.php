<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

try {
    $pdo = new PDO("pgsql:host=localhost;dbname=used_item_value_estimator", "postgres", "BQfa2050*");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// Fetch all AI estimations with item info
$stmt = $pdo->query("
    SELECT ai.ai_estimation_id, i.item_title, i.item_brand, ai.ai_estimation_price_min, ai.ai_estimation_price_max,
           ai.ai_estimation_confidence, ai.ai_estimation_depreciation, ai.ai_estimation_notes
    FROM ai_estimations ai
    JOIN items i ON ai.ai_estimation_item_id = i.item_id
    ORDER BY ai.ai_estimation_id DESC
");
$estimations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage AI Estimates</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
<style>
    body {
        background-color: #f4f6f9;
        font-family: 'Segoe UI', sans-serif;
    }

    /* Navbar */
    .navbar {
        background-color: #fff;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    .navbar-brand {
        font-weight: bold;
        color: #007bff;
    }

    /* Container */
    .container-card {
        background: #fff;
        padding: 25px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        margin-top: 40px;
    }

    /* Header */
    h2 {
        color: #333;
        font-weight: 600;
        margin-bottom: 25px;
    }

    /* Table */
    table {
        background-color: #fff;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    thead {
        background-color: #007bff;
        color: white;
    }
    tbody tr:hover {
        background-color: #f1f1f1;
    }
    /* Zebra striping */
    tbody tr:nth-child(odd) {
        background-color: #f9f9f9;
    }
    tbody tr:nth-child(even) {
        background-color: #ffffff;
    }

    /* Buttons */
    .btn-primary, .btn-danger, .btn-secondary {
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .btn-primary:hover, .btn-danger:hover, .btn-secondary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    }

    /* Actions buttons hover */
    .btn-primary:hover { background-color: #0056b3; }
    .btn-danger:hover { background-color: #c82333; }

</style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="admin_dashboard.php">Admin Dashboard</a>
        <div class="d-flex align-items-center ms-auto">
            <span class="me-3 fw-bold"><?= htmlspecialchars($_SESSION['admin_username']); ?></span>
            <a href="admin_dashboard.php" class="btn btn-danger">⬅ Back to Dashboard</a>
        </div>
    </div>
</nav>

<!-- Page Content -->
<div class="container container-card">
    <h2 class="text-center">Manage AI Estimates</h2>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Min Price (KES)</th>
                    <th>Max Price (KES)</th>
                    <th>Confidence (%)</th>
                    <th>Depreciation (%)</th>
                    <th>Notes</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($estimations as $i => $e): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= htmlspecialchars($e['item_title'].' ('.$e['item_brand'].')') ?></td>
                    <td><?= number_format($e['ai_estimation_price_min'],2) ?></td>
                    <td><?= number_format($e['ai_estimation_price_max'],2) ?></td>
                    <td><?= number_format($e['ai_estimation_confidence'],1) ?></td>
                    <td><?= number_format($e['ai_estimation_depreciation'],1) ?></td>
                    <td><?= htmlspecialchars($e['ai_estimation_notes']) ?></td>
                    <td>
                        <a href="edit_ai_estimate.php?id=<?= $e['ai_estimation_id'] ?>" class="btn btn-sm btn-primary" data-bs-toggle="tooltip" title="Edit this estimate">
                            <i class="fas fa-edit"></i>
                        </a>
                        <a href="delete_ai_estimate.php?id=<?= $e['ai_estimation_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')" data-bs-toggle="tooltip" title="Delete this estimate">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Enable tooltips
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
    tooltipTriggerList.forEach(t => new bootstrap.Tooltip(t))
</script>

</body>
</html>
