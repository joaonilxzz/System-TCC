<?php
session_start();
include('conexao.php');

header('Content-Type: application/json');

if (!isset($_SESSION['id_cliente'])) {
    echo json_encode(['success' => false, 'message' => 'Usuário não autenticado']);
    exit;
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID do agendamento não fornecido']);
    exit;
}

$id_agendamento = $_GET['id'];
$id_cliente = $_SESSION['id_cliente'];

try {
    // Verificar se o agendamento pertence ao cliente
    $sql_verifica = "SELECT id_agendamento FROM agendamento WHERE id_agendamento = ? AND id_cliente = ? AND status = 'pendente'";
    $stmt_verifica = mysqli_prepare($id, $sql_verifica);
    mysqli_stmt_bind_param($stmt_verifica, "ii", $id_agendamento, $id_cliente);
    mysqli_stmt_execute($stmt_verifica);
    $result_verifica = mysqli_stmt_get_result($stmt_verifica);
    
    if (mysqli_num_rows($result_verifica) === 0) {
        echo json_encode(['success' => false, 'message' => 'Agendamento não encontrado ou não pode ser cancelado']);
        exit;
    }
    
    // Atualizar o status para cancelado
    $sql_cancelar = "UPDATE agendamento SET status = 'cancelado' WHERE id_agendamento = ?";
    $stmt_cancelar = mysqli_prepare($id, $sql_cancelar);
    mysqli_stmt_bind_param($stmt_cancelar, "i", $id_agendamento);
    
    if (mysqli_stmt_execute($stmt_cancelar)) {
        echo json_encode(['success' => true, 'message' => 'Agendamento cancelado com sucesso']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Erro ao cancelar agendamento']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Erro: ' . $e->getMessage()]);
}
?>