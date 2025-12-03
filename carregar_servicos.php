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

// Buscar serviços da corretora do funcionário
$sql_servicos = "SELECT s.id_servico, s.nome 
                 FROM servico s
                 JOIN funcionario f ON s.id_corretora = f.id_corretora
                 WHERE f.id_funcionario = ?";
$stmt = mysqli_prepare($id, $sql_servicos);
mysqli_stmt_bind_param($stmt, "i", $id_funcionario);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$servicos = mysqli_fetch_all($result, MYSQLI_ASSOC);

echo json_encode([
    'success' => true,
    'servicos' => $servicos
]);
?>