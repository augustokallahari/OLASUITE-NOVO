<?php
session_start();
include 'db.php';

if ($_POST['name'] && $_POST['phone']) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];

    $_SESSION['user'] = $name;
    $_SESSION['phone'] = $phone;

    // Salva ou atualiza no banco
    $stmt = $conn->prepare("INSERT INTO users (name, phone) VALUES (?, ?) ON DUPLICATE KEY UPDATE phone = ?");
    $stmt->bind_param("sss", $name, $phone, $phone);
    $stmt->execute();
    $stmt->close();
}

$conn->close();
echo 'ok';
?>