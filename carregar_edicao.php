<?php
session_start();
include('conexao.php');

// Verificar se usuário está logado
if (!isset($_SESSION['id_cliente']) || $_SESSION['tipo_usuario'] != 'cliente') {
    echo json_encode(['success' => false, 'message' => 'Usuário não autorizado.']);
    exit();
}

// Verificar se o ID foi passado
if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID não informado.']);
    exit();
}

$id_agendamento = intval($_GET['id']);
$id_cliente = $_SESSION['id_cliente'];

// DEBUG - verificar se está recebendo os dados
error_log("Carregar edição - ID Agendamento: $id_agendamento, ID Cliente: $id_cliente");

// Buscar dados do agendamento
$sql_agendamento = "SELECT 
    ag.id_agendamento,
    ag.assunto,
    ag.tipo_agendamento,
    ag.id_servico,
    ag.id_agenda,
    a.id_funcionario,
    a.data_ag,
    a.horario
FROM agendamento ag
JOIN agenda a ON ag.id_agenda = a.id_agenda
WHERE ag.id_agendamento = ? AND ag.id_cliente = ? AND ag.status = 'pendente'";

$stmt = mysqli_prepare($id, $sql_agendamento);
mysqli_stmt_bind_param($stmt, "ii", $id_agendamento, $id_cliente);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$agendamento = mysqli_fetch_assoc($result); // CORREÇÃO AQUI

error_log("Resultado da consulta: " . print_r($agendamento, true));

if (!$agendamento) {
    error_log("Agendamento não encontrado");
    echo json_encode(['success' => false, 'message' => 'Agendamento não encontrado.']);
    exit();
}

echo json_encode([
    'success' => true,
    'agendamento' => $agendamento
]);
?>