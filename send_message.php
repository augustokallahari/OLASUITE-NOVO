<?php
session_start();
include 'db.php';

$sender = $_POST['sender'] ?? ($_SESSION['user'] ?? 'desconhecido');
$receiver = $_POST['receiver'] ?? 'agente'; // Padrão para cliente
$message = $_POST['message'] ?? '';

if ($sender && $receiver && $message) {
    $stmt = $conn->prepare("INSERT INTO messages (sender, receiver, message) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $sender, $receiver, $message);
    $stmt->execute();
    $stmt->close();
}

$conn->close();
?>