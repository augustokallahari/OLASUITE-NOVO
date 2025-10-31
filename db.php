<?php
$servername = "10.128.0.10";
$username = "augusto";
$password = "52473400";
$dbname = "chat_db";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}
?>