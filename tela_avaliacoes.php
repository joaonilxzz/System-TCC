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

// Buscar estatísticas de avaliações
$sql_stats = "
    SELECT 
        (SELECT COUNT(*) FROM avaliacao av 
         JOIN agendamento ag ON av.id_agendamento = ag.id_agendamento 
         JOIN agenda ad ON ag.id_agenda = ad.id_agenda 
         JOIN funcionario f ON ad.id_funcionario = f.id_funcionario 
         WHERE f.id_corretora = $id_corretora) as total_avaliacoes,
        
        (SELECT COUNT(*) FROM funcionario WHERE id_corretora = $id_corretora) as total_funcionarios,
        
        (SELECT AVG(av.nota) FROM avaliacao av 
         JOIN agendamento ag ON av.id_agendamento = ag.id_agendamento 
         JOIN agenda ad ON ag.id_agenda = ad.id_agenda 
         JOIN funcionario f ON ad.id_funcionario = f.id_funcionario 
         WHERE f.id_corretora = $id_corretora) as media_geral,
        
        (SELECT COUNT(*) FROM servico WHERE id_corretora = $id_corretora) as total_servicos
";

$result_stats = mysqli_query($id, $sql_stats);
$stats = mysqli_fetch_assoc($result_stats);

// Buscar todas as avaliações da corretora
$sql_avaliacoes = "
    SELECT 
        av.*,
        ag.id_agendamento,
        ag.assunto,
        ag.tipo_agendamento,
        c.nome as nome_cliente,
        c.email as email_cliente,
        f.nome as nome_funcionario,
        s.nome as nome_servico,
        ad.data_ag,
        ad.horario
    FROM avaliacao av
    JOIN agendamento ag ON av.id_agendamento = ag.id_agendamento
    JOIN cliente c ON ag.id_cliente = c.id_cliente
    JOIN agenda ad ON ag.id_agenda = ad.id_agenda
    JOIN funcionario f ON ad.id_funcionario = f.id_funcionario
    JOIN servico s ON ag.id_servico = s.id_servico
    WHERE f.id_corretora = $id_corretora
    ORDER BY av.id_avaliacao DESC
";

$result_avaliacoes = mysqli_query($id, $sql_avaliacoes);
$avaliacoes = $result_avaliacoes ? mysqli_fetch_all($result_avaliacoes, MYSQLI_ASSOC) : [];

// Buscar avaliações por funcionário (para o ranking)
$sql_avaliacoes_funcionarios = "
    SELECT 
        f.id_funcionario,
        f.nome as nome_funcionario,
        COUNT(av.id_avaliacao) as total_avaliacoes,
        AVG(av.nota) as media_nota
    FROM funcionario f
    LEFT JOIN agenda ad ON f.id_funcionario = ad.id_funcionario
    LEFT JOIN agendamento ag ON ad.id_agenda = ag.id_agenda
    LEFT JOIN avaliacao av ON ag.id_agendamento = av.id_agendamento
    WHERE f.id_corretora = $id_corretora AND av.id_avaliacao IS NOT NULL
    GROUP BY f.id_funcionario
    HAVING total_avaliacoes > 0
    ORDER BY media_nota DESC
    LIMIT 5
";

$result_avaliacoes_funcionarios = mysqli_query($id, $sql_avaliacoes_funcionarios);
$avaliacoes_funcionarios = $result_avaliacoes_funcionarios ? mysqli_fetch_all($result_avaliacoes_funcionarios, MYSQLI_ASSOC) : [];

// Buscar distribuição de notas
$sql_distribuicao_notas = "
    SELECT 
        av.nota,
        COUNT(*) as total
    FROM avaliacao av
    JOIN agendamento ag ON av.id_agendamento = ag.id_agendamento
    JOIN agenda ad ON ag.id_agenda = ad.id_agenda
    JOIN funcionario f ON ad.id_funcionario = f.id_funcionario
    WHERE f.id_corretora = $id_corretora
    GROUP BY av.nota
    ORDER BY av.nota DESC
";

$result_distribuicao = mysqli_query($id, $sql_distribuicao_notas);
$distribuicao_notas = $result_distribuicao ? mysqli_fetch_all($result_distribuicao, MYSQLI_ASSOC) : [];

// Calcular porcentagens para cada nota
$total_avaliacoes = $stats['total_avaliacoes'] ?? 1;
$porcentagens_notas = [];
foreach($distribuicao_notas as $dist) {
    $porcentagens_notas[$dist['nota']] = round(($dist['total'] / $total_avaliacoes) * 100, 1);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Avaliações da Corretora - ADR Seguros</title>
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
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .stat-change {
            font-size: 0.875rem;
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

        /* RANKING FUNCIONÁRIOS */
        .ranking-section {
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

        .ranking-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .ranking-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .ranking-position {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 0.8rem;
        }

        .position-1 { background: #f59e0b; }
        .position-2 { background: #6b7280; }
        .position-3 { background: #92400e; }
        .position-4 { background: #374151; }
        .position-5 { background: #4b5563; }

        .ranking-content {
            flex: 1;
        }

        .ranking-title {
            font-weight: 600;
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .ranking-stats {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .ranking-rating {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .rating-stars {
            display: flex;
            gap: 0.1rem;
        }

        .star {
            color: #f59e0b;
            font-size: 1rem;
        }

        .rating-value {
            font-weight: 600;
            color: #000000;
            font-size: 1.1rem;
        }

        /* DISTRIBUIÇÃO DE NOTAS */
        .distribuicao-section {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
        }

        .distribuicao-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }

        .nota-item {
            text-align: center;
            padding: 1rem;
            background: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
        }

        .nota-estrelas {
            font-size: 1.5rem;
            color: #f59e0b;
            margin-bottom: 0.5rem;
        }

        .nota-valor {
            font-size: 2rem;
            font-weight: 700;
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .nota-label {
            font-size: 0.875rem;
            color: #6b7280;
        }

        /* LISTA DE AVALIAÇÕES */
        .avaliacoes-section {
            background: #ffffff;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
        }

        .avaliacoes-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }

        .avaliacao-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s ease;
        }

        .avaliacao-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            border-color: #3b82f6;
        }

        .avaliacao-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .avaliacao-cliente {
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

        .cliente-info h4 {
            font-weight: 600;
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .cliente-info p {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .avaliacao-nota {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nota-badge {
            background: #fffbeb;
            color: #d97706;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
            border: 1px solid #f59e0b;
        }

        .avaliacao-detalhes {
            margin-bottom: 1rem;
        }

        .detalhe-item {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }

        .detalhe-label {
            font-weight: 600;
            color: #374151;
            min-width: 100px;
        }

        .detalhe-value {
            color: #6b7280;
        }

        .avaliacao-feedback {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            border-left: 4px solid #3b82f6;
        }

        .feedback-title {
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
        }

        .feedback-text {
            color: #6b7280;
            line-height: 1.5;
        }

        .avaliacao-melhorias {
            background: #fffbeb;
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid #f59e0b;
        }

        .melhorias-title {
            font-weight: 600;
            color: #92400e;
            margin-bottom: 0.5rem;
        }

        .melhorias-text {
            color: #b45309;
            line-height: 1.5;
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
            
            .avaliacao-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .distribuicao-grid {
                grid-template-columns: repeat(2, 1fr);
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
            <a href="tela_corretora.php" class="nav-item">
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
            </a>
            <a href="avaliacoes_admin.php" class="nav-item active">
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
            <h1>Avaliações da Corretora</h1>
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
                    <div class="stat-title">TOTAL AVALIAÇÕES</div>
                    <div class="stat-icon" style="background: #3b82f6;">
                        <i class="fas fa-star"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['total_avaliacoes'] ?? 0; ?></div>
                <div class="stat-change" style="color: #10b981;">Recebidas</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">NOTA MÉDIA</div>
                    <div class="stat-icon" style="background: #f59e0b;">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo number_format($stats['media_geral'] ?? 0, 1); ?></div>
                <div class="stat-change" style="color: #f59e0b;">/ 5.0</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">FUNCIONÁRIOS</div>
                    <div class="stat-icon" style="background: #10b981;">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-value"><?php echo $stats['total_funcionarios'] ?? 0; ?></div>
                <div class="stat-change" style="color: #10b981;">Avaliados</div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-title">SATISFAÇÃO</div>
                    <div class="stat-icon" style="background: #8b5cf6;">
                        <i class="fas fa-smile"></i>
                    </div>
                </div>
                <div class="stat-value">
                    <?php 
                        $media = $stats['media_geral'] ?? 0;
                        $satisfacao = ($media / 5) * 100;
                        echo number_format($satisfacao, 0) . '%';
                    ?>
                </div>
                <div class="stat-change" style="color: #8b5cf6;">Geral</div>
            </div>
        </div>

        <!-- RANKING FUNCIONÁRIOS -->
        <div class="ranking-section">
            <h2 class="section-title">Top 5 Funcionários Melhor Avaliados</h2>
            <div class="ranking-list">
                <?php if(count($avaliacoes_funcionarios) > 0): ?>
                    <?php foreach($avaliacoes_funcionarios as $index => $func): ?>
                    <div class="ranking-item">
                        <div class="ranking-position position-<?php echo $index + 1; ?>">
                            <?php echo $index + 1; ?>
                        </div>
                        <div class="ranking-content">
                            <div class="ranking-title"><?php echo $func['nome_funcionario']; ?></div>
                            <div class="ranking-stats"><?php echo $func['total_avaliacoes']; ?> avaliações recebidas</div>
                        </div>
                        <div class="ranking-rating">
                            <div class="rating-stars">
                                <?php 
                                $nota = $func['media_nota'];
                                for($i = 1; $i <= 5; $i++): 
                                    $classe = $i <= $nota ? 'fas fa-star' : 'far fa-star';
                                ?>
                                <i class="<?php echo $classe; ?> star"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="rating-value"><?php echo number_format($nota, 1); ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <h3>Nenhuma avaliação recebida</h3>
                        <p>Ainda não há avaliações para os funcionários</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- DISTRIBUIÇÃO DE NOTAS -->
        <div class="distribuicao-section">
            <h2 class="section-title">Distribuição das Notas</h2>
            <div class="distribuicao-grid">
                <?php for($nota = 5; $nota >= 1; $nota--): 
                    $porcentagem = $porcentagens_notas[$nota] ?? 0;
                    $total = 0;
                    foreach($distribuicao_notas as $dist) {
                        if($dist['nota'] == $nota) {
                            $total = $dist['total'];
                            break;
                        }
                    }
                ?>
                <div class="nota-item">
                    <div class="nota-estrelas">
                        <?php for($i = 1; $i <= $nota; $i++): ?>
                        ⭐
                        <?php endfor; ?>
                    </div>
                    <div class="nota-valor"><?php echo $total; ?></div>
                    <div class="nota-label"><?php echo $porcentagem; ?>%</div>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- LISTA DE AVALIAÇÕES -->
        <div class="avaliacoes-section">
            <h2 class="section-title">Todas as Avaliações</h2>
            
            <?php if(count($avaliacoes) > 0): ?>
            <div class="avaliacoes-list">
                <?php foreach($avaliacoes as $avaliacao): ?>
                <div class="avaliacao-card" data-nota="<?php echo $avaliacao['nota']; ?>" data-melhorias="<?php echo !empty($avaliacao['melhorias']) ? 'sim' : 'nao'; ?>">
                    <div class="avaliacao-header">
                        <div class="avaliacao-cliente">
                            <div class="cliente-avatar">
                                <?php echo strtoupper(substr($avaliacao['nome_cliente'], 0, 1)); ?>
                            </div>
                            <div class="cliente-info">
                                <h4><?php echo $avaliacao['nome_cliente']; ?></h4>
                                <p><?php echo $avaliacao['email_cliente']; ?></p>
                            </div>
                        </div>
                        <div class="avaliacao-nota">
                            <div class="nota-badge">
                                <?php echo $avaliacao['nota']; ?>/5 ⭐
                            </div>
                        </div>
                    </div>

                    <div class="avaliacao-detalhes">
                        <div class="detalhe-item">
                            <span class="detalhe-label">Funcionário:</span>
                            <span class="detalhe-value"><?php echo $avaliacao['nome_funcionario']; ?></span>
                        </div>
                        <div class="detalhe-item">
                            <span class="detalhe-label">Serviço:</span>
                            <span class="detalhe-value"><?php echo $avaliacao['nome_servico']; ?></span>
                        </div>
                        <div class="detalhe-item">
                            <span class="detalhe-label">Data:</span>
                            <span class="detalhe-value"><?php echo date('d/m/Y', strtotime($avaliacao['data_ag'])); ?> às <?php echo substr($avaliacao['horario'], 0, 5); ?></span>
                        </div>
                        <div class="detalhe-item">
                            <span class="detalhe-label">Tipo:</span>
                            <span class="detalhe-value"><?php echo $avaliacao['tipo_agendamento'] == 'presencial' ? 'Presencial' : 'Online'; ?></span>
                        </div>
                    </div>

                    <?php if(!empty($avaliacao['feedback'])): ?>
                    <div class="avaliacao-feedback">
                        <div class="feedback-title">Feedback do Cliente:</div>
                        <div class="feedback-text"><?php echo nl2br(htmlspecialchars($avaliacao['feedback'])); ?></div>
                    </div>
                    <?php endif; ?>

                    <?php if(!empty($avaliacao['melhorias'])): ?>
                    <div class="avaliacao-melhorias">
                        <div class="melhorias-title">Sugestões de Melhoria:</div>
                        <div class="melhorias-text"><?php echo nl2br(htmlspecialchars($avaliacao['melhorias'])); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <h3>Nenhuma avaliação encontrada</h3>
                <p>Ainda não há avaliações recebidas na sua corretora</p>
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
        // Filtros de avaliações
        document.addEventListener('DOMContentLoaded', function() {
            const filtroBtns = document.querySelectorAll('.filtro-btn');
            const searchInput = document.querySelector('.search-input');
            const avaliacoesCards = document.querySelectorAll('.avaliacao-card');

            // Filtro por botões
            filtroBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    filtroBtns.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    filtrarAvaliacoes();
                });
            });

            // Filtro por busca
            searchInput.addEventListener('input', filtrarAvaliacoes);

            function filtrarAvaliacoes() {
                const filtroAtivo = document.querySelector('.filtro-btn.active').dataset.filtro;
                const termoBusca = searchInput.value.toLowerCase();

                avaliacoesCards.forEach(card => {
                    const cliente = card.querySelector('h4').textContent.toLowerCase();
                    const funcionario = card.querySelector('.detalhe-item:nth-child(1) .detalhe-value').textContent.toLowerCase();
                    const feedback = card.querySelector('.feedback-text')?.textContent.toLowerCase() || '';
                    const nota = parseInt(card.dataset.nota);
                    const temMelhorias = card.dataset.melhorias === 'sim';

                    const correspondeBusca = cliente.includes(termoBusca) || 
                                           funcionario.includes(termoBusca) || 
                                           feedback.includes(termoBusca);

                    let correspondeFiltro = true;
                    
                    if (filtroAtivo === '5estrelas') {
                        correspondeFiltro = nota === 5;
                    } else if (filtroAtivo === '1estrela') {
                        correspondeFiltro = nota === 1;
                    } else if (filtroAtivo === 'com-melhorias') {
                        correspondeFiltro = temMelhorias;
                    }

                    if (correspondeBusca && correspondeFiltro) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            }
        });
    </script>
</body>
</html>