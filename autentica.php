<?php
session_start();
include('conexao.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $senha = trim($_POST["senha"]);

    $sql = "SELECT id_usuario, senha, tipo FROM usuario WHERE email = ?";
    $stmt = mysqli_prepare($id, $sql);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($resultado) > 0) {

        $usuario = mysqli_fetch_assoc($resultado);

        if (password_verify($senha, $usuario["senha"])) {

            $_SESSION["tipo_usuario"] = $usuario["tipo"];
            $_SESSION["email_usuario"] = $email;
            $tipo = $usuario["tipo"];

            if ($tipo == "cliente") {

                $sqlC = "SELECT id_cliente FROM cliente WHERE email = ?";
                $st2 = mysqli_prepare($id, $sqlC);
                mysqli_stmt_bind_param($st2, "s", $email);
                mysqli_stmt_execute($st2);
                $resC = mysqli_stmt_get_result($st2);
                
                if ($cli = mysqli_fetch_assoc($resC)) {
                    $_SESSION["id_cliente"] = $cli["id_cliente"];
                
                }

                header("Location: ../telas/telalogado.php");
                exit;
            }

            if ($tipo == "funcionario") {

                $sqlF = "SELECT id_funcionario, nome FROM funcionario WHERE email = ?";
                $st3 = mysqli_prepare($id, $sqlF);
                mysqli_stmt_bind_param($st3, "s", $email);
                mysqli_stmt_execute($st3);
                $resF = mysqli_stmt_get_result($st3);

                if ($func = mysqli_fetch_assoc($resF)) {
                    $_SESSION["id_funcionario"] = $func["id_funcionario"];
                    $_SESSION["nome_funcionario"] = $func["nome"];
                }

                header("Location: ../telas/tela_corretor.php");
                exit;
            }

            if ($tipo == "admin") {

                $sqlAdm = "SELECT id_corretora, nome FROM corretora WHERE email = ?";
                $st4 = mysqli_prepare($id, $sqlAdm);
                mysqli_stmt_bind_param($st4, "s", $email);
                mysqli_stmt_execute($st4);
                $resAdm = mysqli_stmt_get_result($st4);

                if ($adm = mysqli_fetch_assoc($resAdm)) {
                    $_SESSION["id_corretora"] = $adm["id_corretora"];
                    $_SESSION["nome_corretora"] = $adm["nome"];
                }

                echo "<script>window.location.href = '../telas/tela_corretora.php';</script>";
    exit;
            }

        } else {
            echo "<script>alert('Senha incorreta!'); window.history.back();</script>";
        }

    } else {
        echo "<script>alert('Usuário não encontrado!'); window.history.back();</script>";
    }
}
?>