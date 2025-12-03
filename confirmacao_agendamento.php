<?php
session_start();
include('../php/verifica.php');

// VERIFICA SE VEIO DE AGENDAMENTO VÁLIDO
if (!isset($_SESSION['agendamento_sucesso']) || !$_SESSION['agendamento_sucesso']) {
    header("Location: telalogado.php");
    exit;
}

// BUSCA OS DADOS DO AGENDAMENTO
include('../php/conexao.php');
$id_agendamento = $_SESSION['id_agendamento'];

$sql = "SELECT a.data_ag, a.horario, f.nome as corretor, c.nome as corretora, 
               s.nome as servico, ag.assunto, ag.tipo_agendamento,
               c.endereco as endereco_corretora, f.telefone as telefone_corretor,
               f.email as email_corretor
        FROM agendamento ag
        JOIN agenda a ON ag.id_agenda = a.id_agenda
        JOIN funcionario f ON a.id_funcionario = f.id_funcionario
        JOIN corretora c ON f.id_corretora = c.id_corretora
        JOIN servico s ON ag.id_servico = s.id_servico
        WHERE ag.id_agendamento = ?";
        
$stmt = mysqli_prepare($id, $sql);
mysqli_stmt_bind_param($stmt, "i", $id_agendamento);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$detalhes = mysqli_fetch_assoc($result);

// LIMPA A SESSÃO
unset($_SESSION['agendamento_sucesso']);
unset($_SESSION['id_agendamento']);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendamento Confirmado - ADR</title>
    <link rel="stylesheet" href="../css/geral.css">
</head>
<body>
  <div class="container">
    <header class="header">
      <div class="logo">
        <img src="../img/logomenor.png" alt="Logo ADR">
      </div>
      <nav class="nav">
        <a href="telalogado.php" class="nav-link">Início</a>
        <a href="tela_cliente.php" class="nav-link">Procurar</a>
        <a href="tela_agendamentos.php" class="nav-link">Meus Agendamentos</a>
      </nav>
      <div class="perfil">
        <div class="circle"></div>
        <form action="../php/logout.php" method="POST">
          <button type="submit" class="btn-sair">Sair</button>
        </form>
      </div>
    </header>

    <div class="divider"></div>

    <main class="main-content">
        <div style="text-align: center; padding: 2rem;">
            <div style="font-size: 4rem; color: green; margin-bottom: 1rem;">✅</div>
            <h1 style="color: green;">Agendamento Confirmado!</h1>
            
            <div style="background: white; padding: 2rem; border-radius: 8px; margin: 2rem 0; text-align: left;">
                <h3>Detalhes do Agendamento:</h3>
                <p><strong>Corretor:</strong> <?php echo $detalhes['funcionário']; ?></p>
                <p><strong>Data:</strong> <?php echo date('d/m/Y', strtotime($detalhes['data_ag'])); ?></p>
                <p><strong>Horário:</strong> <?php echo substr($detalhes['horario'], 0, 5); ?></p>
                <p><strong>Serviço:</strong> <?php echo $detalhes['servico']; ?></p>
                <p><strong>Modalidade:</strong> <?php echo $detalhes['tipo_agendamento'] == 'presencial' ? 'Presencial' : 'Online'; ?></p>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: center;">
                <a href="telalogado.php" class="btn-primary">Voltar ao Início</a>
                <a href="tela_agendamentos.php" class="btn">Ver Meus Agendamentos</a>
            </div>
        </div>
    </main>
  </div>
</body>
</html>