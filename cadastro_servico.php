<?php
include("conexao.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_corretora = $_POST['id_corretora'];
    $nome_servico = trim($_POST['nome_servico']);

    if (!empty($nome_servico) && !empty($id_corretora)) {
        $sql = "INSERT INTO servico (id_corretora, nome) VALUES (?, ?)";
        $stmt = mysqli_prepare($id, $sql);
        mysqli_stmt_bind_param($stmt, "is", $id_corretora, $nome_servico);
        
        if (mysqli_stmt_execute($stmt)) {
            echo "SUCESSO: Serviço '$nome_servico' cadastrado!";
        } else {
            echo "ERRO: " . mysqli_error($id);
        }
        
        mysqli_stmt_close($stmt);
    } else {
        echo "ERRO: Preencha todos os campos!";
    }
} else {
    echo "ERRO: Método inválido!";
}

mysqli_close($id);
?>