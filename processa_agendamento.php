<?php
// processa_agendamento.php
session_start();
include("conexao.php");

// DEBUG: registrar POST e SESSÃO para o error_log (apague em produção)
error_log("=== PROCESSA_AGENDAMENTO INICIADO ===");
error_log("POST: " . print_r($_POST, true));
error_log("SESSION: " . print_r($_SESSION, true));

// Verifica usuário logado como cliente
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'cliente') {
    error_log("Acesso negado - tipo_usuario inválido");
    $_SESSION['erro_agendamento'] = "Acesso negado. Faça login como cliente.";
    header('Location: ../telas/tela_agendar.php');
    exit();
}

// ID do cliente (garanta que a sessão armazene id do usuário em 'id_usuario')
if (isset($_SESSION['id_usuario'])) {
    $id_cliente = intval($_SESSION['id_usuario']);
} elseif (isset($_SESSION['id_cliente'])) {
    $id_cliente = intval($_SESSION['id_cliente']);
} else {
    error_log("ERRO: id do cliente não encontrado na sessão");
    $_SESSION['erro_agendamento'] = "Erro: usuário não identificado.";
    header('Location: ../telas/tela_agendar.php');
    exit();
}

// Verificar se o request é POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("ERRO: Requisição não é POST");
    $_SESSION['erro_agendamento'] = "Dados não foram enviados corretamente (esperado POST).";
    header('Location: ../telas/tela_agendar.php');
    exit();
}

// Campos esperados
$esperados = ['id_agenda', 'id_servico', 'assunto', 'tipo_agendamento'];
$faltando = [];
foreach ($esperados as $c) {
    if (!isset($_POST[$c]) || trim($_POST[$c]) === '') $faltando[] = $c;
}

if (!empty($faltando)) {
    error_log("ERRO: Campos faltando: " . implode(', ', $faltando));
    $_SESSION['erro_agendamento'] = "Campos obrigatórios faltando: " . implode(', ', $faltando);
    header('Location: ../telas/tela_agendar.php');
    exit();
}

// Sanitização / preparação de variáveis
$id_agenda = intval($_POST['id_agenda']);
$id_servico = intval($_POST['id_servico']);
$tipo_agendamento = mysqli_real_escape_string($id, trim($_POST['tipo_agendamento']));
$assunto = mysqli_real_escape_string($id, trim($_POST['assunto']));

error_log("Dados para inserir - agenda:$id_agenda servico:$id_servico cliente:$id_cliente tipo:$tipo_agendamento");

// Verificar disponibilidade do horário
$sql_verifica = "SELECT status_ag FROM agenda WHERE id_agenda = ?";
$stmt_ver = mysqli_prepare($id, $sql_verifica);
mysqli_stmt_bind_param($stmt_ver, "i", $id_agenda);
mysqli_stmt_execute($stmt_ver);
$res_ver = mysqli_stmt_get_result($stmt_ver);
$row = mysqli_fetch_assoc($res_ver);
if (!$row) {
    error_log("ERRO: horario não encontrado id_agenda=$id_agenda");
    $_SESSION['erro_agendamento'] = "Horário inexistente.";
    header('Location: ../telas/tela_agendar.php');
    exit();
}
if ($row['status_ag'] !== 'Disponível') {
    error_log("ERRO: horario não disponível id_agenda=$id_agenda status=".$row['status_ag']);
    $_SESSION['erro_agendamento'] = "Horário não disponível.";
    header('Location: ../telas/tela_agendar.php');
    exit();
}

// Inserir no banco (tabela agendamento: id_agenda, id_cliente, id_servico, tipo_agendamento, assunto, status)
$sql_insert = "INSERT INTO agendamento (id_agenda, id_cliente, id_servico, tipo_agendamento, assunto, status) VALUES (?, ?, ?, ?, ?, ?)";
$stmt_ins = mysqli_prepare($id, $sql_insert);
$status_agendamento = 'pendente'; // ou 'Agendado' conforme sua regra
mysqli_stmt_bind_param($stmt_ins, "iiisss", $id_agenda, $id_cliente, $id_servico, $tipo_agendamento, $assunto, $status_agendamento);

if (!mysqli_stmt_execute($stmt_ins)) {
    $erro = mysqli_error($id);
    error_log("ERRO ao inserir agendamento: " . $erro);
    $_SESSION['erro_agendamento'] = "Erro ao salvar agendamento: " . $erro;
    header('Location: ../telas/tela_agendar.php');
    exit();
}

// ID do novo agendamento
$id_novo = mysqli_insert_id($id);
error_log("Sucesso: id_agendamento inserido = $id_novo");

// Atualizar tabela agenda para indisponível
$sql_up = "UPDATE agenda SET status_ag = 'Indisponível' WHERE id_agenda = ?";
$stmt_up = mysqli_prepare($id, $sql_up);
mysqli_stmt_bind_param($stmt_up, "i", $id_agenda);
mysqli_stmt_execute($stmt_up);

// Guardar referência para o popup
$_SESSION['ultimo_agendamento'] = $id_novo;

// Redirecionar para telalogado com flag pra popup
header("Location: ../telas/telalogado.php?agendamento_sucesso=1");
exit();
?>
