<?php
session_start();

// Database connection
try {
    $conn = new PDO("pgsql:host=localhost;dbname=used_item_value_estimator", "postgres", "BQfa2050*");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// Handle login
$login_error = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    try {
        $stmt = $conn->prepare("
            SELECT 
                u.user_id, 
                u.user_full_name, 
                l.login_user_name, 
                l.login_password_hash, 
                l.login_rank
            FROM users u
            JOIN logins l ON l.login_user_id = u.user_id
            WHERE u.user_email = :email
        ");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['login_password_hash'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['login_user_name'];
            $_SESSION['fullname'] = $user['user_full_name'];
            $_SESSION['role'] = $user['login_rank'];

            // Log successful login
            $log_stmt = $conn->prepare("
                INSERT INTO user_activity (user_activity_user_id, user_activity_type, user_activity_details)
                VALUES (:uid, 'login_success', :details)
            ");
            $log_stmt->execute([
                ':uid' => $user['user_id'],
                ':details' => json_encode(['email' => $email, 'ip' => $_SERVER['REMOTE_ADDR']])
            ]);

            header("Location: dashboard.php");
            exit();
        } else {
            $login_error = "Invalid email or password.";
        }
    } catch (PDOException $e) {
        $login_error = "Database error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Used Item Value Estimator</title>

<!-- Bootstrap 5 CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">

<style>
body {
    font-family: 'Segoe UI', sans-serif;
    background-color: #ffffff; /* White background */
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
}

.login-card {
    background: #ffffff;
    padding: 40px 30px;
    border-radius: 15px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    width: 350px;
    text-align: center;
    transition: transform 0.3s, box-shadow 0.3s;
}

.login-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.15);
}

.login-card h2 {
    margin-bottom: 25px;
    color: #007bff;
}

input {
    width: 100%;
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 8px;
    border: 1px solid #ccc;
    font-size: 15px;
    transition: border 0.3s;
}

input:focus {
    border-color: #007bff;
    outline: none;
}

button {
    width: 100%;
    padding: 12px;
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
    transition: background 0.3s, transform 0.3s;
}

button:hover {
    background-color: #0056b3;
    transform: scale(1.03);
}

a {
    display: block;
    margin-top: 15px;
    color: #007bff;
    text-decoration: none;
}

a:hover {
    text-decoration: underline;
}

.error-message {
    color: red;
    font-size: 14px;
    margin-bottom: 10px;
}

.footer {
    margin-top: 20px;
    font-size: 12px;
    color: #888;
}
</style>
</head>
<body>

<div class="login-card">
    <h2>Login</h2>

    <?php if ($login_error): ?>
        <div class="error-message"><?= htmlspecialchars($login_error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login"><i class="fas fa-sign-in-alt"></i> Login</button>
    </form>

    <a href="register.php">Create Account</a>
    <div class="footer">&copy; <?= date('Y'); ?> Used Item Value Estimator System</div>
</div>

</body>
</html>
