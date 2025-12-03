<?php
    session_start();

// Se nenhuma sessão de usuário existir → bloquear acesso
if (
    !isset($_SESSION['email_usuario']) ||
    !isset($_SESSION['tipo_usuario'])
) {
    echo "<script>
            alert('Você precisa estar logado para acessar esta página.');
            window.location.href='../telainicial.html';
          </script>";
    exit;
}
?>
