<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Connect to PostgreSQL
try {
    $pdo = new PDO("pgsql:host=localhost;dbname=used_item_value_estimator", "postgres", "BQfa2050*");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// Fetch all categories dynamically
try {
    $categoryStmt = $pdo->query("SELECT item_category_id, item_category_name FROM item_category ORDER BY item_category_id");
    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Failed to fetch categories: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_SESSION['user_id'];
    $item_name = $_POST['item_name'];
    $brand = $_POST['brand'];
    $category = $_POST['category'];
    $purchase_year = $_POST['purchase_year'];
    $condition = $_POST['condition'];
    $description = $_POST['description'];

    // Handle image upload
    $image_path = null;
    if (!empty($_FILES['image']['name'])) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);

        $image_path = $target_dir . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
    }

    try {
        // Insert the item
        $stmt = $pdo->prepare("
            INSERT INTO items (item_user_id, item_category_id, item_title, item_brand, item_purchase_year, item_condition_code, item_description)
            VALUES (:user_id, :category, :title, :brand, :year, :condition, :description)
            RETURNING item_id
        ");
        $stmt->execute([
            ':user_id' => $user_id,
            ':category' => $category,
            ':title' => $item_name,
            ':brand' => $brand,
            ':year' => $purchase_year ?: null,
            ':condition' => $condition,
            ':description' => $description
        ]);
        $item_id = $stmt->fetchColumn();

        // If an image was uploaded, store it
        if ($image_path) {
            $imgStmt = $pdo->prepare("
                INSERT INTO item_images (item_image_item_id, item_image_path)
                VALUES (:item_id, :path)
            ");
            $imgStmt->execute([
                ':item_id' => $item_id,
                ':path' => $image_path
            ]);
        }

        // Redirect to AI estimation page
        header("Location: ai_estimate.php?item_id=" . $item_id);
        exit;

    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Upload Used Item</title>
<style>
    body {
        font-family: 'Poppins', sans-serif;
        background: #f4f7fc;
        display: flex;
        justify-content: center;
        align-items: center;
        min-height: 100vh;
        padding: 20px;
    }
    .form-container {
        background: white;
        width: 450px;
        padding: 25px 30px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }
    h2 {
        text-align: center;
        color: #333;
        margin-bottom: 20px;
    }
    input, select, textarea {
        width: 100%;
        padding: 10px;
        margin: 6px 0;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 15px;
        box-sizing: border-box;
    }
    button {
        width: 100%;
        background: #007bff;
        color: white;
        border: none;
        padding: 10px;
        border-radius: 6px;
        font-size: 16px;
        cursor: pointer;
        transition: 0.3s;
    }
    button:hover { background: #0056b3; }
    a.back-link {
        display: inline-block;
        margin-top: 10px;
        text-decoration: none;
        color: #007bff;
        text-align: center;
        width: 100%;
        font-weight: bold;
    }
    .error { color: red; text-align: center; font-weight: bold; margin-bottom: 10px; }
    .image-preview {
        margin: 10px 0;
        max-width: 100%;
        max-height: 200px;
        display: none;
        border-radius: 6px;
    }
</style>

<script>
function validateForm() {
    const form = document.forms["uploadForm"];
    if (form["category"].value === "") {
        alert("Please select a category!");
        return false;
    }
    if (form["item_name"].value.trim() === "") {
        alert("Item name is required!");
        return false;
    }
    return true;
}

function previewImage(event) {
    const preview = document.getElementById('imgPreview');
    preview.src = URL.createObjectURL(event.target.files[0]);
    preview.style.display = 'block';
}
</script>
</head>
<body>

<div class="form-container">
    <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>

    <form name="uploadForm" method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
        <h2>Upload Used Item</h2>

        <input type="text" name="item_name" placeholder="Item Name" required><br>
        <input type="text" name="brand" placeholder="Brand"><br>

        <select name="category" required>
            <option value="">-- Select Category --</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['item_category_id'] ?>"><?= htmlspecialchars($cat['item_category_name']) ?></option>
            <?php endforeach; ?>
        </select><br>

        <input type="number" name="purchase_year" placeholder="Purchase Year"><br>

        <select name="condition" required>
            <option value="New">New</option>
            <option value="Used">Used</option>
            <option value="Fair">Fair</option>
            <option value="Poor">Poor</option>
        </select><br>

        <textarea name="description" placeholder="Item Description"></textarea><br>
        <input type="file" name="image" accept="image/*" onchange="previewImage(event)"><br>
        <img id="imgPreview" class="image-preview" alt="Image Preview"><br>

        <button type="submit" name="upload">Submit</button>
        <a href="dashboard.php" class="back-link">← Back to Dashboard</a>
    </form>
</div>

</body>
</html>
