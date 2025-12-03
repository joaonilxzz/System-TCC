<?php
include("conexao.php");

if(isset($_POST['nome'], $_POST['email'], $_POST['telefone'], $_POST['rg'], $_POST['cpf'], $_POST['data_nasc'], $_POST['endereco'], $_POST['senha'])) {

    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $telefone = $_POST['telefone'];
    $rg = $_POST['rg'];
    $cpf = $_POST['cpf'];
    $data_nasc = $_POST['data_nasc'];
    $endereco = $_POST['endereco'];
    $senha = $_POST['senha'];

    $tipo = "cliente";
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    $sql_cliente = "INSERT INTO cliente (nome, email, telefone, rg, cpf, data_nasc, endereco) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt1 = mysqli_prepare($id, $sql_cliente);
    mysqli_stmt_bind_param($stmt1, "sssssss", $nome, $email, $telefone, $rg, $cpf, $data_nasc, $endereco);
    $res_cliente = mysqli_stmt_execute($stmt1);

    $sql_usuario = "INSERT INTO usuario (email, senha, tipo) VALUES (?, ?, ?)";
    $stmt2 = mysqli_prepare($id, $sql_usuario);
    mysqli_stmt_bind_param($stmt2, "sss", $email, $senha_hash, $tipo);
    $res_usuario = mysqli_stmt_execute($stmt2);

    if ($res_cliente && $res_usuario) {
        header("Location: ../telas/telalogado.php");
    } else {
        echo "<p align='center'>Cadastro não efetuado. Erro: " . mysqli_error($id) . "</p>";
    }

    mysqli_stmt_close($stmt1);
    mysqli_stmt_close($stmt2);
    mysqli_close($id);

} else {
    echo "<p align='center'>Preencha todos os campos.</p>";
}
?>