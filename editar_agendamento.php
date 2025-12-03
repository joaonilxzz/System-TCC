<?php
include("conexao.php");

// ativar erros para debug
ini_set('display_errors', 1);
error_reporting(E_ALL);

// precisa do id do agendamento
if (!isset($_GET['id'])) {
    echo "ID inválido";
    exit;
}

$id_agendamento = $_GET['id'];

// buscar dados
$sql = "SELECT 
            ag.id_agendamento,
            ag.assunto,
            ag.tipo_agendamento,
            agenda.id_agenda,
            agenda.data_ag,
            agenda.horario
        FROM agendamento ag
        INNER JOIN agenda ON agenda.id_agenda = ag.id_agenda
        WHERE ag.id_agendamento = ?";

$stmt = mysqli_prepare($id, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_agendamento);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($result->num_rows == 0) {
    echo "Agendamento não encontrado.";
    exit;
}

$dados = mysqli_fetch_assoc($result);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Editar Agendamento</title>

<style>
    body {
        font-family: Arial;
        padding: 30px;
        background: #f5f5f5;
    }

    .card {
        max-width: 480px;
        margin: auto;
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 0 10px #0002;
    }

    label {
        font-weight: bold;
        margin-top: 12px;
        display: block;
    }

    input, select, textarea {
        width: 100%;
        padding: 10px;
        margin-top: 5px;
        border-radius: 6px;
        border: 1px solid #bbb;
    }

    button {
        margin-top: 18px;
        width: 100%;
        padding: 12px;
        background: #007bff;
        border: none;
        color: white;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
    }

    button:hover {
        background: #005fcc;
    }
</style>

</head>
<body>

<div class="card">
    <h2>Editar Agendamento</h2>

    <form action="salvar.php" method="POST">

        <input type="hidden" name="id_agendamento" value="<?= $dados['id_agendamento'] ?>">
        <input type="hidden" name="id_agenda" value="<?= $dados['id_agenda'] ?>">

        <label>Assunto:</label>
        <input type="text" name="assunto" value="<?= $dados['assunto'] ?>" required>

        <label>Tipo de Atendimento:</label>
        <select name="tipo" required>
            <option value="presencial" <?= $dados['tipo_agendamento'] == "presencial" ? "selected" : "" ?>>Presencial</option>
            <option value="online" <?= $dados['tipo_agendamento'] == "online" ? "selected" : "" ?>>Online</option>
        </select>

        <label>Data:</label>
        <input type="date" name="data_ag" value="<?= $dados['data_ag'] ?>" required>

        <label>Horário:</label>
        <input type="time" name="horario" value="<?= $dados['horario'] ?>" required>

        <button type="submit">Salvar Alterações</button>

    </form>

</div>

</body>
</html>
