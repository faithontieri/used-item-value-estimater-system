<?php
session_start();
include('db_connect.php');

// ✅ Ensure only admin can access this page
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit;
}

// ✅ Handle report deletion
if (isset($_POST['report_id'])) {
    $report_id = intval($_POST['report_id']);

    try {
        $stmt = $conn->prepare("DELETE FROM ai_estimations WHERE ai_estimation_id = :id");
        $stmt->bindParam(':id', $report_id, PDO::PARAM_INT);
        $stmt->execute();

        // Redirect to refresh the page
        header("Location: manage_reports.php");
        exit;
    } catch (PDOException $e) {
        die("Error deleting report: " . $e->getMessage());
    }
}

// ✅ Fetch AI estimations joined with item and image info
try {
    $stmt = $conn->prepare("
        SELECT 
            e.ai_estimation_id, 
            e.ai_estimation_price_min, 
            e.ai_estimation_price_max, 
            e.ai_estimation_confidence, 
            e.ai_estimation_item_id,
            i.item_title, 
            i.item_brand, 
            img.item_image_path
        FROM ai_estimations e
        JOIN items i ON i.item_id = e.ai_estimation_item_id
        LEFT JOIN item_images img ON img.item_image_item_id = i.item_id
        ORDER BY e.ai_estimation_id DESC
    ");
    $stmt->execute();
    $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching reports: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Valuation Reports</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
<style>
    body {
        background-color: #f4f6f9;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
    h3 {
        color: #333;
        margin-bottom: 25px;
        font-weight: 600;
    }

    /* Table */
    table {
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        background-color: #fff;
    }
    thead {
        background-color: #007bff;
        color: #fff;
    }
    tbody tr:hover {
        background-color: #f1f1f1;
    }
    table img {
        max-width: 90px;
        border-radius: 6px;
    }

    /* Buttons */
    .btn-danger {
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .btn-danger:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
    }

    .back-btn {
        text-align: center;
        margin-top: 30px;
    }
    .back-btn a {
        padding: 10px 25px;
        font-weight: 600;
        border-radius: 5px;
        text-decoration: none;
        transition: all 0.3s;
    }
    .back-btn a:hover {
        transform: scale(1.05);
    }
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

    <h3 class="text-center">Manage Valuation Reports</h3>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Item</th>
                    <th>Brand</th>
                    <th>Image</th>
                    <th>Estimated Price</th>
                    <th>Confidence (%)</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($reports) > 0): ?>
                    <?php foreach ($reports as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['ai_estimation_id']) ?></td>
                            <td><?= htmlspecialchars($r['item_title']) ?></td>
                            <td><?= htmlspecialchars($r['item_brand']) ?></td>
                            <td>
                                <?php if (!empty($r['item_image_path'])): ?>
                                    <img src="<?= htmlspecialchars($r['item_image_path']) ?>" alt="Item Image">
                                <?php else: ?>
                                    <span>No Image</span>
                                <?php endif; ?>
                            </td>
                            <td>$<?= htmlspecialchars($r['ai_estimation_price_min']) ?> - $<?= htmlspecialchars($r['ai_estimation_price_max']) ?></td>
                            <td><?= htmlspecialchars($r['ai_estimation_confidence']) ?>%</td>
                            <td>
                                <form method="post" onsubmit="return confirm('Are you sure you want to delete this report?');">
                                    <input type="hidden" name="report_id" value="<?= $r['ai_estimation_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center">No reports found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
