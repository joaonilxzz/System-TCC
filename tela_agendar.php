<?php
session_start();
include('../php/conexao.php');

// Verificar se usuário está logado e é funcionário
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'cliente') {
    header('Location: ../index.php');
    exit();
}
// Buscar corretoras disponíveis
$sql_corretoras = "SELECT * FROM corretora WHERE id_corretora IN (
    SELECT DISTINCT c.id_corretora 
    FROM corretora c 
    JOIN funcionario f ON c.id_corretora = f.id_corretora 
    JOIN agenda a ON f.id_funcionario = a.id_funcionario 
    WHERE a.status_ag = 'Disponível' 
    AND CONCAT(a.data_ag, ' ', a.horario) >= NOW()
)";
$result_corretoras = mysqli_query($id, $sql_corretoras);

// Se foi selecionada uma corretora
$corretora_selecionada = null;
$funcionarios = [];
$servicos = [];

if(isset($_GET['corretora'])) {
    $id_corretora = intval($_GET['corretora']);
    
    // Buscar dados da corretora
    $sql_corretora = "SELECT * FROM corretora WHERE id_corretora = $id_corretora";
    $result_corretora = mysqli_query($id, $sql_corretora);
    $corretora_selecionada = mysqli_fetch_assoc($result_corretora);
    

$sql_funcionarios = "SELECT f.*, 
                    (SELECT COUNT(*) FROM agenda a 
                     WHERE a.id_funcionario = f.id_funcionario 
                     AND a.status_ag = 'Disponível' 
                     AND CONCAT(a.data_ag, ' ', a.horario) >= NOW()) as horarios_disponiveis
                    FROM funcionario f 
                    WHERE f.id_corretora = $id_corretora";
    $result_funcionarios = mysqli_query($id, $sql_funcionarios);
    $funcionarios = mysqli_fetch_all($result_funcionarios, MYSQLI_ASSOC);
    
    // Buscar serviços da corretora
    $sql_servicos = "SELECT * FROM servico WHERE id_corretora = $id_corretora";
    $result_servicos = mysqli_query($id, $sql_servicos);
    $servicos = mysqli_fetch_all($result_servicos, MYSQLI_ASSOC);
}

// Se foi selecionado um funcionário
$funcionario_selecionado = null;
if(isset($_GET['funcionario'])) {
    $id_funcionario = intval($_GET['funcionario']);
    
    // Buscar dados do funcionário
    $sql_funcionario = "SELECT * FROM funcionario WHERE id_funcionario = $id_funcionario";
    $result_funcionario = mysqli_query($id, $sql_funcionario);
    $funcionario_selecionado = mysqli_fetch_assoc($result_funcionario);
}

// Se foi selecionado um serviço, buscar horários disponíveis
$servico_selecionado = null;
$horarios_disponiveis = [];
if(isset($_GET['servico'])) {
    $id_servico = intval($_GET['servico']);
    
    // Buscar dados do serviço
    $sql_servico = "SELECT * FROM servico WHERE id_servico = $id_servico";
    $result_servico = mysqli_query($id, $sql_servico);
    $servico_selecionado = mysqli_fetch_assoc($result_servico);
    
    // Buscar horários disponíveis do funcionário
    if($funcionario_selecionado) {
        $id_funcionario = $funcionario_selecionado['id_funcionario'];
        $sql_horarios = "SELECT a.id_agenda, a.data_ag, a.horario 
                        FROM agenda a 
                        WHERE a.id_funcionario = $id_funcionario 
                        AND a.status_ag = 'Disponível' 
                        AND CONCAT(a.data_ag, ' ', a.horario) >= NOW() 
                        ORDER BY a.data_ag, a.horario";
        $result_horarios = mysqli_query($id, $sql_horarios);
        $horarios_disponiveis = mysqli_fetch_all($result_horarios, MYSQLI_ASSOC);
    }
}

// Se foi selecionado um horário
$horario_selecionado = null;
if(isset($_GET['horario'])) {
    $id_agenda = intval($_GET['horario']);
    
    // Buscar dados do horário
    $sql_horario = "SELECT * FROM agenda WHERE id_agenda = $id_agenda";
    $result_horario = mysqli_query($id, $sql_horario);
    $horario_selecionado = mysqli_fetch_assoc($result_horario);
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Reunião - ADR Seguros</title>
    <link href="../css/fontawesome/fontawesome-free-7.1.0-web/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/cliente.css">
    <style>
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
            font-size: 0.9rem;
            color: #6b7280;
        }
        
        .breadcrumb a {
            color: #3b82f6;
            text-decoration: none;
        }
        
        .breadcrumb .separator {
            color: #9ca3af;
        }
        
        .breadcrumb .current {
            color: #374151;
            font-weight: 600;
        }
        
        .step-container {
            background: #ffffff;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e5e7eb;
            margin-bottom: 2rem;
        }
        
        .step-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #000000;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .step-title .step-number {
            background: #3b82f6;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .card {
            background: #ffffff;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .card.selected {
            border-color: #3b82f6;
            background: #f0f9ff;
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .card-avatar {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .card-info h3 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
            color: #000000;
        }
        
        .card-info p {
            color: #6b7280;
            font-size: 0.9rem;
        }
        
        .card-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
            font-size: 0.8rem;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #6b7280;
        }
        
        .detail-item i {
            color: #3b82f6;
            width: 16px;
        }
        
        .form-container {
            max-width: 600px;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #374151;
        }
        
        .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }
        
        .radio-group {
            display: flex;
            gap: 1rem;
        }
        
        .radio-option {
            flex: 1;
        }
        
        .radio-option input[type="radio"] {
            display: none;
        }
        
        .radio-option label {
            display: block;
            padding: 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .radio-option input[type="radio"]:checked + label {
            border-color: #3b82f6;
            background: #f0f9ff;
            color: #3b82f6;
            font-weight: 600;
        }
        
        .navigation-actions {
            display: flex;
            justify-content: space-between;
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e5e7eb;
        }
        
        .btn-voltar {
            background: #6b7280;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-voltar:hover {
            background: #4b5563;
        }
        
        .btn-continuar {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-continuar:hover {
            background: #2563eb;
        }
        
        .btn-confirmar {
            background: #10b981;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-confirmar:hover {
            background: #059669;
        }
        
        .summary-card {
            background: #f8fafc;
            padding: 1.5rem;
            border-radius: 12px;
            border-left: 4px solid #3b82f6;
            margin-bottom: 1.5rem;
        }
        
        .summary-item {
            display: flex;
            justify-content: between;
            margin-bottom: 0.75rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .summary-item:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .summary-label {
            font-weight: 600;
            color: #374151;
            min-width: 120px;
        }
        
        .summary-value {
            color: #6b7280;
            flex: 1;
        }

        /* ESTILOS PARA HORÁRIOS */
        .horarios-container {
            margin-top: 1.5rem;
        }

        .data-section {
            margin-bottom: 2rem;
        }

        .data-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e5e7eb;
        }

        .horarios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 1rem;
        }

        .horario-card {
            background: #ffffff;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }

        .horario-card:hover {
            border-color: #3b82f6;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }

        .horario-time {
            font-size: 1.1rem;
            font-weight: 600;
            color: #000000;
            margin-bottom: 0.5rem;
        }

        .horario-status {
            font-size: 0.8rem;
            font-weight: 500;
            padding: 0.25rem 0.5rem;
            border-radius: 12px;
        }

        .horario-status.disponivel {
            background: #d1fae5;
            color: #065f46;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
            background: #f8fafc;
            border-radius: 12px;
            border: 2px dashed #e5e7eb;
        }

        .empty-state h3 {
            margin-bottom: 0.5rem;
            color: #374151;
        }
                .btn-confirmar:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }

        .btn-confirmar:disabled:hover {
            background: #9ca3af;
        }

        .fa-spin {
            animation: fa-spin 1s infinite linear;
        }

        @keyframes fa-spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="logo-container">
            <div class="logo">
                <img src="../img/logomenor.png" alt="ADR Seguros">
            </div>
        </div>

        <nav class="nav">
            <a href="telalogado.php" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-home"></i>
                    <span>Tela Inicial</span>
                </div>
            </a>
            
            <a href="tela_agendar.php" class="nav-item active">
                <div class="nav-item-content">
                    <i class="fas fa-calendar-plus"></i>
                    <span>Agendar Reunião</span>
                </div>
            </a>
            
            <a href="tela_agendamentos.php" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Meus Agendamentos</span>
                </div>
            </a>
        </nav>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <header class="header">
            <h1>Agendar Nova Reunião</h1>
            <div class="user-menu">
                <div class="user-info">
                    <div class="user-name"><?php echo $_SESSION['tipo_usuario']; ?></div>
                    <div class="user-role">Cliente</div>
                </div>
                <div class="avatar"><?php echo strtoupper(substr($_SESSION['tipo_usuario'], 0, 1)); ?></div>
                <form action="../php/logout.php" method="POST">
                    <button type="submit" class="btn-sair">Sair</button>
                </form>
            </div>
        </header>

        <!-- BREADCRUMB -->
        <div class="breadcrumb">
            <a href="tela_agendar.php">Corretoras</a>
            <span class="separator">›</span>
            <?php if($corretora_selecionada): ?>
                <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>"><?php echo $corretora_selecionada['nome']; ?></a>
                <span class="separator">›</span>
            <?php endif; ?>
            <?php if($funcionario_selecionado): ?>
                <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>&funcionario=<?php echo $funcionario_selecionado['id_funcionario']; ?>"><?php echo $funcionario_selecionado['nome']; ?></a>
                <span class="separator">›</span>
            <?php endif; ?>
            <?php if($servico_selecionado): ?>
                <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>&funcionario=<?php echo $funcionario_selecionado['id_funcionario']; ?>&servico=<?php echo $servico_selecionado['id_servico']; ?>"><?php echo $servico_selecionado['nome']; ?></a>
                <span class="separator">›</span>
            <?php endif; ?>
            <?php if($horario_selecionado): ?>
                <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>&funcionario=<?php echo $funcionario_selecionado['id_funcionario']; ?>&servico=<?php echo $servico_selecionado['id_servico']; ?>&horario=<?php echo $horario_selecionado['id_agenda']; ?>">Horário</a>
                <span class="separator">›</span>
            <?php endif; ?>
            <span class="current">
                <?php echo $horario_selecionado ? 'Detalhes' : ($servico_selecionado ? 'Horário' : ($funcionario_selecionado ? 'Serviço' : ($corretora_selecionada ? 'Corretor' : 'Corretora'))); ?>
            </span>
        </div>

        <!-- PASSO 1: ESCOLHER CORRETORA -->
        <?php if(!$corretora_selecionada): ?>
        <div class="step-container">
            <div class="step-title">
                <span class="step-number">1</span>
                <span>Escolha uma Corretora</span>
            </div>
            
            <div class="grid-container">
                <?php if(mysqli_num_rows($result_corretoras) > 0): ?>
                    <?php while($corretora = mysqli_fetch_assoc($result_corretoras)): ?>
                        <a href="tela_agendar.php?corretora=<?php echo $corretora['id_corretora']; ?>" class="card">
                            <div class="card-header">
                                <div class="card-avatar">
                                    <i class="fas fa-building"></i>
                                </div>
                                <div class="card-info">
                                    <h3><?php echo $corretora['nome']; ?></h3>
                                    <p><?php echo $corretora['cidade']; ?></p>
                                </div>
                            </div>
                            <div class="card-details">
                                <div class="detail-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?php echo substr($corretora['hora_abre'], 0, 5); ?> - <?php echo substr($corretora['hora_fecha'], 0, 5); ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-phone"></i>
                                    <span><?php echo $corretora['telefone']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo $corretora['endereco']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-users"></i>
                                    <span>Corretores disponíveis</span>
                                </div>
                            </div>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>Nenhuma corretora disponível</h3>
                        <p>Volte mais tarde para encontrar corretoras com horários disponíveis</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- PASSO 2: ESCOLHER FUNCIONÁRIO/CORRETOR -->
        <?php if($corretora_selecionada && !$funcionario_selecionado): ?>
        <div class="step-container">
            <div class="step-title">
                <span class="step-number">2</span>
                <span>Escolha um Corretor - <?php echo $corretora_selecionada['nome']; ?></span>
            </div>
            
            <div class="grid-container">
                <?php if(count($funcionarios) > 0): ?>
                    <?php foreach($funcionarios as $funcionario): ?>
                        <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>&funcionario=<?php echo $funcionario['id_funcionario']; ?>" class="card">
                            <div class="card-header">
                                <div class="card-avatar">
                                    <?php echo strtoupper(substr($funcionario['nome'], 0, 1)); ?>
                                </div>
                                <div class="card-info">
                                    <h3><?php echo $funcionario['nome']; ?></h3>
                                    <p>Corretor</p>
                                </div>
                            </div>
                            <div class="card-details">
                                <div class="detail-item">
                                    <i class="fas fa-envelope"></i>
                                    <span><?php echo $funcionario['email']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-phone"></i>
                                    <span><?php echo $funcionario['telefone']; ?></span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-star"></i>
                                    <span>Avaliação: 4.8</span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-calendar-check"></i>
                                    <span>Horários disponíveis</span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>Nenhum corretor disponível</h3>
                        <p>Não há corretores com horários disponíveis nesta corretora no momento</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="navigation-actions">
                <a href="tela_agendar.php" class="btn-voltar">
                    <i class="fas fa-arrow-left"></i>
                    Voltar para Corretoras
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- PASSO 3: ESCOLHER SERVIÇO -->
        <?php if($funcionario_selecionado && !$servico_selecionado): ?>
        <div class="step-container">
            <div class="step-title">
                <span class="step-number">3</span>
                <span>Escolha um Serviço - <?php echo $funcionario_selecionado['nome']; ?></span>
            </div>
            
            <div class="grid-container">
                <?php if(count($servicos) > 0): ?>
                    <?php foreach($servicos as $servico): ?>
                        <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>&funcionario=<?php echo $funcionario_selecionado['id_funcionario']; ?>&servico=<?php echo $servico['id_servico']; ?>" class="card">
                            <div class="card-header">
                                <div class="card-avatar" style="background: #10b981;">
                                    <i class="fas fa-cog"></i>
                                </div>
                                <div class="card-info">
                                    <h3><?php echo $servico['nome']; ?></h3>
                                    <p>Serviço disponível</p>
                                </div>
                            </div>
                            <div class="card-details">
                                <div class="detail-item">
                                    <i class="fas fa-clock"></i>
                                    <span>Duração: 1h</span>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-info-circle"></i>
                                    <span>Consulta detalhada</span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>Nenhum serviço disponível</h3>
                        <p>Esta corretora não possui serviços cadastrados no momento</p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="navigation-actions">
                <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>" class="btn-voltar">
                    <i class="fas fa-arrow-left"></i>
                    Voltar para Corretores
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- PASSO 3.5: ESCOLHER HORÁRIO -->
        <?php if($servico_selecionado && !$horario_selecionado): ?>
        <div class="step-container">
            <div class="step-title">
                <span class="step-number">3.5</span>
                <span>Escolha um Horário - <?php echo $funcionario_selecionado['nome']; ?></span>
            </div>
            
            <!-- RESUMO -->
            <div class="summary-card">
                <h3 style="margin-bottom: 1rem; color: #000000;">Resumo Parcial</h3>
                <div class="summary-item">
                    <span class="summary-label">Corretora:</span>
                    <span class="summary-value"><?php echo $corretora_selecionada['nome']; ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Corretor:</span>
                    <span class="summary-value"><?php echo $funcionario_selecionado['nome']; ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Serviço:</span>
                    <span class="summary-value"><?php echo $servico_selecionado['nome']; ?></span>
                </div>
            </div>
            
            <!-- HORÁRIOS DISPONÍVEIS -->
            <div class="horarios-container">
                <h3 style="margin-bottom: 1.5rem; color: #000000;">Horários Disponíveis</h3>
                
                <?php if(count($horarios_disponiveis) > 0): ?>
                    <?php 
                    // Agrupar horários por data
                    $horarios_por_data = [];
                    foreach($horarios_disponiveis as $horario) {
                        $data = $horario['data_ag'];
                        $horarios_por_data[$data][] = $horario;
                    }
                    ?>
                    
                    <?php foreach($horarios_por_data as $data => $horarios): ?>
                        <div class="data-section">
                            <h4 class="data-title">
                                <?php echo date('d/m/Y', strtotime($data)); ?> 
                                - <?php echo date('l', strtotime($data)); ?>
                            </h4>
                            <div class="horarios-grid">
                                <?php foreach($horarios as $horario): ?>
                                    <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>&funcionario=<?php echo $funcionario_selecionado['id_funcionario']; ?>&servico=<?php echo $servico_selecionado['id_servico']; ?>&horario=<?php echo $horario['id_agenda']; ?>" 
                                       class="horario-card">
                                        <div class="horario-time">
                                            <?php echo substr($horario['horario'], 0, 5); ?>
                                        </div>
                                        <div class="horario-status disponivel">
                                            Disponível
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>Nenhum horário disponível</h3>
                        <p>Este corretor não possui horários disponíveis no momento</p>
                        <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>&funcionario=<?php echo $funcionario_selecionado['id_funcionario']; ?>" class="btn-primary">
                            Escolher Outro Corretor
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="navigation-actions">
                <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>&funcionario=<?php echo $funcionario_selecionado['id_funcionario']; ?>" class="btn-voltar">
                    <i class="fas fa-arrow-left"></i>
                    Voltar para Serviços
                </a>
            </div>
        </div>
        <?php endif; ?>

        <!-- PASSO 4: DETALHES DA REUNIÃO -->
        <?php if($horario_selecionado): ?>
        <div class="step-container">
            <div class="step-title">
                <span class="step-number">4</span>
                <span>Detalhes da Reunião</span>
            </div>
            
            <!-- RESUMO -->
            <div class="summary-card">
                <h3 style="margin-bottom: 1rem; color: #000000;">Resumo do Agendamento</h3>
                <div class="summary-item">
                    <span class="summary-label">Corretora:</span>
                    <span class="summary-value"><?php echo $corretora_selecionada['nome']; ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Corretor:</span>
                    <span class="summary-value"><?php echo $funcionario_selecionado['nome']; ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Serviço:</span>
                    <span class="summary-value"><?php echo $servico_selecionado['nome']; ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Data:</span>
                    <span class="summary-value"><?php echo date('d/m/Y', strtotime($horario_selecionado['data_ag'])); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Horário:</span>
                    <span class="summary-value"><?php echo substr($horario_selecionado['horario'], 0, 5); ?></span>
                </div>
            </div>
            
            <!-- FORMULÁRIO -->
            <div class="form-container">
                <form action="../php/processa_agendamento.php" method="POST">
                    <input type="hidden" name="id_corretora" value="<?php echo $corretora_selecionada['id_corretora']; ?>">
                    <input type="hidden" name="id_funcionario" value="<?php echo $funcionario_selecionado['id_funcionario']; ?>">
                    <input type="hidden" name="id_servico" value="<?php echo $servico_selecionado['id_servico']; ?>">
                    <input type="hidden" name="id_agenda" value="<?php echo $horario_selecionado['id_agenda']; ?>">
                    
                    <div class="form-group">
                        <label for="assunto">Assunto da Reunião *</label>
                        <textarea 
                            id="assunto" 
                            name="assunto" 
                            class="form-control" 
                            placeholder="Descreva brevemente o motivo da reunião, suas necessidades de seguro, dúvidas, etc."
                            required
                        ></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label>Modalidade da Reunião *</label>
                        <div class="radio-group">
                            <div class="radio-option">
                                <input type="radio" id="presencial" name="tipo_agendamento" value="presencial" required>
                                <label for="presencial">
                                    <i class="fas fa-building"></i><br>
                                    Presencial
                                </label>
                            </div>
                            <div class="radio-option">
                                <input type="radio" id="online" name="tipo_agendamento" value="online" required>
                                <label for="online">
                                    <i class="fas fa-video"></i><br>
                                    Online
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="navigation-actions">
                        <a href="tela_agendar.php?corretora=<?php echo $corretora_selecionada['id_corretora']; ?>&funcionario=<?php echo $funcionario_selecionado['id_funcionario']; ?>&servico=<?php echo $servico_selecionado['id_servico']; ?>" class="btn-voltar">
                            <i class="fas fa-arrow-left"></i>
                            Voltar para Horários
                        </a>
<button type="submit" class="btn-confirmar">
    <i class="fas fa-calendar-check"></i>
    Confirmar Agendamento
</button>

<script>
// Apenas validação básica sem interferir no envio
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const btnConfirmar = document.getElementById('btnConfirmar');
    
    form.addEventListener('submit', function(e) {
        // Validação simples
        const assunto = document.getElementById('assunto');
        const tipoPresencial = document.getElementById('presencial');
        const tipoOnline = document.getElementById('online');
        
        if (!assunto.value.trim()) {
            e.preventDefault();
            alert('Por favor, descreva o assunto da reunião.');
            assunto.focus();
            return;
        }
        
        if (!tipoPresencial.checked && !tipoOnline.checked) {
            e.preventDefault();
            alert('Por favor, selecione o tipo de reunião.');
            return;
        }
        
        // Se passou na validação, mostrar loading
        btnConfirmar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processando...';
        btnConfirmar.disabled = true;
        
        // Permitir o envio do formulário
    });
});
function verificarDados() {
    const form = document.querySelector('form');
    const formData = new FormData(form);
    
    let debugInfo = "=== DADOS QUE SERÃO ENVIADOS ===\n\n";
    
    // Dados dos campos hidden
    debugInfo += "CAMPOS HIDDEN:\n";
    debugInfo += `id_corretora: ${formData.get('id_corretora')}\n`;
    debugInfo += `id_funcionario: ${formData.get('id_funcionario')}\n`;
    debugInfo += `id_servico: ${formData.get('id_servico')}\n`;
    debugInfo += `id_agenda: ${formData.get('id_agenda')}\n\n`;
    
    // Dados dos campos visíveis
    debugInfo += "CAMPOS VISÍVEIS:\n";
    debugInfo += `assunto: ${formData.get('assunto')}\n`;
    debugInfo += `tipo_agendamento: ${formData.get('tipo_agendamento')}\n\n`;
    
    // Verificar se todos os campos estão preenchidos
    const camposObrigatorios = ['id_corretora', 'id_funcionario', 'id_servico', 'id_agenda', 'assunto', 'tipo_agendamento'];
    const camposVazios = [];
    
    camposObrigatorios.forEach(campo => {
        if (!formData.get(campo)) {
            camposVazios.push(campo);
        }
    });
    
    debugInfo += `CAMPOS VAZIOS: ${camposVazios.length > 0 ? camposVazios.join(', ') : 'NENHUM'}\n`;
    debugInfo += `ACTION DO FORM: ${form.getAttribute('action')}`;
    
    console.log(debugInfo);
    alert(debugInfo);
}

// Verificar se há mensagem de erro na sessão
<?php if (isset($_SESSION['erro_agendamento'])): ?>
alert("ERRO DO SERVIDOR: <?php echo $_SESSION['erro_agendamento']; ?>");
<?php 
unset($_SESSION['erro_agendamento']);
endif; 
?>
</script>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>