<?php
include 'db.php';

$conn->set_charset("utf8");

$sql = "SELECT u.name, u.phone, 
               MAX(m.timestamp) as last_time, 
               LEFT(m.message, 50) as preview 
        FROM users u 
        LEFT JOIN messages m ON (u.name = m.sender OR u.name = m.receiver) 
        WHERE u.name != 'agente' 
        GROUP BY u.name 
        ORDER BY last_time DESC";

$result = $conn->query($sql);
$clients = array();

while ($row = $result->fetch_assoc()) {
    $row['last_time'] = date('H:i', strtotime($row['last_time'])); // Formato hora:min
    $clients[] = $row;
}

header('Content-Type: application/json');
echo json_encode($clients);

$conn->close();
?>