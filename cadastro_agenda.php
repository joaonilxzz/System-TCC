<?php
session_start();
include("conexao.php");

$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $data_ag = $_POST["data_ag"];
    $horario = $_POST["horario"];
    
    $id_funcionario = $_SESSION["id_funcionario"] ?? $_POST["id_funcionario"];

    if (!$data_ag || !$horario || !$id_funcionario) {
        $mensagem = "<div style='color:red'>Preencha todos os campos!</div>";
    } else {
        $sql = "INSERT INTO agenda (data_ag, horario, status_ag, id_funcionario)
                VALUES ('$data_ag', '$horario', 'L', '$id_funcionario')";
        
        if (mysqli_query($id, $sql)) {
            $mensagem = "<div style='color:green'>Horário cadastrado com sucesso!</div>";
        } else {
            $mensagem = "<div style='color:red'>Erro: " . mysqli_error($id) . "</div>";
        }
    }
}

$funcs = mysqli_query($id, "SELECT * FROM funcionario ORDER BY nome");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<link rel="stylesheet" href="../css/estilo.css">
<title>Cadastrar Horário</title>
</head>
<body>
<div class="container">
    <h1>Cadastrar Horário</h1>
    <?= $mensagem ?>

    <form method="POST">
        <div class="form-row">
            <label>Data:</label>
            <input type="date" name="data_ag" required>
        </div>

        <div class="form-row">
            <label>Hora:</label>
            <input type="time" name="horario" required>
        </div>

        <?php if (!isset($_SESSION["id_funcionario"])): ?>
            <div class="form-row">
                <label>Funcionário:</label>
                <select name="id_funcionario" required>
                    <option value="">Selecione</option>
                    <?php while ($f = mysqli_fetch_assoc($funcs)): ?>
                        <option value="<?= $f['id_funcionario'] ?>"><?= $f['nome'] ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        <?php endif; ?>

        <button type="submit">Cadastrar</button>
    </form>
</div>
</body>
</html>