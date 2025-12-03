<?php
session_start();
include("../php/conexao.php");

if (!isset($_SESSION['id_funcionario'])) {
    exit;
}

$id_funcionario = $_SESSION['id_funcionario'];

// Buscar eventos da agenda
$sql = "SELECT id_agenda, data_ag, horario, status_ag 
        FROM agenda 
        WHERE id_funcionario = ? 
        AND CONCAT(data_ag, ' ', horario) >= NOW()
        ORDER BY data_ag, horario";

$stmt = mysqli_prepare($id, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_funcionario);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$events = [];

while ($row = mysqli_fetch_assoc($result)) {
    $events[] = [
        'id' => $row['id_agenda'],
        'title' => $row['status_ag'],
        'start' => $row['data_ag'] . 'T' . $row['horario'],
        'allDay' => false
    ];
}

header('Content-Type: application/json');
echo json_encode($events);
?>