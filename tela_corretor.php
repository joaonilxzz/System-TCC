<?php
session_start();
include("../php/conexao.php");

// Verificar se usuário está logado e é funcionário
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'funcionario') {
    header('Location: ../index.php');
    exit();
}

$id_funcionario = $_SESSION['id_funcionario'];

// Buscar dados do funcionário
$sql_funcionario = "
    SELECT 
        f.nome,
        f.email,
        (SELECT COUNT(*) FROM agendamento ag 
         JOIN agenda a ON ag.id_agenda = a.id_agenda 
         WHERE DATE(a.data_ag) = CURDATE() 
         AND a.id_funcionario = $id_funcionario) as agendamentos_hoje,
        (SELECT COUNT(DISTINCT ag.id_cliente) FROM agendamento ag 
         JOIN agenda a ON ag.id_agenda = a.id_agenda 
         WHERE a.id_funcionario = $id_funcionario 
         AND MONTH(a.data_ag) = MONTH(CURDATE())) as clientes_mes
    FROM funcionario f 
    WHERE f.id_funcionario = $id_funcionario
";

$result_funcionario = mysqli_query($id, $sql_funcionario);
$funcionario = mysqli_fetch_assoc($result_funcionario);

// Buscar próximos agendamentos de hoje
$sql_agendamentos = "
    SELECT 
        ag.id_agendamento,
        c.nome as cliente_nome,
        s.nome as servico_nome,
        a.horario,
        ag.assunto,
        ag.tipo_agendamento
    FROM agendamento ag
    JOIN agenda a ON ag.id_agenda = a.id_agenda
    JOIN cliente c ON ag.id_cliente = c.id_cliente
    JOIN servico s ON ag.id_servico = s.id_servico
    WHERE a.id_funcionario = $id_funcionario
    AND DATE(a.data_ag) = CURDATE()
    AND a.horario >= CURTIME()
    ORDER BY a.horario ASC
    LIMIT 5
";

$result_agendamentos = mysqli_query($id, $sql_agendamentos);
$proximos_agendamentos = mysqli_fetch_all($result_agendamentos, MYSQLI_ASSOC);

// Buscar as avaliações
$sqlAval = "
    SELECT 
        avaliacao.nota,
        avaliacao.feedback,
        avaliacao.melhorias,
        agendamento.assunto,
        cliente.nome AS nome_cliente,
        agenda.data_ag,
        agenda.horario
    FROM avaliacao
    INNER JOIN agendamento ON avaliacao.id_agendamento = agendamento.id_agendamento
    INNER JOIN agenda ON agendamento.id_agenda = agenda.id_agenda
    INNER JOIN cliente ON agendamento.id_cliente = cliente.id_cliente
    WHERE agenda.id_funcionario = '$id_funcionario'
    ORDER BY agenda.data_ag DESC, agenda.horario DESC
";

$resultAval = mysqli_query($id, $sqlAval);

// Buscar todos os agendamentos do funcionário
$sqlTodosAgendamentos = "
    SELECT 
        ag.id_agendamento,
        c.nome as cliente_nome,
        c.telefone as cliente_telefone,
        s.nome as servico_nome,
        a.data_ag,
        a.horario,
        ag.assunto,
        ag.tipo_agendamento,
        ag.status
    FROM agendamento ag
    JOIN agenda a ON ag.id_agenda = a.id_agenda
    JOIN cliente c ON ag.id_cliente = c.id_cliente
    JOIN servico s ON ag.id_servico = s.id_servico
    WHERE a.id_funcionario = $id_funcionario
    ORDER BY a.data_ag DESC, a.horario DESC
";

$resultTodosAgendamentos = mysqli_query($id, $sqlTodosAgendamentos);
$todos_agendamentos = mysqli_fetch_all($resultTodosAgendamentos, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Painel - ADR Seguros</title>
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
            text-align: center;
        }

        .logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.5rem;
        }

        .logo img {
            max-width: 120px;
            height: auto;
        }

        .text-logo {
            font-size: 35px;     
            font-weight: bold;    
            font-family: Georgia, serif; 
            color: #000000;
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

        /* APPOINTMENTS */
        .next-appointments {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
        }

        .appointment-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .appointment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .appointment-time {
            font-weight: 600;
            color: #000000;
            min-width: 80px;
        }

        .appointment-info {
            flex: 1;
            margin: 0 1rem;
        }

        .appointment-client {
            font-weight: 600;
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .appointment-service {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .appointment-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-small {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
        }

        .btn-outline {
            background: transparent;
            border: 1px solid #d1d5db;
            color: #374151;
        }

        .btn-outline:hover {
            background: #f9fafb;
        }

        /* AVALIAÇÕES E AGENDAMENTOS */
        .avaliacoes-container,
        .agendamentos-container {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
        }

        .avaliacoes-table,
        .agendamentos-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        .avaliacoes-table th,
        .avaliacoes-table td,
        .agendamentos-table th,
        .agendamentos-table td {
            padding: 0.75rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .avaliacoes-table th,
        .agendamentos-table th {
            background: #f8fafc;
            font-weight: 600;
            color: #374151;
        }

        .avaliacoes-table tr:hover,
        .agendamentos-table tr:hover {
            background: #f9fafb;
        }

        .nota-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.875rem;
        }

        .nota-alta {
            background: #d1fae5;
            color: #065f46;
        }

        .nota-media {
            background: #fef3c7;
            color: #92400e;
        }

        .nota-baixa {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            text-transform: uppercase;
        }

        .status-pendente {
            background: #fef3c7;
            color: #92400e;
        }

        .status-concluido {
            background: #d1fae5;
            color: #065f46;
        }

        .tipo-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.75rem;
            background: #e0e7ff;
            color: #3730a3;
        }

        /* FOOTER */
        .footer {
            background: #ffffff;
            border-top: 1px solid #e5e7eb;
            padding: 1.5rem 2rem;
            margin-left: 280px;
            text-align: left;
        }

        .copyright {
            color: #6b7280;
            font-size: 0.875rem;
        }

        /* TABS */
        .tabs {
            display: flex;
            border-bottom: 1px solid #e5e7eb;
            margin-bottom: 2rem;
        }

        .tab {
            padding: 1rem 1.5rem;
            cursor: pointer;
            font-weight: 500;
            border-bottom: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .tab.active {
            color: #3b82f6;
            border-bottom-color: #3b82f6;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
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
            
            .tabs {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR FUNCIONÁRIO -->
    <div class="sidebar">
        <div class="logo-container">
            <div class="logo">
                <label class="text-logo">ADR</label>
                <img src="../img/logomenor.png" alt="Logo ADR">
            </div>
        </div>

        <nav class="nav">
            <a href="tela_corretor.php" class="nav-item active">
                <div class="nav-item-content">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </div>
            </a>
            <a href="../agenda/minha_agenda.php" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Minha Agenda</span>
                </div>
            </a>
        
           
        </nav>
    </div>

    <!-- MAIN CONTENT FUNCIONÁRIO -->
    <div class="main-content">
        <header class="header">
            <h1>Meu Painel</h1>
            <div class="user-menu">
                <div class="user-info">
                    <div class="user-name"><?php echo $funcionario['nome'] ?? 'Funcionário'; ?></div>
                    <div class="user-role">Corretor</div>
                </div>
                <div class="avatar"><?php echo strtoupper(substr($funcionario['nome'] ?? 'F', 0, 1)); ?></div>
                <form action="../php/logout.php" method="POST">
                    <button type="submit" class="btn-sair">Sair</button>
                </form>
            </div>
        </header>

        <!-- TABS -->
        <div class="tabs">
            <div class="tab active" data-tab="dashboard">Dashboard</div>
            <div class="tab" data-tab="agendamentos">Meus Agendamentos</div>
            <div class="tab" data-tab="avaliacoes">Minhas Avaliações</div>
        </div>

        <!-- DASHBOARD TAB -->
        <div class="tab-content active" id="dashboard-tab">
            <!-- STATS GRID FUNCIONÁRIO -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">MEUS AGENDAMENTOS HOJE</div>
                        <div class="stat-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $funcionario['agendamentos_hoje'] ?? '0'; ?></div>
                    <div class="stat-change">
                        <?php 
                        $proximo = $proximos_agendamentos[0]['horario'] ?? null;
                        echo $proximo ? 'Próximo: ' . substr($proximo, 0, 5) : 'Nenhum agendamento';
                        ?>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">CLIENTES ESTE MÊS</div>
                        <div class="stat-icon">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $funcionario['clientes_mes'] ?? '0'; ?></div>
                    <div class="stat-change">Atendidos</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">TAXA DE CONVERSÃO</div>
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                    <div class="stat-value">65%</div>
                    <div class="stat-change">+5% esta semana</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">META MENSAL</div>
                        <div class="stat-icon">
                            <i class="fas fa-bullseye"></i>
                        </div>
                    </div>
                    <div class="stat-value">78%</div>
                    <div class="stat-change">+12% este mês</div>
                </div>
            </div>

            <!-- PRÓXIMOS AGENDAMENTOS -->
            <div class="next-appointments">
                <h2 class="section-title">Próximos Agendamentos de Hoje</h2>
                <div class="appointment-list">
                    <?php if(empty($proximos_agendamentos)): ?>
                        <div class="appointment-item">
                            <div class="appointment-info">
                                <div class="appointment-client">Nenhum agendamento para hoje</div>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php foreach($proximos_agendamentos as $agendamento): ?>
                        <div class="appointment-item">
                            <div class="appointment-time"><?php echo substr($agendamento['horario'], 0, 5); ?></div>
                            <div class="appointment-info">
                                <div class="appointment-client"><?php echo $agendamento['cliente_nome']; ?></div>
                                <div class="appointment-service"><?php echo $agendamento['servico_nome']; ?></div>
                            </div>
                            <div class="appointment-actions">
                                <button class="btn-small btn-primary">
                                    <i class="fas fa-phone"></i> Ligar
                                </button>
                                <button class="btn-small btn-outline">Detalhes</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- AGENDAMENTOS TAB -->
        <div class="tab-content" id="agendamentos-tab">
            <div class="agendamentos-container">
                <h2 class="section-title">Todos os Meus Agendamentos</h2>
                
                <table class="agendamentos-table">
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Horário</th>
                            <th>Cliente</th>
                            <th>Telefone</th>
                            <th>Serviço</th>
                            <th>Assunto</th>
                            <th>Tipo</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (!empty($todos_agendamentos)) {
                            foreach($todos_agendamentos as $agendamento): 
                                // Formatar data
                                $data_formatada = date("d/m/Y", strtotime($agendamento['data_ag']));
                                // Formatar horário
                                $horario_formatado = substr($agendamento['horario'], 0, 5);
                        ?>
                        <tr>
                            <td><?php echo $data_formatada; ?></td>
                            <td><?php echo $horario_formatado; ?></td>
                            <td><?php echo $agendamento['cliente_nome']; ?></td>
                            <td><?php echo $agendamento['cliente_telefone']; ?></td>
                            <td><?php echo $agendamento['servico_nome']; ?></td>
                            <td><?php echo $agendamento['assunto']; ?></td>
                            <td>
                                <span class="tipo-badge">
                                    <?php echo $agendamento['tipo_agendamento'] == 'online' ? 'Online' : 'Presencial'; ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $agendamento['status'] == 'concluido' ? 'status-concluido' : 'status-pendente'; ?>">
                                    <?php echo $agendamento['status'] == 'concluido' ? 'Concluído' : 'Pendente'; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; 
                        } else {
                            echo "<tr><td colspan='8' align='center'>Nenhum agendamento encontrado.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- AVALIAÇÕES TAB -->
        <div class="tab-content" id="avaliacoes-tab">
            <div class="avaliacoes-container">
                <h2 class="section-title">Avaliações Recebidas</h2>
                
                <table class="avaliacoes-table">
                    <thead>
                        <tr>
                            <th>Nota</th>
                            <th>Feedback</th>
                            <th>Melhorias</th>
                            <th>Assunto</th>
                            <th>Cliente</th>
                            <th>Data</th>
                            <th>Horário</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (mysqli_num_rows($resultAval) > 0) {
                            while ($row = mysqli_fetch_assoc($resultAval)) {
                                // Determinar a classe CSS baseada na nota
                                $notaClass = '';
                                if ($row['nota'] >= 8) {
                                    $notaClass = 'nota-alta';
                                } elseif ($row['nota'] >= 5) {
                                    $notaClass = 'nota-media';
                                } else {
                                    $notaClass = 'nota-baixa';
                                }
                                
                                echo "<tr>";
                                echo "<td><span class='nota-badge $notaClass'>".$row['nota']."</span></td>";
                                echo "<td>".$row['feedback']."</td>";
                                echo "<td>".$row['melhorias']."</td>";
                                echo "<td>".$row['assunto']."</td>";
                                echo "<td>".$row['nome_cliente']."</td>";
                                echo "<td>".date("d/m/Y", strtotime($row['data_ag']))."</td>";
                                echo "<td>".substr($row['horario'], 0, 5)."</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='7' align='center'>Nenhuma avaliação recebida.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="footer">
        <p class="copyright">
            Copyright © Todos os direitos estão reservados - João Nilo Rosa & Vinicius Souza
        </p>
    </footer>

    <script>
        // Sistema de tabs
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('.tab');
            
            tabs.forEach(tab => {
                tab.addEventListener('click', function() {
                    // Remover classe ativa de todas as tabs
                    tabs.forEach(t => t.classList.remove('active'));
                    
                    // Adicionar classe ativa à tab clicada
                    this.classList.add('active');
                    
                    // Esconder todos os conteúdos
                    document.querySelectorAll('.tab-content').forEach(content => {
                        content.classList.remove('active');
                    });
                    
                    // Mostrar o conteúdo correspondente
                    const tabId = this.getAttribute('data-tab');
                    document.getElementById(`${tabId}-tab`).classList.add('active');
                });
            });
        });
    </script>
</body>
</html>