<?php
include("conexao.php");

// ativar erros
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (
    isset($_POST['id_agendamento']) &&
    isset($_POST['id_agenda']) &&
    isset($_POST['assunto']) &&
    isset($_POST['tipo']) &&
    isset($_POST['data_ag']) &&
    isset($_POST['horario'])
) {

    $id_agendamento = $_POST['id_agendamento'];
    $id_agenda = $_POST['id_agenda'];
    $assunto = $_POST['assunto'];
    $tipo = $_POST['tipo'];
    $data = $_POST['data_ag'];
    $hora = $_POST['horario'];

    // --- Atualizar agendamento
    $sql1 = "UPDATE agendamento 
             SET assunto = ?, tipo_agendamento = ?
             WHERE id_agendamento = ?";

    $stmt1 = mysqli_prepare($id, $sql1);
    mysqli_stmt_bind_param($stmt1, "ssi", $assunto, $tipo, $id_agendamento);
    mysqli_stmt_execute($stmt1);

    // --- Atualizar agenda
    $sql2 = "UPDATE agenda 
             SET data_ag = ?, horario = ?
             WHERE id_agenda = ?";

    $stmt2 = mysqli_prepare($id, $sql2);
    mysqli_stmt_bind_param($stmt2, "ssi", $data, $hora, $id_agenda);
    mysqli_stmt_execute($stmt2);

    header("Location: meus_agendamentos.php?edit=ok");
    exit;
}

echo "Erro ao salvar";
exit;
?>
