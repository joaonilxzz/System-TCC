<?php
session_start();
include('conexao.php');

// Verificar se usuário está logado
if (!isset($_SESSION['id_cliente']) || $_SESSION['tipo_usuario'] != 'cliente') {
    echo json_encode(['success' => false, 'message' => 'Usuário não autorizado.']);
    exit();
}

// Verificar se todos os dados foram enviados
if (!isset($_POST['id_agendamento'], $_POST['nota'], $_POST['feedback'])) {
    echo json_encode(['success' => false, 'message' => 'Dados incompletos.']);
    exit();
}

// Coletar e validar dados
$id_agendamento = intval($_POST['id_agendamento']);
$nota = intval($_POST['nota']);
$feedback = mysqli_real_escape_string($id, trim($_POST['feedback']));
$melhorias = isset($_POST['melhorias']) ? mysqli_real_escape_string($id, trim($_POST['melhorias'])) : '';

// Validar nota (1-5)
if ($nota < 1 || $nota > 5) {
    echo json_encode(['success' => false, 'message' => 'Nota deve ser entre 1 e 5.']);
    exit();
}

// Obter o ID do cliente logado da sessão
$id_cliente = $_SESSION['id_cliente'];

// Verificar se o agendamento existe e pertence ao usuário
$sql_verifica = "SELECT id_agendamento FROM agendamento WHERE id_agendamento = ? AND id_cliente = ?";
$stmt_verifica = mysqli_prepare($id, $sql_verifica);
mysqli_stmt_bind_param($stmt_verifica, "ii", $id_agendamento, $id_cliente);
mysqli_stmt_execute($stmt_verifica);
$result_verifica = mysqli_stmt_get_result($stmt_verifica);

if (mysqli_num_rows($result_verifica) == 0) {
    echo json_encode(['success' => false, 'message' => 'Agendamento não encontrado ou não pertence ao usuário.']);
    exit();
}

// Verificar se já existe avaliação para este agendamento
$sql_verifica_avaliacao = "SELECT id_avaliacao FROM avaliacao WHERE id_agendamento = ?";
$stmt_verifica_avaliacao = mysqli_prepare($id, $sql_verifica_avaliacao);
mysqli_stmt_bind_param($stmt_verifica_avaliacao, "i", $id_agendamento);
mysqli_stmt_execute($stmt_verifica_avaliacao);
$result_verifica_avaliacao = mysqli_stmt_get_result($stmt_verifica_avaliacao);

if (mysqli_num_rows($result_verifica_avaliacao) > 0) {
    echo json_encode(['success' => false, 'message' => 'Este agendamento já foi avaliado.']);
    exit();
}

// Inserir avaliação
$sql_avaliacao = "INSERT INTO avaliacao (nota, feedback, melhorias, id_agendamento) VALUES (?, ?, ?, ?)";
$stmt_avaliacao = mysqli_prepare($id, $sql_avaliacao);
mysqli_stmt_bind_param($stmt_avaliacao, "issi", $nota, $feedback, $melhorias, $id_agendamento);

if (mysqli_stmt_execute($stmt_avaliacao)) {
    echo json_encode(['success' => true, 'message' => 'Avaliação registrada com sucesso!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erro ao registrar avaliação: ' . mysqli_error($id)]);
}

// Fechar statements
if (isset($stmt_verifica)) mysqli_stmt_close($stmt_verifica);
if (isset($stmt_verifica_avaliacao)) mysqli_stmt_close($stmt_verifica_avaliacao);
if (isset($stmt_avaliacao)) mysqli_stmt_close($stmt_avaliacao);
?>  