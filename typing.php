<?php
session_start();
include 'db.php';

$sender = $_POST['sender'] ?? ($_SESSION['user'] ?? 'desconhecido');
$receiver = $_POST['receiver'] ?? 'agente';
$is_typing = isset($_POST['is_typing']) ? (int)$_POST['is_typing'] : 0;

$stmt = $conn->prepare("REPLACE INTO typing (sender, receiver, is_typing) VALUES (?, ?, ?)");
$stmt->bind_param("sii", $sender, $receiver, $is_typing);
$stmt->execute();
$stmt->close();

$conn->close();
echo 'ok';
?>