<?php
session_start();
include('../php/conexao.php');

// Verificar se é funcionário
if (!isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] != 'funcionario') {
    header('Location: login.php');
    exit();
}

$id_funcionario = $_SESSION['id_funcionario'] ?? null;
$nome_funcionario = $_SESSION['nome_funcionario'] ?? 'Funcionário';

if (!$id_funcionario) {
    header('Location: login.php');
    exit();
}

// Buscar dados do funcionário
$sql_funcionario = "SELECT id_funcionario, nome, email, id_corretora FROM funcionario WHERE id_funcionario = $id_funcionario";
$result_funcionario = mysqli_query($id, $sql_funcionario);
$funcionario = mysqli_fetch_assoc($result_funcionario);

// Buscar agendamentos do funcionário - APENAS CAMPOS QUE EXISTEM
$sql_agendamentos = "
    SELECT 
        ag.id_agendamento,
        ag.id_agenda, 
        ag.id_cliente,
        ag.id_servico,
        ag.tipo_agendamento,
        ag.assunto,
        ag.status,
        ad.data_ag,
        ad.horario,
        u.email as cliente_email
    FROM agendamento ag
    JOIN agenda ad ON ag.id_agenda = ad.id_agenda
    JOIN usuario u ON ag.id_cliente = u.id_usuario
    WHERE ad.id_funcionario = $id_funcionario
    ORDER BY ad.data_ag DESC, ad.horario DESC
";

$result_agendamentos = mysqli_query($id, $sql_agendamentos);
$agendamentos = [];

if ($result_agendamentos) {
    $agendamentos = mysqli_fetch_all($result_agendamentos, MYSQLI_ASSOC);
}

// Buscar estatísticas
$sql_stats = "
    SELECT 
        COUNT(*) as total_agendamentos,
        SUM(CASE WHEN ag.status = 'pendente' THEN 1 ELSE 0 END) as agendamentos_pendentes,
        SUM(CASE WHEN ag.status = 'concluido' THEN 1 ELSE 0 END) as agendamentos_concluidos
    FROM agendamento ag
    JOIN agenda ad ON ag.id_agenda = ad.id_agenda
    WHERE ad.id_funcionario = $id_funcionario
";

$result_stats = mysqli_query($id, $sql_stats);
$stats = $result_stats ? mysqli_fetch_assoc($result_stats) : [
    'total_agendamentos' => 0,
    'agendamentos_pendentes' => 0,
    'agendamentos_concluidos' => 0
];

// Atualizar status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['atualizar_status'])) {
    $id_agendamento = intval($_POST['id_agendamento']);
    $novo_status = trim($_POST['status']);
    
    $sql_update = "UPDATE agendamento SET status = ? WHERE id_agendamento = ?";
    $stmt = mysqli_prepare($id, $sql_update);
    mysqli_stmt_bind_param($stmt, "si", $novo_status, $id_agendamento);
    
    if (mysqli_stmt_execute($stmt)) {
        $success = "Status atualizado com sucesso!";
        header("Location: meus_agendamentos.php?success=" . urlencode($success));
        exit();
    } else {
        $error = "Erro ao atualizar status!";
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Meus Agendamentos - ADR Seguros</title>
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

        /* SIDEBAR IGUAL DO TELA_CORRETOR */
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

        .nav-item.active .badge {
            background: #3b82f6;
            color: white;
        }

        /* MAIN CONTENT */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            background: #ffffff;
        }

        /* HEADER IGUAL DO TELA_CORRETOR */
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

        /* Stats */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            border-left: 4px solid #3b82f6;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #1e293b;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
        }

        /* Agendamentos */
        .agendamentos-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .agendamentos-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .agendamentos-header h2 {
            color: #1e293b;
            font-size: 1.4rem;
        }

        .agendamentos-grid {
            padding: 2rem;
            display: grid;
            gap: 1.5rem;
        }

        .agendamento-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s;
            background: #f8fafc;
        }

        .agendamento-card:hover {
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .agendamento-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }

        .agendamento-info h3 {
            color: #1e293b;
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
        }

        .agendamento-cliente {
            color: #64748b;
            font-size: 0.9rem;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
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

        .agendamento-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: white;
            border-radius: 8px;
        }

        .detail-item {
            display: flex;
            flex-direction: column;
        }

        .detail-label {
            font-size: 0.8rem;
            color: #64748b;
            margin-bottom: 0.25rem;
        }

        .detail-value {
            font-weight: 600;
            color: #1e293b;
        }

        .agendamento-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #64748b;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #cbd5e1;
        }

        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-weight: 500;
        }

        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .form-select {
            padding: 0.5rem;
            border: 2px solid #d1d5db;
            border-radius: 6px;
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
            
            .agendamento-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .agendamento-actions {
                justify-content: stretch;
            }
            
            .btn {
                flex: 1;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <h1>ADR</h1>
            </div>
            <nav class="nav">
                <a href="tela_corretor.php" class="nav-item">
                    <i class="fas fa-chart-pie"></i>
                    <span>Dashboard</span>
                </a>
                <a href="meus_agendamentos.php" class="nav-item active">
                    <i class="fas fa-calendar-alt"></i>
                    <span>Meus Agendamentos</span>
                </a>
                <a href="../php/logout.php" class="nav-item">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Sair</span>
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Meus Agendamentos</h1>
                <div class="user-info">
                    <div class="user-details">
                        <div class="user-name"><?php echo htmlspecialchars($funcionario['nome']); ?></div>
                        <div class="user-role">Funcionário</div>
                    </div>
                    <div class="avatar">
                        <?php echo strtoupper(substr($funcionario['nome'], 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Alertas -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($_GET['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Estatísticas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_agendamentos']; ?></div>
                    <div class="stat-label">Total de Agendamentos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['agendamentos_pendentes']; ?></div>
                    <div class="stat-label">Pendentes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['agendamentos_concluidos']; ?></div>
                    <div class="stat-label">Concluídos</div>
                </div>
            </div>

            <!-- Lista de Agendamentos -->
            <div class="agendamentos-container">
                <div class="agendamentos-header">
                    <h2>Meus Agendamentos (<?php echo count($agendamentos); ?>)</h2>
                </div>

                <div class="agendamentos-grid">
                    <?php if (empty($agendamentos)): ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <h3>Nenhum agendamento encontrado</h3>
                            <p>Você ainda não possui agendamentos marcados.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($agendamentos as $agendamento): ?>
                        <div class="agendamento-card">
                            <div class="agendamento-header">
                                <div class="agendamento-info">
                                    <h3>Agendamento #<?php echo $agendamento['id_agendamento']; ?></h3>
                                    <div class="agendamento-cliente">
                                        Cliente: <?php echo htmlspecialchars($agendamento['cliente_email']); ?>
                                    </div>
                                </div>
                                <div class="status-badge status-<?php echo $agendamento['status']; ?>">
                                    <?php echo ucfirst($agendamento['status']); ?>
                                </div>
                            </div>

                            <div class="agendamento-details">
                                <div class="detail-item">
                                    <span class="detail-label">Data</span>
                                    <span class="detail-value"><?php echo date('d/m/Y', strtotime($agendamento['data_ag'])); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Horário</span>
                                    <span class="detail-value"><?php echo date('H:i', strtotime($agendamento['horario'])); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Tipo</span>
                                    <span class="detail-value"><?php echo ucfirst($agendamento['tipo_agendamento']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">ID Serviço</span>
                                    <span class="detail-value">#<?php echo $agendamento['id_service']; ?></span>
                                </div>
                                <?php if (!empty($agendamento['assunto'])): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Assunto</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($agendamento['assunto']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="agendamento-actions">
                                <form method="POST" action="meus_agendamentos.php" style="display: flex; gap: 1rem; align-items: center;">
                                    <input type="hidden" name="id_agendamento" value="<?php echo $agendamento['id_agendamento']; ?>">
                                    <select name="status" class="form-select">
                                        <option value="pendente" <?php echo $agendamento['status'] == 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                                        <option value="concluido" <?php echo $agendamento['status'] == 'concluido' ? 'selected' : ''; ?>>Concluído</option>
                                    </select>
                                    <button type="submit" name="atualizar_status" class="btn btn-primary">
                                        <i class="fas fa-sync-alt"></i> Atualizar
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-remove alerts
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>