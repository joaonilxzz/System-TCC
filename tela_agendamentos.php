<?php 
include('../php/verifica.php');
include('../php/conexao.php');

// Buscar agendamentos do cliente
$id_cliente = $_SESSION['id_cliente'];

$sql_agendamentos = "SELECT 
    ag.id_agendamento,
    ag.assunto,
    ag.tipo_agendamento,
    ag.status,
    a.data_ag,
    a.horario,
    f.nome as corretor,
    f.telefone as telefone_corretor,
    f.email as email_corretor,
    c.nome as corretora,
    c.endereco as endereco_corretora,
    s.nome as servico
FROM agendamento ag
JOIN agenda a ON ag.id_agenda = a.id_agenda
JOIN funcionario f ON a.id_funcionario = f.id_funcionario
JOIN corretora c ON f.id_corretora = c.id_corretora
JOIN servico s ON ag.id_servico = s.id_servico
WHERE ag.id_cliente = ?
ORDER BY a.data_ag DESC, a.horario DESC";

$stmt = mysqli_prepare($id, $sql_agendamentos);
mysqli_stmt_bind_param($stmt, "i", $id_cliente);
mysqli_stmt_execute($stmt);
$result_agendamentos = mysqli_stmt_get_result($stmt);
$agendamentos = mysqli_fetch_all($result_agendamentos, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Meus Agendamentos - ADR</title>

<link rel="stylesheet" href="../css/geral.css">
<link rel="preconnect" href="https://fonts.googleapis.com"> 
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link href="../css/fontawesome/fontawesome-free-7.1.0-web/css/all.min.css" rel="stylesheet">

<style>
    .filtros {
        display: flex;
        gap: 0.75rem;
        margin: 1.5rem 0;
        flex-wrap: wrap;
    }
    
    .filtro-btn {
        background: #f8fafc;
        border: 2px solid #e5e7eb;
        padding: 0.6rem 1.2rem;
        border-radius: 8px;
        cursor: pointer;
        font-size: 0.85rem;
        font-weight: 500;
        transition: all 0.2s ease;
        color: #6b7280;
    }
    
    .filtro-btn.active {
        background: #3b82f6;
        color: white;
        border-color: #3b82f6;
    }
    
    .filtro-btn:hover {
        border-color: #3b82f6;
        transform: translateY(-1px);
    }
    
    .agendamentos-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 1.5rem;
        margin-top: 1rem;
    }
    
    .agendamento-card {
        background: #ffffff;
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        padding: 1.5rem;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        height: fit-content;
    }
    
    .agendamento-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: #3b82f6;
    }
    
    .agendamento-card:hover {
        border-color: #3b82f6;
        box-shadow: 0 8px 25px rgba(59, 130, 246, 0.12);
        transform: translateY(-2px);
    }
    
    .agendamento-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1rem;
        gap: 1rem;
    }
    
    .agendamento-info {
        flex: 1;
    }
    
    .agendamento-info h3 {
        font-size: 1.1rem;
        font-weight: 600;
        margin-bottom: 0.75rem;
        color: #111827;
        line-height: 1.4;
    }
    
    .agendamento-meta {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }
    
    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.8rem;
        color: #6b7280;
    }
    
    .meta-item i {
        color: #3b82f6;
        width: 14px;
        font-size: 0.9rem;
    }
    
    .status-badge {
        padding: 0.35rem 0.8rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        white-space: nowrap;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-pendente {
        background: #fffbeb;
        color: #d97706;
        border: 1px solid #f59e0b;
    }
    
    .status-concluido {
        background: #d1fae5;
        color: #065f46;
        border: 1px solid #10b981;
    }
    
    .status-cancelado {
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #ef4444;
    }
    
    .agendamento-detalhes {
        background: #f8fafc;
        padding: 1rem;
        border-radius: 8px;
        margin: 1rem 0;
        border-left: 3px solid #3b82f6;
        display: none;
    }
    
    .detalhes-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.5rem;
        font-size: 0.8rem;
    }
    
    .detalhe-item {
        display: flex;
        justify-content: space-between;
        padding: 0.2rem 0;
        align-items: flex-start;
    }
    
    .detalhe-label {
        font-weight: 600;
        color: #374151;
        min-width: 80px;
    }
    
    .detalhe-value {
        color: #6b7280;
        text-align: right;
        flex: 1;
        margin-left: 1rem;
    }
    
    /* BOTÕES DE AÇÃO COMPACTOS */
    .agendamento-actions-compact {
        display: flex;
        gap: 0.4rem;
        margin: 1rem 0;
        padding: 0.75rem;
        background: #f8fafc;
        border-radius: 8px;
        border: 1px solid #e5e7eb;
        justify-content: center;
    }
    
    .btn-acao-compact {
        padding: 0.5rem;
        border-radius: 6px;
        font-size: 0.7rem;
        font-weight: 500;
        cursor: pointer;
        border: none;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
        position: relative;
    }
    
    .btn-acao-compact i {
        font-size: 0.8rem;
    }
    
    .btn-acao-compact:hover {
        transform: translateY(-1px);
    }
    
    .btn-acao-compact:hover::after {
        content: attr(title);
        position: absolute;
        bottom: -30px;
        left: 50%;
        transform: translateX(-50%);
        background: #374151;
        color: white;
        padding: 0.3rem 0.6rem;
        border-radius: 4px;
        font-size: 0.7rem;
        white-space: nowrap;
        z-index: 10;
    }
    
    .btn-detalhes-compact {
        background: #3b82f6;
        color: white;
        title: "Ver Detalhes";
    }
    
    .btn-cancelar-compact {
        background: #3b82f6;
        color: white;
        title: "Cancelar";
    }
    
    .btn-reagendar-compact {
        background: #3b82f6;
        color: white;
        title: "Reagendar";
    }
    
    .btn-avaliar-compact {
        background: #f59e0b;
        color: white;
        title: "Avaliar";
    }
    
    /* BOTÃO FINALIZAR PRINCIPAL */
    .btn-finalizar {
        background: linear-gradient(135deg, #3b82f6, #3b82f6);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        margin-top: auto;
        width: 100%;
        box-shadow: 0 2px 10px rgba(59, 130, 246, 0.3);
    }
    
    .btn-finalizar:hover {
        background: linear-gradient(135deg, #1d4ed8, #1e40af);
        transform: translateY(-2px);
        box-shadow: 0 4px 15px rgba(59, 130, 246, 0.4);
    }
    
    .btn-finalizar:active {
        transform: translateY(0);
    }
    
/* POPUP DE AVALIAÇÃO */
.overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.6);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}

.card-avaliacao {
    display: none;
    background: white;
    border-radius: 16px;
    padding: 2rem;
    max-width: 500px;
    width: 90%;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 1001;
    max-height: 90vh;
    overflow-y: auto;
}
    
    .fechar {
        position: absolute;
        top: 1rem;
        right: 1.5rem;
        font-size: 1.5rem;
        cursor: pointer;
        color: #6b7280;
    }
    
    .fechar:hover {
        color: #374151;
    }
    
    .card-avaliacao h2 {
        color: #111827;
        margin-bottom: 1.5rem;
        text-align: center;
    }
    
    .form-avaliacao {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }
    
    .avaliacao-item {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        height: 100%;
    }
    
    .avaliacao-item label {
        font-weight: 600;
        color: #374151;
    }
    
    .rating-stars {
        display: flex;
        gap: 0.5rem;
        justify-content: center;
        margin: 0.5rem 0;
    }
    
    .star {
        font-size: 2rem;
        color: #e5e7eb;
        cursor: pointer;
        transition: color 0.2s ease;
        height: 50px;
        width: 40px;
    }
    
    .star:hover,
    .star.active {
        color: #f59e0b;
    }
    
    .form-avaliacao textarea {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        font-family: inherit;
        font-size: 0.9rem;
        resize: vertical;
        min-height: 80px;
    }
    
    .form-avaliacao textarea:focus {
        outline: none;
        border-color: #3b82f6;
    }
    
    .btn-enviar-avaliacao {
        background: linear-gradient(135deg, #3b82f6, #3b82f6);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        font-size: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        margin-top: 1rem;
    }
    
    .btn-enviar-avaliacao:hover {
        background: linear-gradient(135deg, #3b82f6, #3b82f6);
        transform: translateY(-2px);
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
        color: #6b7280;
        background: #f8fafc;
        border-radius: 12px;
        border: 2px dashed #e5e7eb;
        grid-column: 1 / -1;
    }
    
    .empty-state h3 {
        margin-bottom: 0.5rem;
        color: #374151;
        font-size: 1.25rem;
    }
    
    .empty-state p {
        font-size: 0.9rem;
    }
    
    .btn-novo-agendamento {
        background: #3b82f6;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        margin-top: 1rem;
        font-size: 0.9rem;
        transition: all 0.2s ease;
    }
    
    .btn-novo-agendamento:hover {
        background: #2563eb;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    }
    
    .endereco-info {
        margin-top: 0.75rem;
        padding-top: 0.75rem;
        border-top: 1px solid #e5e7eb;
        font-size: 0.8rem;
    }
    
    .endereco-info strong {
        color: #374151;
    }
    
    .endereco-info span {
        color: #6b7280;
    }
    .card-confirmacao {
    display: none;
    background: white;
    border-radius: 16px;
    padding: 2rem;
    max-width: 450px;
    width: 90%;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 1002;
    text-align: center;
}

.card-confirmacao h2 {
    color: #111827;
    margin-bottom: 1rem;
}

.card-confirmacao p {
    color: #6b7280;
    margin-bottom: 2rem;
    line-height: 1.5;
}

.botoes-confirmacao {
    display: flex;
    gap: 1rem;
    justify-content: center;
}

.btn-confirmar {
    background: linear-gradient(135deg, #3b82f6, #3b82f6);
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    flex: 1;
}

.btn-cancelar {
    background: #6b7280;
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    flex: 1;
}

.btn-confirmar:hover {
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    transform: translateY(-2px);
}

.btn-cancelar:hover {
    background: #4b5563;
    transform: translateY(-2px);
}
/* POPUP DE EDIÇÃO */
.card-edicao {
    display: none;
    background: white;
    border-radius: 16px;
    padding: 2rem;
    max-width: 500px;
    width: 90%;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    z-index: 1003;
    max-height: 90vh;
    overflow-y: auto;
}

.form-edicao {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.form-group label {
    font-weight: 600;
    color: #374151;
}

.form-control {
    width: 100%;
    padding: 0.75rem;
    border: 2px solid #e5e7eb;
    border-radius: 8px;
    font-family: inherit;
    font-size: 0.9rem;
    resize: vertical;
}

.form-control:focus {
    outline: none;
    border-color: #3b82f6;
}

.form-control textarea {
    min-height: 80px;
    resize: vertical;
}

.btn-enviar-edicao {
    background: linear-gradient(135deg, #3b82f6, #1e40af);
    color: white;
    border: none;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    margin-top: 1rem;
}

.btn-enviar-edicao:hover {
    background: linear-gradient(135deg, #3b82f6, #3b82f6);
    transform: translateY(-2px);
}

    /* Layout responsivo para até 4 cards por linha */
    @media (min-width: 1400px) {
        .agendamentos-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }
    
    @media (min-width: 1200px) and (max-width: 1399px) {
        .agendamentos-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    
    @media (min-width: 768px) and (max-width: 1199px) {
        .agendamentos-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 767px) {
        .agendamentos-grid {
            grid-template-columns: 1fr;
        }
        
        .agendamento-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .status-badge {
            align-self: flex-start;
        }
        
        .agendamento-actions-compact {
            justify-content: center;
        }
        
        .card-avaliacao {
            padding: 1.5rem;
        }
        
        .star {
            font-size: 1.5rem;
        }

    }

    @media (max-width: 480px) {
        .agendamento-card {
            padding: 1.25rem;
        }
        
        .filtros {
            gap: 0.5rem;
        }
        
        .filtro-btn {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
        }
        
        .btn-finalizar {
            padding: 0.75rem 1rem;
            font-size: 0.85rem;
        }
    }
</style>
</head>

<body>
<div class="container">
  <header class="header">
    <div class="logo"><img src="../img/logomenor.png" alt="Logo ADR"></div>
    <nav class="nav">
      <a href="telalogado.php" class="nav-link">Início</a>
      <a href="tela_cliente.php" class="nav-link">Procurar</a>
      <a href="tela_agendamentos.php" class="nav-link active">Meus Agendamentos</a>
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
    <h1 style="margin-bottom:1rem;">Meus Agendamentos</h1>

    <div class="filtros">
      <button class="filtro-btn active" data-filtro="todos">Todos</button>
      <button class="filtro-btn" data-filtro="pendente">Pendentes</button>
      <button class="filtro-btn" data-filtro="concluido">Concluídos</button>
      <button class="filtro-btn" data-filtro="cancelado">Cancelados</button>
    </div>

    <div class="agendamentos-grid">
      <?php if(count($agendamentos) > 0): ?>
        <?php foreach($agendamentos as $agendamento): ?>
        <div class="agendamento-card" data-status="<?php echo $agendamento['status']; ?>">
          <div class="agendamento-header">
            <div class="agendamento-info">
              <h3><?php echo $agendamento['servico']; ?></h3>
              <div class="agendamento-meta">
                <div class="meta-item"><i class="fas fa-user"></i> <span><?php echo $agendamento['corretor']; ?></span></div>
                <div class="meta-item"><i class="fas fa-building"></i> <span><?php echo $agendamento['corretora']; ?></span></div>
                <div class="meta-item"><i class="fas fa-calendar"></i> <span><?php echo date('d/m/Y', strtotime($agendamento['data_ag'])); ?></span></div>
                <div class="meta-item"><i class="fas fa-clock"></i> <span><?php echo substr($agendamento['horario'],0,5); ?></span></div>
              </div>
              <div class="agendamento-detalhes">
                <div class="detalhes-grid">
                  <div class="detalhe-item"><span class="detalhe-label">Assunto:</span> <span class="detalhe-value"><?php echo $agendamento['assunto']; ?></span></div>
                  <div class="detalhe-item"><span class="detalhe-label">Método:</span> <span class="detalhe-value"><?php echo $agendamento['tipo_agendamento']=='presencial'?'Presencial':'Online';?></span></div>
                  <div class="detalhe-item"><span class="detalhe-label">Corretor:</span> <span class="detalhe-value"><?php echo $agendamento['corretor']; ?></span></div>
                  <div class="detalhe-item"><span class="detalhe-label">Corretora:</span> <span class="detalhe-value"><?php echo $agendamento['corretora']; ?></span></div>
                  <div class="detalhe-item"><span class="detalhe-label">Contato:</span> <span class="detalhe-value"><?php echo $agendamento['telefone_corretor']; ?></span></div>
                </div>
                <?php if($agendamento['tipo_agendamento']=='presencial'): ?>
                <div class="endereco-info">
                  <strong>📍 Endereço:</strong> <span><?php echo $agendamento['endereco_corretora']; ?></span>
                </div>
                <?php endif; ?>
              </div>
            </div>
            <div class="status-badge status-<?php echo $agendamento['status']; ?>">
              <?php 
              $status_text = ['pendente'=>'Pendente','concluido'=>'Concluído','cancelado'=>'Cancelado'];
              echo $status_text[$agendamento['status']] ?? $agendamento['status'];
              ?>
            </div>
          </div>
          
          <!-- BOTÕES COMPACTOS -->
          <div class="agendamento-actions-compact">
            <button class="btn-acao-compact btn-detalhes-compact" title="Ver Detalhes">
              <i class="fas fa-eye"></i>
            </button>
            <?php if($agendamento['status']=='pendente'): ?>
            <button class="btn-acao-compact btn-cancelar-compact" title="Cancelar" data-id="<?php echo $agendamento['id_agendamento'];?>">
              <i class="fas fa-times"></i>
            </button>
            <button class="btn-acao-compact btn-reagendar-compact" title="Editar">
              <i class="fas fa-calendar-plus"></i>
            </button>
            <?php elseif($agendamento['status']=='concluido'): ?>
            <button class="btn-acao-compact btn-avaliar-compact" title="Avaliar">
              <i class="fas fa-star"></i>
            </button>
            <?php endif; ?>
          </div>
          
<!-- BOTÃO PRINCIPAL FINALIZAR -->
    <button class="btn-finalizar" onclick="abrirConfirmacao(<?php echo $agendamento['id_agendamento']; ?>, '<?php echo $agendamento['corretora']; ?>', '<?php echo $agendamento['servico']; ?>')">
    <i class="fas fa-check-circle"></i>
    Finalizar Agendamento
    </button>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
      <div class="empty-state">
        <h3>Nenhum agendamento encontrado</h3>
        <p>Você ainda não possui agendamentos realizados.</p>
        <a href="tela_cliente.php" class="btn-novo-agendamento"><i class="fas fa-calendar-plus"></i> Fazer Primeiro Agendamento</a>
      </div>
      <?php endif; ?>
    </div>
  </main>

  <!-- POPUP DE CONFIRMAÇÃO -->
<div class="overlay" id="overlayConfirmacao"></div>
<div class="card-confirmacao" id="cardConfirmacao">
    <span class="fechar" id="fecharConfirmacao">✖</span>
    <h2>Confirmar Finalização</h2>
    <p>Você confirma que o agendamento com <strong id="nomeCorretoraConfirmacao"></strong> para o serviço <strong id="nomeServicoConfirmacao"></strong> foi concluído?</p>
    <div class="botoes-confirmacao">
        <button class="btn-cancelar" id="cancelarConfirmacao">Cancelar</button>
        <button class="btn-confirmar" id="confirmarFinalizacao">Sim, Finalizar</button>
    </div>
</div>
  <!-- POPUP DE AVALIAÇÃO -->
  <div class="overlay" id="overlayAvaliacao"></div>
  <div class="card-avaliacao" id="cardAvaliacao">
    <span class="fechar" id="fecharAvaliacao">✖</span>
    <h2>Avaliar Atendimento</h2>
    <form class="form-avaliacao" id="formAvaliacao">
      <input type="hidden" name="id_agendamento" id="id_agendamento_avaliacao">
      
      <div class="avaliacao-item">
        <label>Corretora:</label>
        <span id="nomeCorretor" style="font-weight: 600; color: #374151;"></span>
      </div>
      
      <div class="avaliacao-item">
        <label>Serviço:</label>
        <span id="nomeServico" style="color: #6b7280;"></span>
      </div>
      
      <div class="avaliacao-item">
        <label>Avaliação (1-5 estrelas):</label>
        <div class="rating-stars" id="ratingStars">
          <span class="star" data-rating="1">★</span>
          <span class="star" data-rating="2">★</span>
          <span class="star" data-rating="3">★</span>
          <span class="star" data-rating="4">★</span>
          <span class="star" data-rating="5">★</span>
        </div>
        <input type="hidden" name="nota" id="notaAvaliacao" required>
      </div>
      
      <div class="avaliacao-item">
        <label for="feedback">Feedback:</label>
        <textarea name="feedback" id="feedback" placeholder="Conte como foi sua experiência com o atendimento..." required></textarea>
      </div>
      
      <div class="avaliacao-item">
        <label for="melhorias">Sugestões de Melhoria (opcional):</label>
        <textarea name="melhorias" id="melhorias" placeholder="O que poderíamos fazer para melhorar?"></textarea>
      </div>
      
      <button type="submit" class="btn-enviar-avaliacao">
        <i class="fas fa-paper-plane"></i>
        Enviar Avaliação
      </button>
    </form>
  </div>
<!-- POPUP DE EDIÇÃO -->
<div class="overlay" id="overlayEdicao"></div>
<div class="card-edicao" id="cardEdicao">
    <span class="fechar" id="fecharEdicao">✖</span>
    <h2>Editar Agendamento</h2>
    <form class="form-edicao" id="formEdicao">
        <input type="hidden" name="id_agendamento" id="id_agendamento_edicao">
        
        <div class="form-group">
            <label>Serviço:</label>
            <select name="servico" id="servicoEdicao" class="form-control" required>
                <option value="">Selecione um serviço</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Data:</label>
            <select name="data" id="dataEdicao" class="form-control" required>
                <option value="">Selecione uma data</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Horário:</label>
            <select name="horario" id="horarioEdicao" class="form-control" required>
                <option value="">Selecione um horário</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Tipo de Atendimento:</label>
            <select name="tipo_agendamento" id="tipoEdicao" class="form-control" required>
                <option value="presencial">Presencial</option>
                <option value="online">Online</option>
            </select>
        </div>
        
        <div class="form-group">
            <label>Assunto:</label>
            <textarea name="assunto" id="assuntoEdicao" class="form-control" placeholder="Descreva o assunto do agendamento..." required></textarea>
        </div>
        
        <button type="submit" class="btn-enviar-edicao">
            <i class="fas fa-save"></i>
            Salvar Alterações
        </button>
    </form>
</div>
  <footer class="footer">
    <p class="copyright">
      Copyright © Todos os direitos estão reservados - João Nilo Rosa & Vinicius Souza
    </p>
  </footer>
</div>
<script>
document.addEventListener("DOMContentLoaded", () => {

    // -----------------------------------------
    // FILTROS
    // -----------------------------------------
    const filtroBtns = document.querySelectorAll(".filtro-btn");
    const cards = document.querySelectorAll(".agendamento-card");

    filtroBtns.forEach(btn => {
        btn.addEventListener("click", () => {

            filtroBtns.forEach(x => x.classList.remove("active"));
            btn.classList.add("active");

            const filtro = btn.dataset.filtro;

            cards.forEach(card => {
                if (filtro === "todos" || card.dataset.status === filtro) {
                    card.style.display = "flex";
                } else {
                    card.style.display = "none";
                }
            });
        });
    });

    // -----------------------------------------
    // MOSTRAR DETALHES
    // -----------------------------------------
    document.querySelectorAll(".btn-detalhes-compact").forEach(btn => {
        btn.addEventListener("click", () => {
            const card = btn.closest(".agendamento-card");
            const detalhes = card.querySelector(".agendamento-detalhes");

            detalhes.style.display = detalhes.style.display === "block" ? "none" : "block";
        });
    });


    // -----------------------------------------
    // POPUP DE AVALIAÇÃO
    // -----------------------------------------
    const overlayAvaliacao = document.getElementById("overlayAvaliacao");
    const overlayConfirmacao = document.getElementById("overlayConfirmacao");
    const popupAvaliacao = document.getElementById("cardAvaliacao");
    const popupConfirmacao = document.querySelector(".card-confirmacao");

    // Seleciona os dois botões X específicos
    const btnFecharAvaliacao = document.getElementById("fecharAvaliacao");
    const btnFecharConfirmacao = document.getElementById("fecharConfirmacao");

    const estrelas = document.querySelectorAll(".star");
    let avaliacaoNota = 0;
    let avaliacaoID = null;
    let avaliacaoCorretora = null;
    let avaliacaoServico = null;

    // abrir popup de avaliação pelo botão compacto
    document.querySelectorAll(".btn-avaliar-compact").forEach(btn => {
        btn.addEventListener("click", () => {
            const card = btn.closest(".agendamento-card");
            
            // Pega os dados do card
            const corretoraElement = card.querySelector(".meta-item:nth-child(2) span");
            const servicoElement = card.querySelector(".agendamento-info h3");
            
            avaliacaoID = card.querySelector("[data-id]")?.dataset?.id || card.querySelector(".btn-cancelar-compact")?.dataset?.id || "";
            avaliacaoCorretora = corretoraElement ? corretoraElement.textContent : "";
            avaliacaoServico = servicoElement ? servicoElement.textContent : "";

            // Preenche os campos no popup
            document.getElementById("nomeCorretor").textContent = avaliacaoCorretora;
            document.getElementById("nomeServico").textContent = avaliacaoServico;
            document.getElementById("id_agendamento_avaliacao").value = avaliacaoID;

            // Resetar estrelas
            avaliacaoNota = 0;
            document.getElementById("notaAvaliacao").value = '';
            estrelas.forEach(star => star.classList.remove("active"));
            document.getElementById("feedback").value = '';
            document.getElementById("melhorias").value = '';

            // mostra o overlay e o popup de avaliação
            if (overlayAvaliacao) overlayAvaliacao.style.display = "flex";
            if (popupAvaliacao) popupAvaliacao.style.display = "block";
        });
    });

    // função global para abrir avaliação após finalização
    window.abrirAvaliacao = (id, corretora, servico) => {
        avaliacaoID = id;
        avaliacaoCorretora = corretora;
        avaliacaoServico = servico;

        // Preenche os campos no popup
        document.getElementById("nomeCorretor").textContent = corretora;
        document.getElementById("nomeServico").textContent = servico;
        document.getElementById("id_agendamento_avaliacao").value = id;

        // Resetar estrelas
        avaliacaoNota = 0;
        document.getElementById("notaAvaliacao").value = '';
        estrelas.forEach(star => star.classList.remove("active"));
        document.getElementById("feedback").value = '';
        document.getElementById("melhorias").value = '';

        // mostra o overlay e o popup de avaliação
        if (overlayAvaliacao) overlayAvaliacao.style.display = "flex";
        if (popupAvaliacao) popupAvaliacao.style.display = "block";
    };

    // fechar popup de avaliação pelo X
    if (btnFecharAvaliacao) {
        btnFecharAvaliacao.addEventListener("click", () => {
            if (overlayAvaliacao) overlayAvaliacao.style.display = "none";
            if (popupAvaliacao) popupAvaliacao.style.display = "none";
        });
    }

    // selecionar estrelas
    estrelas.forEach((star, index) => {
        star.addEventListener("click", () => {
            avaliacaoNota = index + 1;
            document.getElementById("notaAvaliacao").value = avaliacaoNota;

            estrelas.forEach(s => s.classList.remove("active"));
            for (let i = 0; i <= index; i++) estrelas[i].classList.add("active");
        });
    });

    // enviar avaliação
    document.getElementById("formAvaliacao")?.addEventListener("submit", async (e) => {
        e.preventDefault();
        
        const feedback = document.getElementById("feedback").value;
        const melhorias = document.getElementById("melhorias").value;

        if (avaliacaoNota === 0) {
            alert("Selecione uma nota antes de enviar.");
            return;
        }

        if (!feedback.trim()) {
            alert("Por favor, escreva um feedback antes de enviar.");
            return;
        }

        const formData = new FormData();
        formData.append("id_agendamento", avaliacaoID);
        formData.append("nota", avaliacaoNota);
        formData.append("feedback", feedback);
        formData.append("melhorias", melhorias);

        try {
            const req = await fetch("../php/processa_avaliacao.php", {
                method: "POST",
                body: formData
            });

            const data = await req.json();

            if (data.success) {
                alert("Avaliação enviada com sucesso! Obrigado pelo feedback.");
                if (overlayAvaliacao) overlayAvaliacao.style.display = "none";
                if (popupAvaliacao) popupAvaliacao.style.display = "none";
            } else {
                alert("Erro ao enviar avaliação: " + data.message);
            }
        } catch (error) {
            console.error('Erro:', error);
            alert('Erro ao enviar avaliação. Tente novamente.');
        }
    });


    // -----------------------------------------
    // POPUP DE CONFIRMAÇÃO DO FINALIZAR
    // -----------------------------------------
    let confirmarID = null;
    let confirmarCorretora = null;
    let confirmarServico = null;

    // função global que seu HTML chama: abrirConfirmacao(id, corretora, servico)
    window.abrirConfirmacao = (id, corretora, servico) => {
        confirmarID = id;
        confirmarCorretora = corretora;
        confirmarServico = servico;

        // Preenche os campos no popup de confirmação
        const nomeCorretoraEl = document.getElementById('nomeCorretoraConfirmacao');
        const nomeServicoEl = document.getElementById('nomeServicoConfirmacao');
        if (nomeCorretoraEl) nomeCorretoraEl.textContent = corretora;
        if (nomeServicoEl) nomeServicoEl.textContent = servico;

        if (overlayConfirmacao) overlayConfirmacao.style.display = "flex";
        if (popupConfirmacao) popupConfirmacao.style.display = "block";
    };

    // fechar popup de confirmação pelo X
    if (btnFecharConfirmacao) {
        btnFecharConfirmacao.addEventListener("click", () => {
            if (overlayConfirmacao) overlayConfirmacao.style.display = "none";
            if (popupConfirmacao) popupConfirmacao.style.display = "none";
        });
    }

    // cancelar confirmação (botão dentro do modal)
    document.getElementById("cancelarConfirmacao")?.addEventListener("click", () => {
        if (overlayConfirmacao) overlayConfirmacao.style.display = "none";
        if (popupConfirmacao) popupConfirmacao.style.display = "none";
    });

    // confirmar finalização
    document.getElementById("confirmarFinalizacao")?.addEventListener("click", function () {

        if (!confirmarID) return;

        fetch('../php/finalizar_agendamento.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `id_agendamento=${confirmarID}`
        })
            .then(response => response.json())
            .then(data => {

                if (data.success) {

                    // fecha o modal de confirmação
                    if (overlayConfirmacao) overlayConfirmacao.style.display = "none";
                    if (popupConfirmacao) popupConfirmacao.style.display = "none";

                    // Remove o botão FINALIZAR do card correspondente
                    try {
                        const selector = `.agendamento-card button[onclick*="${confirmarID}"]`;
                        const botao = document.querySelector(selector);
                        if (botao) botao.remove();

                        // atualiza badge de status visual
                        const card = botao ? botao.closest('.agendamento-card') : null;
                        if (card) {
                            // Atualiza data-status
                            card.setAttribute('data-status', 'concluido');
                            
                            const badge = card.querySelector('.status-badge');
                            if (badge) {
                                badge.className = 'status-badge status-concluido';
                                badge.textContent = 'Concluído';
                            }

                            // Atualiza botões compactos
                            const actionsCompact = card.querySelector('.agendamento-actions-compact');
                            if (actionsCompact) {
                                // Remove botões de cancelar e reagendar
                                const btnCancelar = actionsCompact.querySelector('.btn-cancelar-compact');
                                const btnReagendar = actionsCompact.querySelector('.btn-reagendar-compact');
                                if (btnCancelar) btnCancelar.remove();
                                if (btnReagendar) btnReagendar.remove();

                                // Adiciona botão de avaliação
                                const btnAvaliar = document.createElement('button');
                                btnAvaliar.className = 'btn-acao-compact btn-avaliar-compact';
                                btnAvaliar.title = 'Avaliar';
                                btnAvaliar.innerHTML = '<i class="fas fa-star"></i>';
                                btnAvaliar.addEventListener('click', function() {
                                    // Pega os dados do card atualizado
                                    const corretoraElement = card.querySelector(".meta-item:nth-child(2) span");
                                    const servicoElement = card.querySelector(".agendamento-info h3");
                                    const corretora = corretoraElement ? corretoraElement.textContent : confirmarCorretora;
                                    const servico = servicoElement ? servicoElement.textContent : confirmarServico;
                                    
                                    window.abrirAvaliacao(confirmarID, corretora, servico);
                                });
                                actionsCompact.appendChild(btnAvaliar);
                            }
                        }
                    } catch (e) {
                        console.warn('Não foi possível atualizar a interface automaticamente.', e);
                    }

                    // abre avaliação após um breve delay
                    setTimeout(() => {
                        window.abrirAvaliacao(confirmarID, confirmarCorretora, confirmarServico);
                    }, 200);

                } else {
                    alert('Erro ao finalizar agendamento: ' + (data.message || ''));
                }
            })
            .catch(error => {
                console.error('Erro:', error);
                alert('Erro ao finalizar agendamento.');
            });
    });


    // -----------------------------------------
    // CANCELAR AGENDAMENTO
    // -----------------------------------------
// -----------------------------------------
// CANCELAR AGENDAMENTO - VERSÃO MELHORADA
// -----------------------------------------
document.querySelectorAll(".btn-cancelar-compact").forEach(btn => {
    btn.addEventListener("click", () => {
        const id = btn.dataset.id;
        
        // Pegar informações do agendamento para mostrar na confirmação
        const card = btn.closest(".agendamento-card");
        const servicoElement = card.querySelector(".agendamento-info h3");
        const dataElement = card.querySelector(".meta-item:nth-child(3) span");
        const horarioElement = card.querySelector(".meta-item:nth-child(4) span");
        
        const servico = servicoElement ? servicoElement.textContent : '';
        const data = dataElement ? dataElement.textContent : '';
        const horario = horarioElement ? horarioElement.textContent : '';
        
        // Mensagem de confirmação mais informativa
        const mensagem = `Tem certeza que deseja cancelar este agendamento?\n\n` +
                        `Serviço: ${servico}\n` +
                        `Data: ${data}\n` +
                        `Horário: ${horario}\n\n` +
                        `Esta ação não pode ser desfeita.`;
        
        if (confirm(mensagem)) {
            // Mostrar feedback visual de carregamento
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            btn.disabled = true;
            
            fetch(`../php/cancelar_agendamento.php?id=${id}`)
                .then(res => {
                    if (!res.ok) {
                        throw new Error('Erro na rede');
                    }
                    return res.json();
                })
                .then(data => {
                    if (data.success) {
                        // Feedback visual de sucesso
                        btn.innerHTML = '<i class="fas fa-check"></i>';
                        btn.style.background = '#3b82f6';
                        
                        // Atualizar a interface sem recarregar a página
                        setTimeout(() => {
                            atualizarInterfaceAposCancelamento(card, id);
                        }, 1000);
                    } else {
                        throw new Error(data.message || 'Erro desconhecido');
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    
                    // Restaurar botão e mostrar erro
                    btn.innerHTML = '<i class="fas fa-times"></i>';
                    btn.style.background = '#3b82f6';
                    btn.disabled = false;
                    
                    alert('Erro ao cancelar agendamento: ' + error.message);
                });
        }
    });
});

// Função para atualizar a interface após cancelamento
function atualizarInterfaceAposCancelamento(card, idAgendamento) {
    if (!card) return;
    
    // Atualizar status do card
    card.setAttribute('data-status', 'cancelado');
    
    // Atualizar badge de status
    const badge = card.querySelector('.status-badge');
    if (badge) {
        badge.className = 'status-badge status-cancelado';
        badge.textContent = 'Cancelado';
    }
    
    // Remover botões de ação (cancelar e reagendar)
    const actionsCompact = card.querySelector('.agendamento-actions-compact');
    if (actionsCompact) {
        const btnCancelar = actionsCompact.querySelector('.btn-cancelar-compact');
        const btnReagendar = actionsCompact.querySelector('.btn-reagendar-compact');
        const btnFinalizar = card.querySelector('.btn-finalizar');
        
        if (btnCancelar) btnCancelar.remove();
        if (btnReagendar) btnReagendar.remove();
        if (btnFinalizar) btnFinalizar.remove();
        
        // Adicionar mensagem de cancelado
        const mensagemCancelado = document.createElement('div');
        mensagemCancelado.className = 'mensagem-cancelado';
        mensagemCancelado.innerHTML = '<i class="fas fa-info-circle"></i> Este agendamento foi cancelado';
        mensagemCancelado.style.cssText = `
            background: #fef2f2;
            color: #dc2626;
            padding: 0.5rem;
            border-radius: 6px;
            font-size: 0.8rem;
            text-align: center;
            margin: 1rem 0;
            border: 1px solid #fecaca;
        `;
        
        actionsCompact.parentNode.insertBefore(mensagemCancelado, actionsCompact.nextSibling);
    }
    
    // Feedback para o usuário
    mostrarNotificacao('Agendamento cancelado com sucesso!', 'success');
}

// Função para mostrar notificações
function mostrarNotificacao(mensagem, tipo = 'info') {
    // Remover notificação anterior se existir
    const notificacaoAnterior = document.querySelector('.notificacao-flutuante');
    if (notificacaoAnterior) {
        notificacaoAnterior.remove();
    }
    
    const notificacao = document.createElement('div');
    notificacao.className = `notificacao-flutuante notificacao-${tipo}`;
    notificacao.textContent = mensagem;
    notificacao.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${tipo === 'success' ? '#3b82f6' : '#3b82f6'};
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        z-index: 10000;
        font-weight: 500;
        animation: slideIn 0.3s ease;
    `;
    
    document.body.appendChild(notificacao);
    
    // Remover após 3 segundos
    setTimeout(() => {
        if (notificacao.parentNode) {
            notificacao.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => notificacao.remove(), 300);
        }
    }, 3000);
}

// Adicionar estilos CSS para a animação
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOut {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);


    // -----------------------------------------
    // REAGENDAR / EDITAR
    // -----------------------------------------
// -----------------------------------------
// POPUP DE EDIÇÃO
// -----------------------------------------
const overlayEdicao = document.getElementById("overlayEdicao");
const popupEdicao = document.getElementById("cardEdicao");
const btnFecharEdicao = document.getElementById("fecharEdicao");

let edicaoID = null;

// abrir popup de edição
document.querySelectorAll(".btn-reagendar-compact").forEach(btn => {
    btn.addEventListener("click", () => {
        const card = btn.closest(".agendamento-card");
        edicaoID = card.querySelector(".btn-cancelar-compact")?.dataset.id;
        
        if (!edicaoID) return;
        
        // Carregar dados do agendamento
        carregarDadosEdicao(edicaoID);
        
        // Mostrar popup
        if (overlayEdicao) overlayEdicao.style.display = "flex";
        if (popupEdicao) popupEdicao.style.display = "block";
    });
});

// fechar popup de edição
if (btnFecharEdicao) {
    btnFecharEdicao.addEventListener("click", () => {
        if (overlayEdicao) overlayEdicao.style.display = "none";
        if (popupEdicao) popupEdicao.style.display = "none";
    });
}

// carregar dados para edição
async function carregarDadosEdicao(idAgendamento) {
    try {
        const response = await fetch(`../php/carregar_edicao.php?id=${idAgendamento}`);
        const data = await response.json();
        
        if (data.success) {
            // Preencher formulário
            document.getElementById("id_agendamento_edicao").value = idAgendamento;
            document.getElementById("assuntoEdicao").value = data.agendamento.assunto;
            document.getElementById("tipoEdicao").value = data.agendamento.tipo_agendamento;
            
            // Carregar serviços
            carregarServicos(data.agendamento.id_funcionario, data.agendamento.id_service);
            
            // Carregar datas e horários
            carregarDatasHorarios(data.agendamento.id_funcionario, data.agendamento.id_agenda);
            
        } else {
            alert('Erro ao carregar dados: ' + data.message);
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('Erro ao carregar dados do agendamento.');
    }
}

// carregar serviços - VERSÃO CORRIGIDA
async function carregarServicos(idFuncionario, idServicoSelecionado) {
    console.log("=== CARREGAR SERVIÇOS ===");
    console.log("ID Funcionario:", idFuncionario);
    console.log("ID Servico Selecionado:", idServicoSelecionado, "(tipo:", typeof idServicoSelecionado + ")");
    
    try {
        const response = await fetch(`../php/carregar_servicos.php?id_funcionario=${idFuncionario}`);
        
        if (!response.ok) {
            throw new Error(`Erro HTTP: ${response.status}`);
        }
        
        const data = await response.json();
        console.log("Resposta completa do servidor:", data);
        
        const selectServico = document.getElementById("servicoEdicao");
        selectServico.innerHTML = '<option value="">Selecione um serviço</option>';
        
        if (data.success && data.servicos && data.servicos.length > 0) {
            console.log("Serviços disponíveis:", data.servicos);
            
            let servicoSelecionadoEncontrado = false;
            
            data.servicos.forEach(servico => {
                const option = document.createElement("option");
                option.value = servico.id_servico;
                option.textContent = servico.nome;
                
                // Converter para número para comparação correta
                const servicoId = parseInt(servico.id_servico);
                const selecionadoId = parseInt(idServicoSelecionado);
                
                // Verificar se é o serviço selecionado
                const isSelected = (servicoId === selecionadoId);
                option.selected = isSelected;
                
                if (isSelected) {
                    servicoSelecionadoEncontrado = true;
                    console.log(`✅ Serviço selecionado encontrado: ${servico.id_servico} - ${servico.nome}`);
                }
                
                selectServico.appendChild(option);
            });
            
            // Se o serviço selecionado não foi encontrado, selecionar o primeiro
            if (!servicoSelecionadoEncontrado && data.servicos.length > 0) {
                selectServico.value = data.servicos[0].id_servico;
                console.log(`⚠️ Serviço selecionado não encontrado. Selecionando o primeiro: ${data.servicos[0].id_servico}`);
            }
            
            console.log("Select final:", selectServico.value);
            
        } else {
            console.error('Nenhum serviço disponível ou erro:', data.message);
            // Criar uma opção padrão se não houver serviços
            const option = document.createElement("option");
            option.value = "";
            option.textContent = "Nenhum serviço disponível";
            option.disabled = true;
            option.selected = true;
            selectServico.appendChild(option);
        }
    } catch (error) {
        console.error('Erro ao carregar serviços:', error);
        
        const selectServico = document.getElementById("servicoEdicao");
        selectServico.innerHTML = '<option value="">Erro ao carregar serviços</option>';
    }
}

// carregar datas e horários
async function carregarDatasHorarios(idFuncionario, idAgendaSelecionado) {
    try {
        const response = await fetch(`../php/carregar_horarios.php?id_funcionario=${idFuncionario}&id_agendamento=${edicaoID}`);
        const data = await response.json();
        
        const selectData = document.getElementById("dataEdicao");
        const selectHorario = document.getElementById("horarioEdicao");
        
        selectData.innerHTML = '<option value="">Selecione uma data</option>';
        selectHorario.innerHTML = '<option value="">Selecione um horário</option>';
        
        if (data.success) {
            // Agrupar horários por data
            const horariosPorData = {};
            data.horarios.forEach(horario => {
                if (!horariosPorData[horario.data_ag]) {
                    horariosPorData[horario.data_ag] = [];
                }
                horariosPorData[horario.data_ag].push(horario);
            });
            
            // Preencher datas
            Object.keys(horariosPorData).forEach(dataStr => {
                const option = document.createElement("option");
                option.value = dataStr;
                option.textContent = new Date(dataStr + 'T00:00:00').toLocaleDateString('pt-BR');
                selectData.appendChild(option);
            });
            
            // Quando selecionar data, carregar horários
            selectData.addEventListener("change", function() {
                const dataSelecionada = this.value;
                selectHorario.innerHTML = '<option value="">Selecione um horário</option>';
                
                if (dataSelecionada && horariosPorData[dataSelecionada]) {
                    horariosPorData[dataSelecionada].forEach(horario => {
                        const option = document.createElement("option");
                        option.value = horario.id_agenda;
                        option.textContent = horario.horario.substring(0, 5);
                        selectHorario.appendChild(option);
                    });
                }
            });
            
            // Selecionar data e horário atual do agendamento
            if (data.agendaAtual) {
                selectData.value = data.agendaAtual.data_ag;
                selectData.dispatchEvent(new Event('change'));
                
                // Esperar um pouco para o horário ser carregado
                setTimeout(() => {
                    selectHorario.value = idAgendaSelecionado;
                }, 100);
            }
        }
    } catch (error) {
        console.error('Erro:', error);
    }
}

// enviar edição
document.getElementById("formEdicao")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    
    const formData = new FormData(e.target);
    
    try {
        const response = await fetch("../php/processa_edicao.php", {
            method: "POST",
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            alert("Agendamento atualizado com sucesso!");
            if (overlayEdicao) overlayEdicao.style.display = "none";
            if (popupEdicao) popupEdicao.style.display = "none";
            location.reload(); // Recarrega para mostrar as mudanças
        } else {
            alert("Erro ao atualizar: " + data.message);
        }
    } catch (error) {
        console.error('Erro:', error);
        alert('Erro ao atualizar agendamento.');
    }
});

// fechar modal edição ao clicar fora
if (overlayEdicao) {
    overlayEdicao.addEventListener("click", (e) => {
        if (e.target === overlayEdicao) {
            popupEdicao.style.display = "none";
            overlayEdicao.style.display = "none";
        }
    });
}

    // -----------------------------------------
    // FECHAR MODAIS AO CLICAR FORA (OVERLAY)
    // -----------------------------------------
    if (overlayAvaliacao) {
        overlayAvaliacao.addEventListener("click", (e) => {
            if (e.target === overlayAvaliacao) {
                popupAvaliacao.style.display = "none";
                overlayAvaliacao.style.display = "none";
            }
        });
    }

    if (overlayConfirmacao) {
        overlayConfirmacao.addEventListener("click", (e) => {
            if (e.target === overlayConfirmacao) {
                popupConfirmacao.style.display = "none";
                overlayConfirmacao.style.display = "none";
            }
        });
    }

});
</script>
</body>
</html>