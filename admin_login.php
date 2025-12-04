<?php
session_start();

// Configuration for PostgreSQL Database
$dsn = "pgsql:host=localhost;dbname=used_item_value_estimator";
$username = "postgres";
$password = "BQfa2050*";

// 1. Database Connection
try {
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed. Please check DSN, username, and password.");
}

$error = "";

// 2. Handle POST Request
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $admin_username = trim($_POST['admin_username']);
    $admin_password = $_POST['admin_password'];

    // 3. Fetch Admin Record
    $stmt = $pdo->prepare("SELECT admin_id, admin_username, admin_password_hash FROM admins WHERE admin_username = :username");
    $stmt->execute(['username' => $admin_username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    // 4. Verify Credentials
    if ($admin && password_verify($admin_password, $admin['admin_password_hash'])) {
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_username'] = $admin['admin_username'];
        header("Location: admin_dashboard.php");
        exit;
    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login | Used Item Value Estimator</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
    /* General Layout */
    body {
        font-family: "Poppins", sans-serif;
        background: #ffffff; /* solid white background */
        height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        margin: 0;
        color: #333;
    }

    .login-container {
        background: #fff;
        padding: 40px;
        border-radius: 15px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.1);
        width: 350px;
        animation: slideDown 0.6s ease-out;
    }

    @keyframes slideDown {
        from { transform: translateY(-40px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    h2 {
        text-align: center;
        margin-bottom: 25px;
        color: #4e54c8;
    }

    form {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .input-group {
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    label {
        flex: 1;
        font-weight: 500;
    }

    input[type="text"],
    input[type="password"] {
        flex: 2;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 8px;
        font-size: 15px;
        outline: none;
        transition: 0.3s;
    }

    input[type="text"]:focus,
    input[type="password"]:focus {
        border-color: #4e54c8;
        box-shadow: 0 0 6px rgba(78,84,200,0.3);
    }

    button[type="submit"] {
        background: #4e54c8;
        color: white;
        border: none;
        padding: 12px;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
        transition: 0.3s;
    }

    button[type="submit"]:hover {
        background: #3c3fb3;
        transform: scale(1.02);
    }

    .tts-button {
        background: none;
        border: none;
        cursor: pointer;
        color: #4e54c8;
        font-size: 1.3em;
        margin-left: 8px;
        transition: 0.2s;
    }

    .tts-button:hover {
        color: #3c3fb3;
        transform: scale(1.2);
    }

    .error {
        color: red;
        text-align: center;
        font-weight: 600;
        margin-top: 15px;
    }

    .footer {
        text-align: center;
        margin-top: 20px;
        font-size: 13px;
        color: #666;
    }

    @media (max-width: 400px) {
        .login-container {
            width: 90%;
            padding: 25px;
        }
    }
</style>
</head>
<body>

<div class="login-container">
    <h2 id="page-title">Admin Login</h2>

    <form method="post" onsubmit="return validateForm();">
        <div class="input-group">
            <label for="admin_username">Username:</label>
            <input type="text" id="admin_username" name="admin_username" required>
            <button type="button" class="tts-button" onclick="speakText('Enter your username')">🔊</button>
        </div>

        <div class="input-group">
            <label for="admin_password">Password:</label>
            <input type="password" id="admin_password" name="admin_password" required>
            <button type="button" class="tts-button" onclick="speakText('Enter your password')">🔊</button>
        </div>

        <button type="submit">Login</button>
    </form>

    <?php if (!empty($error)) : ?>
        <p class="error" id="error-message"><?= htmlspecialchars($error); ?>
        <button type="button" class="tts-button" onclick="speakText('<?= htmlspecialchars($error); ?>')">🔊</button>
        </p>
    <?php endif; ?>

    <div class="footer">&copy; <?= date('Y'); ?> Used Item Value Estimator System</div>
</div>

<script>
// ✅ Text-to-Speech (TTS)
if ('speechSynthesis' in window) {
    function speakText(text) {
        window.speechSynthesis.cancel();
        const utterance = new SpeechSynthesisUtterance(text);
        utterance.lang = 'en-US';
        utterance.rate = 1;
        window.speechSynthesis.speak(utterance);
    }
} else {
    document.querySelectorAll('.tts-button').forEach(btn => btn.style.display = 'none');
}

// ✅ Simple Form Validation
function validateForm() {
    const username = document.getElementById("admin_username").value.trim();
    const password = document.getElementById("admin_password").value.trim();

    if (username === "" || password === "") {
        alert("Please fill in both username and password.");
        speakText("Please fill in both username and password.");
        return false;
    }
    return true;
}
</script>

</body>
</html>
