<?php
session_start();
include('conexao.php');

// Verificar se usuário está logado
if (!isset($_SESSION['id_cliente']) || $_SESSION['tipo_usuario'] != 'cliente') {
    echo json_encode(['success' => false, 'message' => 'Usuário não autorizado.']);
    exit();
}

// Verificar se o ID do funcionário foi passado
if (!isset($_GET['id_funcionario'])) {
    echo json_encode(['success' => false, 'message' => 'ID do funcionário não informado.']);
    exit();
}

$id_funcionario = intval($_GET['id_funcionario']);

// Buscar agenda atual do agendamento (para selecionar o atual)
$agendaAtual = null;
if (isset($_GET['id_agendamento'])) {
    $id_agendamento = intval($_GET['id_agendamento']);
    $sql_atual = "SELECT a.id_agenda, a.data_ag, a.horario 
                  FROM agenda a 
                  JOIN agendamento ag ON a.id_agenda = ag.id_agenda 
                  WHERE ag.id_agendamento = ?";
    $stmt_atual = mysqli_prepare($id, $sql_atual);
    mysqli_stmt_bind_param($stmt_atual, "i", $id_agendamento);
    mysqli_stmt_execute($stmt_atual);
    $result_atual = mysqli_stmt_get_result($stmt_atual);
    $agendaAtual = mysqli_fetch_assoc($result_atual);
}

// Buscar horários disponíveis
$sql_horarios = "SELECT id_agenda, data_ag, horario, status_ag 
                 FROM agenda 
                 WHERE id_funcionario = ? 
                 AND status_ag = 'Disponível' 
                 AND (data_ag > CURDATE() OR (data_ag = CURDATE() AND horario > CURTIME()))
                 ORDER BY data_ag, horario";
$stmt = mysqli_prepare($id, $sql_horarios);
mysqli_stmt_bind_param($stmt, "i", $id_funcionario);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$horarios = mysqli_fetch_all($result, MYSQLI_ASSOC);

echo json_encode([
    'success' => true,
    'horarios' => $horarios,
    'agendaAtual' => $agendaAtual
]);
?>