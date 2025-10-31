<?php
include 'db.php';

$conn->set_charset("utf8");

$user = $_GET['user'] ?? null;
$client = $_GET['client'] ?? null;

$where = "1=1"; // Padrão: todas
$params = array();
$types = "";

if ($user) {
    $where = "(sender = ? AND receiver = 'agente') OR (sender = 'agente' AND receiver = ?)";
    $params = array($user, $user);
    $types = "ss";
} elseif ($client) {
    $where = "(sender = ? AND receiver = 'agente') OR (sender = 'agente' AND receiver = ?)";
    $params = array($client, $client);
    $types = "ss";
}

$sql = "SELECT * FROM messages WHERE $where ORDER BY timestamp ASC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$messages = array();
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

header('Content-Type: application/json');
echo json_encode($messages);

$stmt->close();
$conn->close();
?>