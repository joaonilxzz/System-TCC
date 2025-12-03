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

// Buscar estatísticas
$sql_stats = "
    SELECT 
        (SELECT COUNT(*) FROM agendamento ag 
         JOIN agenda ad ON ag.id_agenda = ad.id_agenda 
         JOIN funcionario f ON ad.id_funcionario = f.id_funcionario 
         WHERE f.id_corretora = $id_corretora) as total_agendamentos,
        (SELECT COUNT(*) FROM funcionario WHERE id_corretora = $id_corretora) as total_funcionarios,
        (SELECT COUNT(DISTINCT ag.id_cliente) FROM agendamento ag 
         JOIN agenda ad ON ag.id_agenda = ad.id_agenda 
         JOIN funcionario f ON ad.id_funcionario = f.id_funcionario 
         WHERE f.id_corretora = $id_corretora) as total_clientes,
        (SELECT COUNT(*) FROM servico WHERE id_corretora = $id_corretora) as total_servicos,
        (SELECT COUNT(*) FROM avaliacao av 
         JOIN agendamento ag ON av.id_agendamento = ag.id_agendamento 
         JOIN agenda ad ON ag.id_agenda = ad.id_agenda 
         JOIN funcionario f ON ad.id_funcionario = f.id_funcionario 
         WHERE f.id_corretora = $id_corretora) as total_avaliacoes
";

$result_stats = mysqli_query($id, $sql_stats);
$stats = mysqli_fetch_assoc($result_stats);

// Buscar todos os clientes que já fizeram agendamentos com a corretora
$sql_clientes = "
    SELECT 
        c.*,
        COUNT(ag.id_agendamento) as total_agendamentos,
        MAX(ad.data_ag) as ultimo_agendamento,
        f.nome as ultimo_funcionario
    FROM cliente c
    JOIN agendamento ag ON c.id_cliente = ag.id_cliente
    JOIN agenda ad ON ag.id_agenda = ad.id_agenda
    JOIN funcionario f ON ad.id_funcionario = f.id_funcionario
    WHERE f.id_corretora = $id_corretora
    GROUP BY c.id_cliente
    ORDER BY ultimo_agendamento DESC
";

$result_clientes = mysqli_query($id, $sql_clientes);
$clientes = $result_clientes ? mysqli_fetch_all($result_clientes, MYSQLI_ASSOC) : [];

// Buscar clientes mais ativos (com mais agendamentos)
$sql_clientes_ativos = "
    SELECT 
        c.*,
        COUNT(ag.id_agendamento) as total_agendamentos
    FROM cliente c
    JOIN agendamento ag ON c.id_cliente = ag.id_cliente
    JOIN agenda ad ON ag.id_agenda = ad.id_agenda
    JOIN funcionario f ON ad.id_funcionario = f.id_funcionario
    WHERE f.id_corretora = $id_corretora
    GROUP BY c.id_cliente
    ORDER BY total_agendamentos DESC
    LIMIT 5
";

$result_clientes_ativos = mysqli_query($id, $sql_clientes_ativos);
$clientes_ativos = $result_clientes_ativos ? mysqli_fetch_all($result_clientes_ativos, MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Clientes - ADR Seguros</title>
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

        .btn-sair {
            background: #ef4444;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: background 0.3s ease;
        }

        .btn-sair:hover {
            background: #dc2626;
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

        /* SEARCH AND FILTERS */
        .search-section {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
        }

        .search-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1.5rem;
            gap: 1rem;
        }

        .search-box {
            flex: 1;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: border-color 0.3s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: #3b82f6;
        }

        .search-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6b7280;
        }

        .filtros {
            display: flex;
            gap: 0.75rem;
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

        /* CLIENTES TABLE */
        .clientes-section {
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

        .clientes-table {
            width: 100%;
            border-collapse: collapse;
        }

        .clientes-table th {
            background: #f8fafc;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #374151;
            border-bottom: 2px solid #e5e7eb;
        }

        .clientes-table td {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: middle;
        }

        .clientes-table tr:hover {
            background: #f8fafc;
        }

        .cliente-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .cliente-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .cliente-details h4 {
            font-weight: 600;
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .cliente-details p {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .stats-badge {
            background: #f3f4f6;
            color: #374151;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .action-btn {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 500;
            transition: background 0.3s ease;
        }

        .action-btn:hover {
            background: #2563eb;
        }

        /* CLIENTES ATIVOS */
        .clientes-ativos {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e5e7eb;
            margin-bottom: 2rem;
        }

        .ativos-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .ativo-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .ativo-rank {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .ativo-content {
            flex: 1;
        }

        .ativo-title {
            font-weight: 600;
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .ativo-stats {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .ativo-badge {
            background: #10b981;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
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

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #6b7280;
            background: #f8fafc;
            border-radius: 12px;
            border: 2px dashed #e5e7eb;
        }

        .empty-state h3 {
            margin-bottom: 0.5rem;
            color: #374151;
            font-size: 1.25rem;
        }

        .empty-state p {
            font-size: 0.9rem;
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
            
            .search-header {
                flex-direction: column;
            }
            
            .clientes-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR ATUALIZADA -->
    <div class="sidebar">
        <div class="logo-container">
            <div class="logo">
                <img src="../img/logomenor.png" alt="Logo ADR">
                <label class="text-logo">ADR</label>
            </div>
        </div>
        <nav class="nav">
            <a href="tela_corretora.php" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </div>
            </a>
            <a href="clientes_admin.php" class="nav-item active">
                <div class="nav-item-content">
                    <i class="fas fa-user-friends"></i>
                    <span>Clientes</span>
                </div>
                <span class="badge"><?php echo $stats['total_clientes'] ?? 0; ?></span>
            </a>
            <a href="tela_avaliacoes.php" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-star"></i>
                    <span>Avaliações</span>
                </div>
                <span class="badge"><?php echo $stats['total_avaliacoes'] ?? 0; ?></span>
            </a>
            <a href="meufuncionario.php" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-users"></i>
                    <span>Funcionários</span>
                </div>
                <span class="badge"><?php echo $stats['total_funcionarios'] ?? 0; ?></span>
            </a>
            <a href="tela_servicos.php?action=add" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-clipboard-list"></i>
                    <span>Serviços</span>
                </div>
                <span class="badge"><?php echo $stats['total_servicos'] ?? 0; ?></span>
            </a>
        </nav>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <header class="header">
            <h1>Gerenciar Clientes</h1>
            <div class="user-menu">
                <div class="user-info">
                    <div class="user-name"><?php echo $corretora['nome']; ?></div>
                    <div class="user-role">Administrador</div>
                </div>
                <div class="avatar"><?php echo strtoupper(substr($corretora['nome'], 0, 1)); ?></div>
                <form action="../php/logout.php" method="POST">
                    <button type="submit" class="btn-sair">Sair</button>
                </form>
            </div>
        </header>

        <!-- STATS GRID -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">TOTAL CLIENTES</div>
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['total_clientes'] ?? 0; ?></div>
                <div class="stat-change">Ativos</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">AGENDAMENTOS</div>
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['total_agendamentos'] ?? 0; ?></div>
                <div class="stat-change">Realizados</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">MÉDIA POR CLIENTE</div>
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <div class="stat-value">
                    <?php 
                        $total_clientes = $stats['total_clientes'] ?? 1;
                        $total_agendamentos = $stats['total_agendamentos'] ?? 0;
                        echo $total_clientes > 0 ? number_format($total_agendamentos / $total_clientes, 1) : '0';
                    ?>
                </div>
                <div class="stat-change">Agendamentos</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">CLIENTES NOVOS</div>
                    <div class="stat-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                </div>
                <div class="stat-value">
                    <?php 
                        $clientes_30_dias = 0;
                        foreach($clientes as $cliente) {
                            if (strtotime($cliente['ultimo_agendamento']) >= strtotime('-30 days')) {
                                $clientes_30_dias++;
                            }
                        }
                        echo $clientes_30_dias;
                    ?>
                </div>
                <div class="stat-change">Últimos 30 dias</div>
            </div>
        </div>


        <!-- CLIENTES ATIVOS -->
        <div class="clientes-ativos">
            <h2 class="section-title">Top 5 Clientes Mais Ativos</h2>
            <div class="ativos-list">
                <?php if(count($clientes_ativos) > 0): ?>
                    <?php foreach($clientes_ativos as $index => $cliente): ?>
                    <div class="ativo-item">
                        <div class="ativo-rank"><?php echo $index + 1; ?></div>
                        <div class="ativo-content">
                            <div class="ativo-title"><?php echo $cliente['nome']; ?></div>
                            <div class="ativo-stats"><?php echo $cliente['email']; ?></div>
                        </div>
                        <div class="ativo-badge"><?php echo $cliente['total_agendamentos']; ?> agendamentos</div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>Nenhum cliente ativo</h3>
                        <p>Ainda não há clientes com agendamentos</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- LISTA DE CLIENTES -->
        <div class="clientes-section">
            <h2 class="section-title">Todos os Clientes</h2>
            
            <?php if(count($clientes) > 0): ?>
            <div class="table-container">
                <table class="clientes-table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Contato</th>
                            <th>Total Agendamentos</th>
                            <th>Último Agendamento</th>
                            <th>Último Atendido por</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($clientes as $cliente): ?>
                        <tr>
                            <td>
                                <div class="cliente-info">
                                    <div class="cliente-avatar">
                                        <?php echo strtoupper(substr($cliente['nome'], 0, 1)); ?>
                                    </div>
                                    <div class="cliente-details">
                                        <h4><?php echo $cliente['nome']; ?></h4>
                                        <p>CPF: <?php echo $cliente['cpf']; ?></p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="cliente-details">
                                    <p><?php echo $cliente['email']; ?></p>
                                    <p><?php echo $cliente['telefone']; ?></p>
                                </div>
                            </td>
                            <td>
                                <span class="stats-badge"><?php echo $cliente['total_agendamentos']; ?> agendamentos</span>
                            </td>
                            <td>
                                <?php echo $cliente['ultimo_agendamento'] ? date('d/m/Y', strtotime($cliente['ultimo_agendamento'])) : 'Nunca'; ?>
                            </td>
                            <td>
                                <?php echo $cliente['ultimo_funcionario'] ?? 'N/A'; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <h3>Nenhum cliente encontrado</h3>
                <p>Ainda não há clientes cadastrados na sua corretora</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="footer">
        <p class="copyright">
            Copyright © Todos os direitos estão reservados - João Nilo Rosa & Vinicius Souza
        </p>
    </footer>

    <script>
        // Filtros de clientes
        document.addEventListener('DOMContentLoaded', function() {
            const filtroBtns = document.querySelectorAll('.filtro-btn');
            const searchInput = document.querySelector('.search-input');
            const clientesRows = document.querySelectorAll('.clientes-table tbody tr');

            // Filtro por botões
            filtroBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    filtroBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    filtrarClientes();
                });
            });

            // Filtro por busca
            searchInput.addEventListener('input', filtrarClientes);

            function filtrarClientes() {
                const filtroAtivo = document.querySelector('.filtro-btn.active').dataset.filtro;
                const termoBusca = searchInput.value.toLowerCase();

                clientesRows.forEach(row => {
                    const nome = row.querySelector('h4').textContent.toLowerCase();
                    const email = row.querySelector('.cliente-details p').textContent.toLowerCase();
                    const telefone = row.querySelectorAll('.cliente-details p')[1]?.textContent.toLowerCase() || '';
                    const totalAgendamentos = parseInt(row.querySelector('.stats-badge').textContent);
                    const ultimoAgendamento = row.querySelectorAll('td')[3]?.textContent;

                    const correspondeBusca = nome.includes(termoBusca) || 
                                           email.includes(termoBusca) || 
                                           telefone.includes(termoBusca);

                    let correspondeFiltro = true;
                    
                    if (filtroAtivo === 'ativos') {
                        correspondeFiltro = totalAgendamentos >= 3;
                    } else if (filtroAtivo === 'recentes') {
                        const dataAgendamento = ultimoAgendamento;
                        // Considera recente se foi nos últimos 7 dias
                        correspondeFiltro = dataAgendamento !== 'Nunca';
                    }

                    if (correspondeBusca && correspondeFiltro) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            }

            // Função para ver detalhes do cliente
            window.verDetalhesCliente = function(idCliente) {
                alert('Detalhes do cliente ID: ' + idCliente + '\n\nEsta funcionalidade pode ser expandida para mostrar:\n- Histórico completo de agendamentos\n- Avaliações feitas\n- Informações detalhadas\n- Estatísticas específicas');
                // Aqui você pode implementar um modal ou redirecionar para uma página de detalhes
            };
        });
    </script>
</body>
</html>