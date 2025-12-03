<?php
include("conexao.php");

if(isset($_POST['nome'], $_POST['cidade'], $_POST['cnpj'], $_POST['telefone'], 
         $_POST['hora_abre'], $_POST['hora_fecha'], $_POST['endereco'], 
         $_POST['email'], $_POST['senha'])) {

    $nome = $_POST['nome'];
    $cidade = $_POST['cidade'];
    $cnpj = $_POST['cnpj'];
    $telefone = $_POST['telefone'];
    $hora_abre = $_POST['hora_abre'];
    $hora_fecha = $_POST['hora_fecha'];
    $endereco = $_POST['endereco'];
    $email = $_POST['email'];
    $senha = $_POST['senha'];

    $sql = "INSERT INTO corretora (nome, cidade, cnpj, telefone, hora_abre, hora_fecha, endereco, email) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($id, $sql);
    mysqli_stmt_bind_param($stmt, "ssssssss", $nome, $cidade, $cnpj, $telefone, $hora_abre, $hora_fecha, $endereco, $email);

    if(mysqli_stmt_execute($stmt)) {
        $id_corretora = mysqli_insert_id($id);

        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
        $tipo = "admin";

        $sql_usuario = "INSERT INTO usuario (email, senha, tipo) VALUES (?, ?, ?)";
        $stmt2 = mysqli_prepare($id, $sql_usuario);
        mysqli_stmt_bind_param($stmt2, "sss", $email, $senha_hash, $tipo);

        if(mysqli_stmt_execute($stmt2)) {
             header("Location: ../telas/tela_corretora.php");
        } else {
            echo "<p align='center'>Erro ao cadastrar login: " . mysqli_error($id) . "</p>";
        }
        mysqli_stmt_close($stmt2);

    } else {
        echo "<p align='center'>Erro ao cadastrar corretora: " . mysqli_error($id) . "</p>";
    }

    mysqli_stmt_close($stmt);
    mysqli_close($id);

} else {
    echo "<p align='center'>Preencha todos os campos.</p>";
}
?>