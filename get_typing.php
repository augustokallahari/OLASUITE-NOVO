<?php
include 'db.php';

$sender = $_GET['sender'] ?? '';
$receiver = $_GET['receiver'] ?? '';

if ($sender && $receiver) {
    $stmt = $conn->prepare("SELECT is_typing FROM typing WHERE sender = ? AND receiver = ? AND last_update > DATE_SUB(NOW(), INTERVAL 10 SECOND)");
    $stmt->bind_param("ss", $sender, $receiver);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $is_typing = $row ? (bool)$row['is_typing'] : false;
    $stmt->close();
} else {
    $is_typing = false;
}

header('Content-Type: application/json');
echo json_encode(['is_typing' => $is_typing]);

$conn->close();
?>