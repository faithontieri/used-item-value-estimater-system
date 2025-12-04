<?php
session_start();
if(!isset($_SESSION['user_id'])) exit;

$user_id = $_SESSION['user_id'];

try {
    $conn = new PDO("pgsql:host=localhost;dbname=used_item_value_estimator", "postgres", "BQfa2050*");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Get unread count
    $stmt = $conn->prepare("SELECT COUNT(*) AS unread_count FROM notifications WHERE notification_user_id = :uid AND notification_is_read = FALSE");
    $stmt->execute([':uid'=>$user_id]);
    $unread_count = $stmt->fetchColumn();

    // Get latest 10 notifications
    $stmt2 = $conn->prepare("SELECT * FROM notifications WHERE notification_user_id = :uid ORDER BY notification_created_at DESC LIMIT 10");
    $stmt2->execute([':uid'=>$user_id]);
    $notifications = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['unread_count'=>$unread_count, 'notifications'=>$notifications]);

} catch(PDOException $e) {
    echo json_encode(['unread_count'=>0,'notifications'=>[]]);
}
?>
