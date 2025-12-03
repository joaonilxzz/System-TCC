    <?php
    session_start();
    include("../php/conexao.php");

    if (!isset($_SESSION['id_funcionario'])) {
        echo "<script>alert('Faça login!'); window.location.href='../telas/telainicial.html';</script>";
        exit;
    }

    $id_funcionario = $_SESSION['id_funcionario'];
    $nome_funcionario = $_SESSION['nome_funcionario'];

    // Buscar horário da corretora
    $sql_corretora = "SELECT c.hora_abre, c.hora_fecha 
                    FROM funcionario f 
                    JOIN corretora c ON f.id_corretora = c.id_corretora 
                    WHERE f.id_funcionario = $id_funcionario";
    $result_corretora = mysqli_query($id, $sql_corretora);
    $corretora = mysqli_fetch_assoc($result_corretora);

    // GERAR HORÁRIOS AUTOMATICAMENTE
    function gerar_horarios_automaticos($id, $id_funcionario, $hora_abre, $hora_fecha) {
        // Limpar horários antigos
        mysqli_query($id, "DELETE FROM agenda WHERE id_funcionario = $id_funcionario AND CONCAT(data_ag, ' ', horario) < NOW()");
        
        // Gerar para os próximos 5 dias (remove 2 dias)
        for ($i = 0; $i < 5; $i++) {
            $data = date('Y-m-d', strtotime("+$i days"));
            
            $hora_atual = strtotime($hora_abre);
            $hora_fim = strtotime($hora_fecha);
            
            while ($hora_atual < $hora_fim) {
                $horario = date('H:i:s', $hora_atual);
                
                // Pular horário de almoço (12:00 - 13:00)
                if ($horario >= '12:00:00' && $horario < '13:00:00') {
                    $hora_atual = strtotime('+1 hour', $hora_atual);
                    continue;
                }
                
                // Verificar se horário já existe
                $sql_check = "SELECT id_agenda FROM agenda WHERE id_funcionario = ? AND data_ag = ? AND horario = ?";
                $stmt_check = mysqli_prepare($id, $sql_check);
                mysqli_stmt_bind_param($stmt_check, "iss", $id_funcionario, $data, $horario);
                mysqli_stmt_execute($stmt_check);
                mysqli_stmt_store_result($stmt_check);
                
                if (mysqli_stmt_num_rows($stmt_check) == 0) {
                    // Status padrão: Disponível (exceto se for horário passado)
                    $status = (strtotime("$data $horario") < time()) ? 'Indisponível' : 'Disponível';
                    
                    $sql_insert = "INSERT INTO agenda (id_funcionario, data_ag, horario, status_ag) VALUES (?, ?, ?, ?)";
                    $stmt_insert = mysqli_prepare($id, $sql_insert);
                    mysqli_stmt_bind_param($stmt_insert, "isss", $id_funcionario, $data, $horario, $status);
                    mysqli_stmt_execute($stmt_insert);
                    mysqli_stmt_close($stmt_insert);
                }
                
                mysqli_stmt_close($stmt_check);
                $hora_atual = strtotime('+1 hour', $hora_atual);
            }
        }
    }

    // Executar geração de horários
    if ($corretora) {
        gerar_horarios_automaticos($id, $id_funcionario, $corretora['hora_abre'], $corretora['hora_fecha']);
    }

    // Buscar contagens para os emblemas
    $sql_agendamentos_hoje = "SELECT COUNT(*) as total FROM agendamento ag 
                            JOIN agenda a ON ag.id_agenda = a.id_agenda 
                            WHERE a.id_funcionario = $id_funcionario 
                            AND DATE(a.data_ag) = CURDATE()";
    $result_agendamentos = mysqli_query($id, $sql_agendamentos_hoje);
    $agendamentos_hoje = mysqli_fetch_assoc($result_agendamentos)['total'];

    $sql_clientes_mes = "SELECT COUNT(DISTINCT ag.id_cliente) as total FROM agendamento ag 
                        JOIN agenda a ON ag.id_agenda = a.id_agenda 
                        WHERE a.id_funcionario = $id_funcionario 
                        AND MONTH(a.data_ag) = MONTH(CURDATE())";
    $result_clientes = mysqli_query($id, $sql_clientes_mes);
    $clientes_mes = mysqli_fetch_assoc($result_clientes)['total'];

    // Buscar horários disponíveis
    $sql_horarios_disponiveis = "SELECT COUNT(*) as total FROM agenda 
                                WHERE id_funcionario = $id_funcionario 
                                AND status_ag = 'Disponível' 
                                AND CONCAT(data_ag, ' ', horario) >= NOW()";
    $result_horarios = mysqli_query($id, $sql_horarios_disponiveis);
    $horarios_disponiveis = mysqli_fetch_assoc($result_horarios)['total'];

    // Buscar taxa de conversão
    $sql_total_agendamentos = "SELECT COUNT(*) as total FROM agendamento ag 
                            JOIN agenda a ON ag.id_agenda = a.id_agenda 
                            WHERE a.id_funcionario = $id_funcionario 
                            AND MONTH(a.data_ag) = MONTH(CURDATE())";
    $result_total = mysqli_query($id, $sql_total_agendamentos);
    $total_agendamentos_mes = mysqli_fetch_assoc($result_total)['total'];

    $taxa_conversao = $total_agendamentos_mes > 0 ? round(($clientes_mes / $total_agendamentos_mes) * 100) : 0;

    // ATUALIZAR STATUS
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar_funcionario'])) {
        $id_agenda = intval($_POST['id_agenda']);
        $novo_status = trim($_POST['novo_status']);
        
        $sql_update = "UPDATE agenda SET status_ag = ? WHERE id_agenda = ? AND id_funcionario = ?";
        $stmt = mysqli_prepare($id, $sql_update);
        mysqli_stmt_bind_param($stmt, "sii", $novo_status, $id_agenda, $id_funcionario);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Status atualizado com sucesso!";
            header("Location: minha_agenda.php?success=" . urlencode($success));
            exit();
        } else {
            $error = "Erro ao atualizar status: " . mysqli_error($id);
        }
        mysqli_stmt_close($stmt);
    }

    // EXCLUIR HORÁRIO - VERSÃO CORRIGIDA
    if (isset($_GET['excluir'])) {
        $id_agenda = intval($_GET['excluir']);
        
        // Verificar se o horário pertence ao funcionário
        $sql_check_funcionario = "SELECT id_funcionario FROM agenda WHERE id_agenda = ?";
        $stmt_check_func = mysqli_prepare($id, $sql_check_funcionario);
        mysqli_stmt_bind_param($stmt_check_func, "i", $id_agenda);
        mysqli_stmt_execute($stmt_check_func);
        mysqli_stmt_store_result($stmt_check_func);
        mysqli_stmt_bind_result($stmt_check_func, $id_func_check);
        mysqli_stmt_fetch($stmt_check_func);
        
        if ($id_func_check != $id_funcionario) {
            $error = "Você não tem permissão para excluir este horário!";
            header("Location: minha_agenda.php?error=" . urlencode($error));
            exit();
        }
        mysqli_stmt_close($stmt_check_func);
        
        // Verifica se existe agendamento
        $sql_check_agendamento = "SELECT id_agendamento FROM agendamento WHERE id_agenda = ?";
        $stmt_check = mysqli_prepare($id, $sql_check_agendamento);
        mysqli_stmt_bind_param($stmt_check, "i", $id_agenda);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);
        
        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            // Se tem agendamento, muda status para Indisponível
            $sql_update = "UPDATE agenda SET status_ag = 'Indisponível' WHERE id_agenda = ? AND id_funcionario = ?";
            $stmt_update = mysqli_prepare($id, $sql_update);
            mysqli_stmt_bind_param($stmt_update, "ii", $id_agenda, $id_funcionario);
            
            if (mysqli_stmt_execute($stmt_update)) {
                $success = "Horário marcado como Indisponível (possui agendamentos)";
            } else {
                $error = "Erro ao atualizar horário: " . mysqli_error($id);
            }
            mysqli_stmt_close($stmt_update);
        } else {
            // Se não tem agendamento, pode excluir
            $sql_delete = "DELETE FROM agenda WHERE id_agenda = ? AND id_funcionario = ?";
            $stmt_delete = mysqli_prepare($id, $sql_delete);
            mysqli_stmt_bind_param($stmt_delete, "ii", $id_agenda, $id_funcionario);
            
            if (mysqli_stmt_execute($stmt_delete)) {
                $success = "Horário excluído com sucesso!";
            } else {
                $error = "Erro ao excluir horário: " . mysqli_error($id);
            }
            mysqli_stmt_close($stmt_delete);
        }
        mysqli_stmt_close($stmt_check);
        
        // Redireciona com mensagem
        $redirect_url = "minha_agenda.php";
        if (isset($success)) $redirect_url .= "?success=" . urlencode($success);
        if (isset($error)) $redirect_url .= "?error=" . urlencode($error);
        
        header("Location: " . $redirect_url);
        exit();
    }
    ?>

    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <title>Minha Agenda - ADR Seguros</title>
        
        <!-- FULLCALENDAR -->
        <link rel="stylesheet" href="../fullcalendar/fullcalendar.min.css">
        <script src="../fullcalendar/index.global.min.js"></script>
        <script src="../fullcalendar/pt-br.global.min.js"></script>
        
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
                background: white;
                color: #3b82f6;
            }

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
            
            /* ALERTAS COM FADE OUT */
            .alert {
                padding: 1rem;
                border-radius: 8px;
                margin-bottom: 1.5rem;
                font-weight: 500;
                border: 1px solid;
                opacity: 1;
                transition: opacity 0.5s ease-in-out;
            }

            .alert.fade-out {
                opacity: 0;
            }

            .alert-success {
                background: #d1fae5;
                color: #065f46;
                border-color: #a7f3d0;
            }

            .alert-error {
                background: #fee2e2;
                color: #991b1b;
                border-color: #fecaca;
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

            .calendar-container {
                background: #ffffff;
                border-radius: 16px;
                padding: 1.5rem;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                border: 1px solid #e5e7eb;
                margin-bottom: 2rem;
            }

            .modal-bg {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.5);
                justify-content: center;
                align-items: center;
                z-index: 1000;
            }

            .modal {
                background: white;
                padding: 2rem;
                border-radius: 12px;
                width: 90%;
                max-width: 400px;
                box-shadow: 0 10px 25px rgba(0,0,0,0.2);
                border: 1px solid #e5e7eb;
            }

            .modal h3 {
                margin-bottom: 1rem;
                color: #000000;
                font-weight: 600;
            }

            .modal-buttons {
                display: flex;
                gap: 1rem;
                margin-top: 1.5rem;
            }

            .btn-confirmar {
                background: #3b82f6;
                color: white;
                border: none;
                padding: 0.75rem 1.5rem;
                border-radius: 8px;
                cursor: pointer;
                font-weight: 500;
                transition: background 0.3s ease;
            }

            .btn-confirmar:hover {
                background: #2563eb;
            }

            .btn-cancelar {
                background: #6b7280;
                color: white;
                border: none;
                padding: 0.75rem 1.5rem;
                border-radius: 8px;
                cursor: pointer;
                font-weight: 500;
                transition: background 0.3s ease;
            }

            .btn-cancelar:hover {
                background: #4b5563;
            }

            .form-group {
                margin-bottom: 1rem;
            }

            .form-group label {
                display: block;
                margin-bottom: 0.5rem;
                font-weight: 600;
                color: #374151;
            }

            .form-control {
                width: 100%;
                padding: 0.75rem;
                border: 1px solid #d1d5db;
                border-radius: 8px;
                font-size: 1rem;
                transition: border-color 0.3s ease;
            }

            .form-control:focus {
                outline: none;
                border-color: #3b82f6;
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
            }

            /* BOTÕES EDIT/EXCLUIR MAIS BONITOS */
            .btn-editar {
                background: #10b981 !important;
                color: white !important;
                border: none !important;
                padding: 4px 8px !important;
                border-radius: 6px !important;
                cursor: pointer !important;
                font-size: 0.7rem !important;
                margin-right: 4px !important;
                transition: all 0.3s ease !important;
            }

            .btn-editar:hover {
                background: #10b981 !important;
                transform: scale(1.05) !important;
            }

            .btn-excluir {
                background: #10b981 !important;
                color: white !important;
                border: none !important;
                padding: 4px 8px !important;
                border-radius: 6px !important;
                cursor: pointer !important;
                font-size: 0.7rem !important;
                transition: all 0.3s ease !important;
            }

            .btn-excluir:hover {
                background: #10b981 !important;
                transform: scale(1.05) !important;
            }

            /* CALENDÁRIO MAIS LIMPO */
            .fc-event {
                border-radius: 8px !important;
                border: none !important;
                padding: 2px 4px !important;
            }

            .fc-event-disponivel {
                background: #10b981 !important;
            }

            .fc-event-indisponivel {
                background: #ef4444 !important;
            }

            .fc-event-agendado {
                background: #3b82f6 !important;
            }

            /* MANTÉM A VISUALIZAÇÃO ATUAL */
            .fc .fc-toolbar {
                padding: 1rem !important;
            }

            .fc .fc-view-harness {
                min-height: 600px !important;
            }

            /* CORES DO FULLCALENDAR */
            .fc .fc-today-button {
                background: #3b82f6 !important;
                border-color: #3b82f6 !important;
                color: white !important;
            }

            .fc .fc-today-button:hover {
                background: #2563eb !important;
                border-color: #2563eb !important;
            }

            /* DATA ATUAL (HOJE) NO CALENDÁRIO */
            .fc .fc-daygrid-day.fc-day-today {
                background-color: #f0f9ff !important;
            }

            .fc .fc-timegrid-col.fc-day-today {
                background-color: #f0f9ff !important;
            }

            /* SETINHAS DE NAVEGAÇÃO (ANTERIOR/PRÓXIMO) */
            .fc .fc-button-primary {
                background: #3b82f6 !important;
                border-color: #3b82f6 !important;
                color: white !important;
            }

            .fc .fc-button-primary:hover {
                background: #2563eb !important;
                border-color: #2563eb !important;
            }

            /* BOTÕES DE VISUALIZAÇÃO (MÊS, SEMANA, DIA) - TODOS AZUIS */
            .fc .fc-button-group .fc-button {
                background: #3b82f6 !important;
                border-color: #3b82f6 !important;
                color: white !important;
            }

            .fc .fc-button-group .fc-button.fc-button-active {
                background: #1d4ed8 !important;
                border-color: #1d4ed8 !important;
            }

            /* INFO HORÁRIO CORRETORA */
            .info-corretora {
                background: #ffffff;
                border-radius: 16px;
                padding: 2rem;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                margin-bottom: 2rem;
                border: 1px solid #e5e7eb;
            }

            .info-corretora h2 {
                font-size: 1.5rem;
                font-weight: 600;
                color: #000000;
                margin-bottom: 1.5rem;
            }

            .info-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 1rem;
                margin-bottom: 1rem;
            }

            .info-group {
                display: flex;
                flex-direction: column;
            }

            .info-group label {
                margin-bottom: 0.5rem;
                font-weight: 500;
                color: #374151;
            }

            .info-group input {
                padding: 0.75rem 1rem;
                border: 2px solid #e5e7eb;
                border-radius: 8px;
                font-size: 1rem;
                background: #f8fafc;
                color: #374151;
                cursor: not-allowed;
            }

            .info-desc {
                color: #6b7280;
                font-size: 0.875rem;
                line-height: 1.5;
                padding: 1rem;
                background: #f0f9ff;
                border-radius: 8px;
                border-left: 4px solid #3b82f6;
            }

            .footer {
                background: #000000;
                border-top: 1px solid #e5e7eb;
                padding: 1.5rem 2rem;
                margin-left: 280px;
                text-align: left;
            }

            .copyright {
                color: #ffffff;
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
        <!-- MODAIS -->
        <div class="modal-bg" id="modalExcluir">
            <div class="modal">
                <h3>Excluir horário</h3>
                <p>Tem certeza que deseja excluir este horário?</p>
                <div class="modal-buttons">
                    <button class="btn-confirmar" id="btnExcluirConfirma">Excluir</button>
                    <button class="btn-cancelar" id="btnExcluirCancelar">Cancelar</button>
                </div>
            </div>
        </div>

        <div class="modal-bg" id="modalEditar">
            <div class="modal">
                <h3>Alterar Status</h3>
                <div class="form-group">
                    <label>Status:</label>
                    <select id="novoStatus" class="form-control">
                        <option value="Disponível">Disponível</option>
                        <option value="Indisponível">Indisponível</option>
                    </select>
                </div>
                <div class="modal-buttons">
                    <button class="btn-confirmar" id="btnEditarSalvar">Salvar</button>
                    <button class="btn-cancelar" id="btnEditarCancelar">Cancelar</button>
                </div>
            </div>
        </div>

        <!-- SIDEBAR -->
        <div class="sidebar">
            <div class="logo-container">
                <div class="logo">
                    <img src="../img/logomenor.png" alt="Logo ADR">
                </div>
            </div>

            <nav class="nav">
                <a href="../telas/tela_corretor.php" class="nav-item">
                    <div class="nav-item-content">
                        <i class="fas fa-chart-pie"></i>
                        <span>Meu Dashboard</span>
                    </div>
                </a>
                
                <a href="minha_agenda.php" class="nav-item active">
                    <div class="nav-item-content">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Minha Agenda</span>
                    </div>
                </a>
                

                
                
            </nav>
        </div>

        <!-- MAIN CONTENT -->
        <div class="main-content">
            <header class="header">
                <h1>Minha Agenda</h1>
                <div class="user-menu">
                    <div class="user-info">
                        <div class="user-name"><?php echo $nome_funcionario; ?></div>
                        <div class="user-role">Corretor</div>
                    </div>
                    <div class="avatar"><?php echo strtoupper(substr($nome_funcionario, 0, 1)); ?></div>
                    <form action="../php/logout.php" method="POST">
                        <button type="submit" class="btn-sair">Sair</button>
                    </form>
                </div>
            </header>

            <!-- MENSAGENS -->
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($_GET['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <!-- STATS GRID -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">AGENDAMENTOS HOJE</div>
                        <div class="stat-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $agendamentos_hoje; ?></div>
                    <div class="stat-change">Confirmados</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">CLIENTES ESTE MÊS</div>
                        <div class="stat-icon">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $clientes_mes; ?></div>
                    <div class="stat-change">Atendidos</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">HORÁRIOS DISPONÍVEIS</div>
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $horarios_disponiveis; ?></div>
                    <div class="stat-change">Próximos dias</div>
                </div>

                <div class="stat-card">
                    <div class="stat-header">
                        <div class="stat-title">TAXA DE CONVERSÃO</div>
                        <div class="stat-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                    </div>
                    <div class="stat-value"><?php echo $taxa_conversao; ?>%</div>
                    <div class="stat-change">Este mês</div>
                </div>
            </div>

            <!-- INFO HORÁRIO CORRETORA -->
            <div class="info-corretora">
                <h2>📅 Horários da Corretora</h2>
                <div class="info-grid">
                    <div class="info-group">
                        <label>Abertura:</label>
                        <input type="text" value="<?php echo $corretora['hora_abre']; ?>" readonly>
                    </div>
                    <div class="info-group">
                        <label>Fechamento:</label>
                        <input type="text" value="<?php echo $corretora['hora_fecha']; ?>" readonly>
                    </div>
                </div>
                <div class="info-desc">
                    ⏰ Horários gerados automaticamente das <?php echo substr($corretora['hora_abre'], 0, 5); ?> às <?php echo substr($corretora['hora_fecha'], 0, 5); ?> 
                    com intervalo de 1 hora (exceto almoço 12:00-13:00)
                </div>
            </div>

            <!-- CALENDAR -->
            <div class="calendar-container">
                <div id="calendar"></div>
            </div>
        </div>

        <!-- FOOTER -->
        <footer class="footer">
            <p class="copyright">
                Copyright © Todos os direitos estão reservados - João Nilo Rosa & Vinicius Souza
            </p>
        </footer>

        <script>
            // MODAL FUNCTIONS
            let idSelecionado = null;
            let idEditar = null;

            function abrirExcluir(id) {
                idSelecionado = id;
                document.getElementById("modalExcluir").style.display = "flex";
            }

            function fecharExcluir() {
                document.getElementById("modalExcluir").style.display = "none";
            }

            function abrirEditar(id, status) {
                idEditar = id;
                document.getElementById("novoStatus").value = status;
                document.getElementById("modalEditar").style.display = "flex";
            }

            function fecharEditar() {
                document.getElementById("modalEditar").style.display = "none";
            }

            // EVENT LISTENERS
            document.getElementById("btnExcluirConfirma").onclick = function() {
                if (idSelecionado) {
                    window.location.href = "minha_agenda.php?excluir=" + idSelecionado;
                }
            };

            document.getElementById("btnExcluirCancelar").onclick = fecharExcluir;
            document.getElementById("btnEditarCancelar").onclick = fecharEditar;

            document.getElementById("btnEditarSalvar").onclick = function() {
                if (idEditar) {
                    let novoStatus = document.getElementById("novoStatus").value;

                    let form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'minha_agenda.php';
                    
                    let inputId = document.createElement('input');
                    inputId.type = 'hidden';
                    inputId.name = 'id_agenda';
                    inputId.value = idEditar;
                    
                    let inputStatus = document.createElement('input');
                    inputStatus.type = 'hidden';
                    inputStatus.name = 'novo_status';
                    inputStatus.value = novoStatus;
                    
                    let inputAction = document.createElement('input');
                    inputAction.type = 'hidden';
                    inputAction.name = 'editar_funcionario';
                    inputAction.value = '1';
                    
                    form.appendChild(inputId);
                    form.appendChild(inputStatus);
                    form.appendChild(inputAction);
                    document.body.appendChild(form);
                    form.submit();
                }
            };

            // FECHA MODAL CLICANDO FORA
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('modal-bg')) {
                    fecharExcluir();
                    fecharEditar();
                }
            });

            // SALVAR A VISUALIZAÇÃO ATUAL
            function salvarVisualizacao(view) {
                localStorage.setItem('fcDefaultView', view.type);
            }

            // Auto-remove alerts após 5 segundos
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    alert.classList.add('fade-out');
                    setTimeout(() => alert.remove(), 500);
                });
            }, 3000);

            // FULLCALENDAR
            document.addEventListener("DOMContentLoaded", function() {
                var savedView = localStorage.getItem('fcDefaultView') || 'timeGridWeek';
                
                var calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
                    locale: 'pt-br',
                    initialView: savedView,
                    slotMinTime: '06:00:00',
                    slotMaxTime: '20:00:00',
                    allDaySlot: false,
                    height: 'auto',
                    nowIndicator: true,
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,timeGridDay'
                    },
                    // SALVA QUANDO MUDA DE VISUALIZAÇÃO
                    datesSet: function(info) {
                        salvarVisualizacao(info.view);
                    },
                    events: 'lista_agenda.php',
                    eventContent: function(info) {
                        let id = info.event.id;
                        let status = info.event.title;
                        let backgroundColor = '';
                        
                        // Define cor baseada no status
                        if (status === 'Disponível') backgroundColor = '#10b981';
                        else if (status === 'Indisponível') backgroundColor = '#ef4444';
                        else backgroundColor = '#3b82f6';
                        
                        let container = document.createElement("div");
                        container.style.cssText = `
                            display: flex;
                            align-items: center;
                            justify-content: space-between;
                            width: 100%;
                            padding: 4px 6px;
                            background: ${backgroundColor};
                            border-radius: 6px;
                            color: white;
                            font-weight: 500;
                        `;

                        let titulo = document.createElement("span");
                        titulo.innerText = status;
                        titulo.style.fontSize = "0.75rem";
                        titulo.style.flex = "1";

                        let botoes = document.createElement("span");
                        botoes.innerHTML = `
                            <button class="btn-editar" onclick="event.stopPropagation(); abrirEditar(${id}, '${status}')">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-excluir" onclick="event.stopPropagation(); abrirExcluir(${id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        `;

                        container.appendChild(titulo);
                        container.appendChild(botoes);

                        return { domNodes: [container] };
                    },
                    eventClassNames: function(info) {
                        if (info.event.title === 'Disponível') {
                            return ['fc-event-disponivel'];
                        } else if (info.event.title === 'Indisponível') {
                            return ['fc-event-indisponivel'];
                        } else {
                            return ['fc-event-agendado'];
                        }
                    }
                });

                calendar.render();
            });
        </script>
    </body>
    </html>