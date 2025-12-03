
<?php
session_start();
include("../php/conexao.php");

if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'admin') {
    header('Location: ../index.php');
    exit();
}

$id_corretora = $_SESSION['id_corretora'];
$nome_corretora = $_SESSION['nome_corretora'];

// Buscar dados da corretora
$sql_corretora = "SELECT * FROM corretora WHERE id_corretora = $id_corretora";
$result_corretora = mysqli_query($id, $sql_corretora);
$corretora = mysqli_fetch_assoc($result_corretora);

// Buscar estatísticas (SEM agenda pessoal do admin)
$sql_stats = "
    SELECT 
        (SELECT COUNT(*) FROM agendamento) as total_agendamentos,
        (SELECT COUNT(*) FROM funcionario WHERE id_corretora = $id_corretora) as total_funcionarios,
        (SELECT COUNT(*) FROM cliente) as total_clientes,
        (SELECT COUNT(*) FROM servico WHERE id_corretora = $id_corretora) as total_servicos,
        (SELECT COUNT(*) FROM avaliacao av 
         JOIN agendamento ag ON av.id_agendamento = ag.id_agendamento 
         JOIN agenda ad ON ag.id_agenda = ad.id_agenda 
         JOIN funcionario f ON ad.id_funcionario = f.id_funcionario 
         WHERE f.id_corretora = $id_corretora) as total_avaliacoes
";

$result_stats = mysqli_query($id, $sql_stats);
$stats = mysqli_fetch_assoc($result_stats);

// Buscar funcionários da corretora
$sql_funcionarios = "SELECT * FROM funcionario WHERE id_corretora = $id_corretora ORDER BY nome";
$result_funcionarios = mysqli_query($id, $sql_funcionarios);
$funcionarios = mysqli_fetch_all($result_funcionarios, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Painel da Corretora - ADR Seguros</title>
    <!-- FONT AWESOME LOCAL -->
    <link href="../css/fontawesome/fontawesome-free-7.1.0-web/css/all.min.css" rel="stylesheet">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
        }

        body {
            background: #ffffff;
            color: #000000;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        /* SIDEBAR BRANCO COM BORDAS */
        .sidebar {
            width: 280px;
            background: #ffffff;
            color: #000000;
            padding: 2rem 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            border-right: 1px solid #e5e7eb;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
        }

        .logo-container {
            padding: 0 2rem 2rem;
            border-bottom: 1px solid #e5e7eb;
            margin-bottom: 2rem;
        }

        .logo img {
            max-width: 120px;
            height: auto;
            position: relative;
            left: 40px;
            top: -30px;
        }
        .text-logo{
            font-size: 35px;     
            font-weight: bold;    
            font-family: Georgia, serif; 
            position: relative;
            top: 5px;
            left: -68px;
        }

        .nav {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            padding: 0 1rem;
            flex: 1;
        }

        .nav-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.5rem;
            color: #374151;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
            border: 1px solid transparent;
        }

        .nav-item:hover {
            background: #f3f4f6;
            border-color: #3b82f6;
        }

        .nav-item.active {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .nav-item-content {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
        }

        .nav-item i {
            width: 20px;
            text-align: center;
        }

        .badge {
            background: #3b82f6;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            min-width: 20px;
            text-align: center;
        }
/* LOGOUT BUTTON IN SIDEBAR */
.logout-container {
    margin-top: auto;
    padding: 1rem;
    border-top: 1px solid #e5e7eb;
}

.btn-sair-sidebar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    padding: 1rem 1.5rem;
    background: transparent;
    color: #374151;
    border: 1px solid transparent;
    border-radius: 12px;
    cursor: pointer;
    font-weight: 500;
    transition: all 0.3s ease;
    text-decoration: none;
}

.btn-sair-sidebar:hover {
    background: #f3f4f6;
    border-color: #3b82f6;
}

.btn-sair-content {
    display: flex;
    align-items: center;
    gap: 1rem;
    flex: 1;
}

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            background: #ffffff;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #e5e7eb;
        }

        .header h1 {
            font-size: 1.875rem;
            font-weight: 700;
            color: #000000;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-info {
            text-align: right;
        }

        .user-name {
            font-weight: 600;
            color: #000000;
        }

        .user-role {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.125rem;
        }

        /* STATS GRID */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: #ffffff;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e5e7eb;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-title {
            font-size: 0.875rem;
            color: #6b7280;
            font-weight: 600;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            background: #3b82f6;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .stat-change {
            font-size: 0.875rem;
            color: #10b981;
            font-weight: 600;
        }

        /* QUICK ACTIONS */
        .quick-actions {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
        }

        .section-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #000000;
            margin-bottom: 1.5rem;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.75rem;
            padding: 1.5rem 1rem;
            background: #f8fafc;
            border: 2px dashed #d1d5db;
            border-radius: 12px;
            color: #374151;
            text-decoration: none;
            transition: all 0.3s ease;
            text-align: center;
        }

        .action-btn:hover {
            border-color: #3b82f6;
            color: #3b82f6;
            background: #eff6ff;
        }

        .action-icon {
            width: 48px;
            height: 48px;
            background: #e5e7eb;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            transition: all 0.3s ease;
            color: #374151;
        }

        .action-btn:hover .action-icon {
            background: #3b82f6;
            color: white;
        }

        /* RECENT ACTIVITY */
        .recent-activity {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e5e7eb;
            margin-bottom: 2rem;
        }

        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            background: #3b82f6;
            font-size: 1rem;
        }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 600;
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .activity-time {
            font-size: 0.875rem;
            color: #6b7280;
        }

        /* FUNCIONÁRIOS */
        .funcionarios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .funcionario-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e5e7eb;
        }

        .funcionario-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }

        .funcionario-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.125rem;
        }

        .funcionario-info h3 {
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .funcionario-info p {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .funcionario-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-top: 1rem;
        }

        .func-stat {
            text-align: center;
            padding: 0.5rem;
            background: #f8fafc;
            border-radius: 8px;
        }

        .func-stat-value {
            font-weight: 600;
            color: #000000;
            font-size: 1.125rem;
        }

        .func-stat-label {
            font-size: 0.75rem;
            color: #5f6369ff;
        }

        /* FOOTER */
        .footer {
            background: #000000ff;
            border-top: 1px solid #e5e7eb;
            padding: 1.5rem 2rem;
            margin-left: 280px;
            text-align: left;
        }

        .copyright {
            color: #dfd4d4ff;
            font-size: 0.875rem;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .footer {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="logo-container">
            <div class="logo">
                <img src="../img/logomenor.png" alt="Logo ADR">
                <label class="text-logo">ADR</label>
            </div>
        </div>
        <nav class="nav">
            <a href="tela_corretora.php" class="nav-item active">
                <div class="nav-item-content">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </div>
            </a>
            <a href="clientes_admin.php" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-user-friends"></i>
                    <span>Clientes</span>
                </div>
                <span class="badge"><?php echo $stats['total_clientes']; ?></span>
            </a>
            <a href="tela_avaliacoes.php" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-star"></i>
                    <span>Avaliações</span>
                </div>
                <span class="badge"><?php echo $stats['total_avaliacoes']; ?></span>
            </a>
            <a href="meufuncionario.php" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-users"></i>
                    <span>Funcionários</span>
                </div>
                <span class="badge"><?php echo $stats['total_funcionarios']; ?></span>
            </a>
            <a href="tela_servicos.php?action=add" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Serviços</span>
                </div>
                <span class="badge"><?php echo $stats['total_servicos']; ?></span>
            </a>

            <!-- BOTÃO SAIR NA SIDEBAR -->
            <div class="logout-container">
                <form action="../php/logout.php" method="POST" style="width: 100%;">
                    <button type="submit" class="btn-sair-sidebar">
                        <div class="btn-sair-content">
                            <i class="fas fa-sign-out-alt"></i>
                            <span>Sair</span>
                        </div>
                    </button>
                </form>
            </div>
        </nav>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <header class="header">
            <h1>Painel da Corretora</h1>
            <div class="user-menu">
                <div class="user-info">
                    <div class="user-name"><?php echo $corretora['nome']; ?></div>
                    <div class="user-role">Administrador</div>
                </div>
                <div class="avatar"><?php echo strtoupper(substr($corretora['nome'], 0, 1)); ?></div>
            </div>
        </header>

        <!-- STATS GRID (SEM AGENDA PESSOAL) -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">TOTAL AGENDAMENTOS</div>
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['total_agendamentos']; ?></div>
                <div class="stat-change">+12 este mês</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">FUNCIONÁRIOS</div>
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['total_funcionarios']; ?></div>
                <div class="stat-change">Ativos</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">CLIENTES</div>
                    <div class="stat-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['total_clientes']; ?></div>
                <div class="stat-change">+23 este mês</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">SERVIÇOS ATIVOS</div>
                    <div class="stat-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['total_servicos']; ?></div>
                <div class="stat-change">Cadastrados</div>
            </div>
        </div>

        <!-- QUICK ACTIONS ATUALIZADOS -->
        <div class="quick-actions">
            <h2 class="section-title">Ações Rápidas</h2>
            <div class="actions-grid">
                <a href="meufuncionario.php" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <span>Novo Funcionário</span>
                </a>

                <a href="clientes_admin.php" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <span>Gerenciar Clientes</span>
                </a>

                <a href="tela_avaliacoes.php" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <span>Ver Avaliações</span>
                </a>

                <a href="tela_servicos.php?action=add" class="action-btn">
                    <div class="action-icon">
                        <i class="fas fa-clipboard-list"></i>
                    </div>
                    <span>Cadastrar Serviços</span>
                </a>
            </div>
        </div>

        <!-- FUNCIONÁRIOS DESTAQUE -->
        <div class="recent-activity">
            <h2 class="section-title">Funcionários da Corretora</h2>
            <div class="funcionarios-grid">
                <?php foreach($funcionarios as $funcionario): ?>
                <div class="funcionario-card">
                    <div class="funcionario-header">
                        <div class="funcionario-avatar">
                            <?php echo strtoupper(substr($funcionario['nome'], 0, 1)); ?>
                        </div>
                        <div class="funcionario-info">
                            <h3><?php echo $funcionario['nome']; ?></h3>
                            <p><?php echo $funcionario['email']; ?></p>
                        </div>
                    </div>
                    <div class="funcionario-stats">
                        <div class="func-stat">
                            <div class="func-stat-value">12</div>
                            <div class="func-stat-label">Agendamentos</div>
                        </div>
                        <div class="func-stat">
                            <div class="func-stat-value">8</div>
                            <div class="func-stat-label">Clientes</div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="footer">
        <p class="copyright">
            Copyright © Todos os direitos estão reservados - João Nilo Rosa & Vinicius Souza
        </p>
    </footer>
</body>
</html>