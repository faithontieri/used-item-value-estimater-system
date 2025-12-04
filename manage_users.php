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
    die("Database connection failed: " . $e->getMessage());
}

$message = "";
if (isset($_GET['delete'])) {
    $user_id = intval($_GET['delete']);
    try {
        $pdo->prepare("DELETE FROM logins WHERE login_user_id = :uid")->execute([':uid' => $user_id]);
        $pdo->prepare("DELETE FROM users WHERE user_id = :uid")->execute([':uid' => $user_id]);
        $message = "User deleted successfully.";
    } catch (PDOException $e) {
        $message = "Error deleting user: " . $e->getMessage();
    }
}

$stmt = $pdo->query("
    SELECT 
        u.user_id,
        u.user_full_name,
        u.user_email,
        u.user_phone,
        l.login_user_name,
        l.login_rank,
        u.user_created_at
    FROM users u
    LEFT JOIN logins l ON u.user_id = l.login_user_id
    ORDER BY u.user_id DESC
");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users</title>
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

    /* Buttons */
    .btn-danger {
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .btn-danger:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px rgba(0,0,0,0.15);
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

    /* Alerts */
    .alert {
        border-radius: 8px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }

    /* Header */
    h3 {
        color: #333;
        font-weight: 600;
    }

    /* Footer/back button */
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
<div class="container mt-5">

    <h3 class="text-center mb-4">Manage Registered Users</h3>

    <?php if (!empty($message)): ?>
        <div class="alert alert-info text-center"><?= htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Username</th>
                    <th>Rank</th>
                    <th>Registered On</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users): ?>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= htmlspecialchars($u['user_id']); ?></td>
                            <td><?= htmlspecialchars($u['user_full_name']); ?></td>
                            <td><?= htmlspecialchars($u['user_email']); ?></td>
                            <td><?= htmlspecialchars($u['user_phone']); ?></td>
                            <td><?= htmlspecialchars($u['login_user_name']); ?></td>
                            <td><?= htmlspecialchars($u['login_rank']); ?></td>
                            <td><?= htmlspecialchars($u['user_created_at']); ?></td>
                            <td>
                                <a href="?delete=<?= $u['user_id']; ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Are you sure you want to delete this user?');">
                                   <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center">No users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
