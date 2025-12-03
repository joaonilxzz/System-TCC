<?php
session_start();
include('conexao.php');

// Verificar se usuário está logado
if (!isset($_SESSION['id_cliente']) || $_SESSION['tipo_usuario'] != 'cliente') {
    echo json_encode(['success' => false, 'message' => 'Usuário não autorizado.']);
    exit();
}

// Verificar se o ID do agendamento foi enviado
if (!isset($_POST['id_agendamento'])) {
    echo json_encode(['success' => false, 'message' => 'ID do agendamento não informado.']);
    exit();
}

$id_agendamento = intval($_POST['id_agendamento']);
$id_cliente = $_SESSION['id_cliente'];

// Verificar se o agendamento existe e pertence ao usuário
$sql_verifica = "SELECT id_agendamento FROM agendamento WHERE id_agendamento = ? AND id_cliente = ? AND status = 'pendente'";
$stmt_verifica = mysqli_prepare($id, $sql_verifica);
mysqli_stmt_bind_param($stmt_verifica, "ii", $id_agendamento, $id_cliente);
mysqli_stmt_execute($stmt_verifica);
$result_verifica = mysqli_stmt_get_result($stmt_verifica);

if (mysqli_num_rows($result_verifica) == 0) {
    echo json_encode(['success' => false, 'message' => 'Agendamento não encontrado ou já finalizado.']);
    exit();
}

// Atualizar status para concluído
$sql_update = "UPDATE agendamento SET status = 'concluido' WHERE id_agendamento = ?";
$stmt_update = mysqli_prepare($id, $sql_update);
mysqli_stmt_bind_param($stmt_update, "i", $id_agendamento);

if (mysqli_stmt_execute($stmt_update)) {
    echo json_encode(['success' => true, 'message' => 'Agendamento finalizado com sucesso!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao finalizar agendamento: ' . mysqli_error($id)]);
}

mysqli_stmt_close($stmt_verifica);
mysqli_stmt_close($stmt_update);
?>