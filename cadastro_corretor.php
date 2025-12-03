<?php
include("conexao.php");

if(isset($_POST['nome'], $_POST['email'], $_POST['telefone'], $_POST['rg'], $_POST['cpf'], $_POST['data_nasc'], $_POST['senha'], $_POST['id_corretora'])) {

    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $telefone = $_POST['telefone'];
    $rg = $_POST['rg'];
    $cpf = $_POST['cpf'];
    $data_nasc = $_POST['data_nasc'];
    $senha = $_POST['senha'];
    $id_corretora = $_POST['id_corretora'];

    $tipo = "funcionario";
    $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

    $sql_funcionario = "INSERT INTO funcionario (nome, data_nasc, cpf, rg, email, telefone, id_corretora)
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt1 = mysqli_prepare($id, $sql_funcionario);
    mysqli_stmt_bind_param($stmt1, "ssssssi", $nome, $data_nasc, $cpf, $rg, $email, $telefone, $id_corretora);
    $res_funcionario = mysqli_stmt_execute($stmt1);

    $sql_usuario = "INSERT INTO usuario (email, senha, tipo)
                    VALUES (?, ?, ?)";
    $stmt2 = mysqli_prepare($id, $sql_usuario);
    mysqli_stmt_bind_param($stmt2, "sss", $email, $senha_hash, $tipo);
    $res_usuario = mysqli_stmt_execute($stmt2);

    if ($res_funcionario && $res_usuario) {
        echo "<script>alert('Cadastro do corretor efetuado com sucesso!'); window.location.href='../telas/telainicial.html';</script>";
    } else {
        echo "<p align='center'>Erro ao cadastrar: " . mysqli_error($id) . "</p>";
    }

    mysqli_stmt_close($stmt1);
    mysqli_stmt_close($stmt2);
    mysqli_close($id);

} else {
    echo "<p align='center'>Preencha todos os campos.</p>";
}
?>