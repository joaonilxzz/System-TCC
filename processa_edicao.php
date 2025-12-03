<?php
session_start();
include('conexao.php');

// Headers para JSON
header('Content-Type: application/json');

// DEBUG - verificar dados recebidos
error_log("=== PROCESSAR EDIÇÃO ===");
error_log("POST recebido: " . print_r($_POST, true));

try {
    // Verificar se usuário está logado
    if (!isset($_SESSION['id_cliente']) || $_SESSION['tipo_usuario'] != 'cliente') {
        throw new Exception('Usuário não autorizado.');
    }

    // Verificar se todos os dados foram enviados
    $campos_obrigatorios = ['id_agendamento', 'data', 'servico', 'horario', 'tipo_agendamento', 'assunto'];
    foreach ($campos_obrigatorios as $campo) {
        if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
            throw new Exception("Campo {$campo} não informado.");
        }
    }

    $id_agendamento = intval($_POST['id_agendamento']);
    $id_servico = intval($_POST['servico']);
    $id_agenda = intval($_POST['horario']);
    $tipo_agendamento = mysqli_real_escape_string($id, $_POST['tipo_agendamento']);
    $assunto = mysqli_real_escape_string($id, trim($_POST['assunto']));
    $id_cliente = $_SESSION['id_cliente'];

    error_log("Dados processados:");
    error_log("- ID Agendamento: $id_agendamento");
    error_log("- ID Servico: $id_servico");
    error_log("- ID Agenda: $id_agenda");
    error_log("- Tipo: $tipo_agendamento");
    error_log("- ID Cliente: $id_cliente");

    // VERIFICAR TODOS OS SERVIÇOS EXISTENTES NO BANCO
    error_log("=== VERIFICANDO SERVIÇOS NO BANCO ===");
    $sql_todos_servicos = "SELECT id_servico, nome FROM servico";
    $result_todos = mysqli_query($id, $sql_todos_servicos);
    $todos_servicos = mysqli_fetch_all($result_todos, MYSQLI_ASSOC);
    error_log("Todos os serviços no banco: " . print_r($todos_servicos, true));

    // VERIFICAR SE O SERVIÇO EXISTE - DEBUG DETALHADO
    $sql_verifica_servico = "SELECT id_servico, nome FROM servico WHERE id_servico = ?";
    $stmt_servico = mysqli_prepare($id, $sql_verifica_servico);
    
    if (!$stmt_servico) {
        throw new Exception('Erro no prepare do serviço: ' . mysqli_error($id));
    }
    
    mysqli_stmt_bind_param($stmt_servico, "i", $id_servico);
    mysqli_stmt_execute($stmt_servico);
    $result_servico = mysqli_stmt_get_result($stmt_servico);
    $servico_encontrado = mysqli_fetch_assoc($result_servico);

    error_log("Busca por ID $id_servico: " . print_r($servico_encontrado, true));

    if (!$servico_encontrado) {
        error_log("SERVIÇO NÃO ENCONTRADO! ID buscado: $id_servico");
        throw new Exception("Serviço selecionado não existe. ID: $id_servico");
    }

    error_log("Serviço encontrado: " . $servico_encontrado['nome']);

    // Verificar se o agendamento existe e pertence ao usuário
    $sql_verifica = "SELECT id_agendamento FROM agendamento WHERE id_agendamento = ? AND id_cliente = ?";
    $stmt_verifica = mysqli_prepare($id, $sql_verifica);
    
    if (!$stmt_verifica) {
        throw new Exception('Erro no prepare da verificação: ' . mysqli_error($id));
    }
    
    mysqli_stmt_bind_param($stmt_verifica, "ii", $id_agendamento, $id_cliente);
    mysqli_stmt_execute($stmt_verifica);
    $result_verifica = mysqli_stmt_get_result($stmt_verifica);

    if (mysqli_num_rows($result_verifica) == 0) {
        throw new Exception('Agendamento não encontrado.');
    }

    // VERIFICAR SE A AGENDA EXISTE
    $sql_verifica_agenda = "SELECT id_agenda FROM agenda WHERE id_agenda = ?";
    $stmt_agenda = mysqli_prepare($id, $sql_verifica_agenda);
    mysqli_stmt_bind_param($stmt_agenda, "i", $id_agenda);
    mysqli_stmt_execute($stmt_agenda);
    $result_agenda = mysqli_stmt_get_result($stmt_agenda);

    if (mysqli_num_rows($result_agenda) == 0) {
        throw new Exception('Horário selecionado não existe.');
    }

    error_log("Serviço e agenda validados com sucesso!");

    // ATUALIZAÇÃO
    $sql_update = "UPDATE agendamento SET id_servico = ?, id_agenda = ?, tipo_agendamento = ?, assunto = ? WHERE id_agendamento = ?";
    $stmt_update = mysqli_prepare($id, $sql_update);
    
    if (!$stmt_update) {
        throw new Exception('Erro no prepare do update: ' . mysqli_error($id));
    }
    
    mysqli_stmt_bind_param($stmt_update, "iissi", $id_servico, $id_agenda, $tipo_agendamento, $assunto, $id_agendamento);

    if (mysqli_stmt_execute($stmt_update)) {
        $affected_rows = mysqli_affected_rows($id);
        error_log("Update executado. Linhas afetadas: $affected_rows");
        
        if ($affected_rows > 0) {
            error_log("Agendamento atualizado com sucesso!");
            echo json_encode(['success' => true, 'message' => 'Agendamento atualizado com sucesso!']);
        } else {
            echo json_encode(['success' => true, 'message' => 'Agendamento mantido sem alterações.']);
        }
    } else {
        throw new Exception('Erro ao executar update: ' . mysqli_stmt_error($stmt_update));
    }

} catch (Exception $e) {
    error_log("ERRO: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?> 