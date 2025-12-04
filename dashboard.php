<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - Used Item Value Estimator</title>

<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* ---------- Reset & Body ---------- */
body {
    font-family: 'Poppins', sans-serif;
    background-color: #f5f6fa;
    margin: 0;
    padding: 0;
    min-height: 100vh;
}

/* ---------- Top Navbar ---------- */
header {
    background: #0984e3;
    color: white;
    padding: 15px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    position: sticky;
    top: 0;
    z-index: 100;
}

header .logo {
    font-size: 22px;
    font-weight: 700;
}

header nav a {
    color: white;
    text-decoration: none;
    margin-left: 20px;
    font-weight: 500;
    transition: transform 0.2s, color 0.2s;
}

header nav a:hover {
    color: #ffeaa7;
    transform: translateY(-3px);
}

/* ---------- Container ---------- */
.container {
    background: #ffffff;
    padding: 40px 50px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.1);
    max-width: 900px;
    margin: 30px auto;
    text-align: center;
    animation: fadeIn 1s ease-in-out;
}

/* ---------- FadeIn Animation ---------- */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-20px); }
    to { opacity: 1; transform: translateY(0); }
}

/* ---------- Welcome Text ---------- */
h1 {
    color: #2d3436;
    font-size: 28px;
    margin-bottom: 10px;
    transition: transform 1s ease, color 1s ease;
}

.greeting {
    font-size: 18px;
    color: #636e72;
    margin-bottom: 30px;
}

/* ---------- Dashboard Cards ---------- */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 20px;
}

.card {
    background: #0984e3;
    color: white;
    padding: 25px 20px;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transition: transform 0.3s, box-shadow 0.3s, background 0.3s;
    cursor: pointer;
    text-align: center;
}

.card i {
    font-size: 28px;
    margin-bottom: 10px;
}

.card h3 {
    margin: 10px 0;
}

.card p {
    font-size: 14px;
    color: #dfe6e9;
}

.card:hover {
    transform: translateY(-7px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    background: #74b9ff;
}

/* ---------- Responsive ---------- */
@media (max-width: 600px) {
    .container { padding: 30px 20px; }
    header nav a { margin-left: 10px; font-size: 14px; }
}
</style>
</head>
<body>

<!-- ---------- Top Navbar ---------- -->
<header>
    <div class="logo">User Dashboard</div>
    <nav>
        <a href="upload_item.php"><i class="fas fa-upload"></i> Upload</a>
        <a href="ai_estimate.php"><i class="fas fa-robot"></i> AI Estimate</a>
        <a href="reports.php"><i class="fas fa-file-alt"></i> Reports</a>
        <a href="notifications.php"><i class="fas fa-bell"></i> Notifications</a>
        <?php if ($_SESSION['role'] == 'admin') echo '<a href="admin_dashboard.php"><i class="fas fa-user-shield"></i> Admin</a>'; ?>
        <a href="logout.php" id="logoutBtn" style="background-color: #d63031; color: white; padding: 8px 12px; border-radius: 5px; text-decoration: none; font-weight: 500; transition: background 0.3s;"> 
    <i class="fas fa-sign-out-alt"></i> Logout
</a>

<script>
const btn = document.getElementById('logoutBtn');
btn.addEventListener('mouseenter', () => { btn.style.backgroundColor = '#ff7675'; });
btn.addEventListener('mouseleave', () => { btn.style.backgroundColor = '#d63031'; });
</script>

    </nav>
</header>

<!-- ---------- Dashboard Container ---------- -->
<div class="container">
    <h1 id="welcomeText">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?> 👋</h1>
    <p class="greeting" id="greetingMsg">Loading your personalized dashboard...</p>

    <div class="dashboard-grid">
        <div class="card" onclick="window.location='upload_item.php'">
            <i class="fas fa-upload"></i>
            <h3>Upload Item</h3>
            <p>Submit new items for estimation.</p>
        </div>
        <div class="card" onclick="window.location='ai_estimate.php'">
            <i class="fas fa-robot"></i>
            <h3>AI Estimation</h3>
            <p>Get AI-driven value estimates.</p>
        </div>
        <div class="card" onclick="window.location='reports.php'">
            <i class="fas fa-file-alt"></i>
            <h3>Reports</h3>
            <p>View uploaded items and history.</p>
        </div>
        <div class="card" onclick="window.location='notifications.php'">
            <i class="fas fa-bell"></i>
            <h3>Notifications</h3>
            <p>Check important updates here.</p>
        </div>
        <?php if ($_SESSION['role'] == 'admin'): ?>
        <div class="card" onclick="window.location='admin_dashboard.php'">
            <i class="fas fa-user-shield"></i>
            <h3>Admin Panel</h3>
            <p>Manage users and system settings.</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// ---------- Dynamic Greeting ----------
document.addEventListener("DOMContentLoaded", () => {
    const greeting = document.getElementById("greetingMsg");
    const hours = new Date().getHours();
    let message = "";

    if (hours < 12) {
        message = "☀️ Good morning! Ready to estimate some items?";
    } else if (hours < 18) {
        message = "🌞 Good afternoon! Let's check your reports or upload new items.";
    } else {
        message = "🌙 Good evening! Review your progress before logging out.";
    }
    // Typing effect
    let i = 0;
    greeting.textContent = '';
    function typeWriter() {
        if (i < message.length) {
            greeting.textContent += message.charAt(i);
            i++;
            setTimeout(typeWriter, 30);
        }
    }
    typeWriter();

    // Animate welcome text
    const welcomeText = document.getElementById("welcomeText");
    welcomeText.style.transition = "transform 1s ease, color 1s ease";
    setTimeout(() => {
        welcomeText.style.transform = "scale(1.05)";
        welcomeText.style.color = "#0984e3";
    }, 500);
});
</script>

</body>
</html>
