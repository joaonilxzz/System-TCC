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

// Buscar funcionários da corretora
$sql_funcionarios = "SELECT * FROM funcionario WHERE id_corretora = $id_corretora ORDER BY nome";
$result_funcionarios = mysqli_query($id, $sql_funcionarios);
$funcionarios = mysqli_fetch_all($result_funcionarios, MYSQLI_ASSOC);

// Buscar estatísticas para o sidebar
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

// MODO EDIÇÃO - Verificar se está editando
$editando = false;
$funcionario_editando = null;

if (isset($_GET['editar'])) {
    $id_funcionario_editar = intval($_GET['editar']);
    $sql_funcionario = "SELECT * FROM funcionario WHERE id_funcionario = ? AND id_corretora = ?";
    $stmt = mysqli_prepare($id, $sql_funcionario);
    mysqli_stmt_bind_param($stmt, "ii", $id_funcionario_editar, $id_corretora);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $funcionario_editando = mysqli_fetch_assoc($result);
    
    if ($funcionario_editando) {
        $editando = true;
    }
    mysqli_stmt_close($stmt);
}

// CADASTRAR NOVO FUNCIONÁRIO
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['nome']) && !isset($_POST['editar_funcionario'])) {
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $telefone = trim($_POST['telefone']);
    $cpf = trim($_POST['cpf']);
    $data_nasc = trim($_POST['data_nasc']);
    $rg = trim($_POST['rg']);
    $senha = trim($_POST['senha']);
    
    if (!empty($nome) && !empty($email) && !empty($senha)) {
        // Inserir na tabela funcionario
        $sql_insert = "INSERT INTO funcionario (id_corretora, nome, email, telefone, cpf, data_nasc, rg) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($id, $sql_insert);
        mysqli_stmt_bind_param($stmt, "issssss", $id_corretora, $nome, $email, $telefone, $cpf, $data_nasc, $rg);
        
        if (mysqli_stmt_execute($stmt)) {
            // Inserir na tabela usuario
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
            $tipo = "funcionario";
            
            $sql_usuario = "INSERT INTO usuario (email, senha, tipo) VALUES (?, ?, ?)";
            $stmt2 = mysqli_prepare($id, $sql_usuario);
            mysqli_stmt_bind_param($stmt2, "sss", $email, $senha_hash, $tipo);
            
            if (mysqli_stmt_execute($stmt2)) {
                $success = "Funcionário '$nome' cadastrado com sucesso!";
                header("Location: meufuncionario.php?success=" . urlencode($success));
                exit();
            } else {
                $error = "Funcionário cadastrado, mas erro ao criar acesso: " . mysqli_error($id);
            }
            mysqli_stmt_close($stmt2);
        } else {
            $error = "Erro ao cadastrar funcionário: " . mysqli_error($id);
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = "Por favor, preencha todos os campos obrigatórios!";
    }
}

// SALVAR EDIÇÃO
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['editar_funcionario'])) {
    $id_funcionario = intval($_POST['id_funcionario']);
    $nome = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $telefone = trim($_POST['telefone']);
    $cpf = trim($_POST['cpf']);
    $data_nasc = trim($_POST['data_nasc']);
    $rg = trim($_POST['rg']);
    $senha = trim($_POST['senha']);
    
    if (!empty($nome) && !empty($email)) {
        // Atualizar na tabela funcionario
        $sql_update = "UPDATE funcionario SET nome = ?, email = ?, telefone = ?, cpf = ?, data_nasc = ?, rg = ? WHERE id_funcionario = ? AND id_corretora = ?";
        $stmt = mysqli_prepare($id, $sql_update);
        mysqli_stmt_bind_param($stmt, "ssssssii", $nome, $email, $telefone, $cpf, $data_nasc, $rg, $id_funcionario, $id_corretora);
        
        if (mysqli_stmt_execute($stmt)) {
            // Se foi informada uma nova senha, atualizar na tabela usuario
            if (!empty($senha)) {
                $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
                $sql_update_senha = "UPDATE usuario SET senha = ? WHERE email = ?";
                $stmt_senha = mysqli_prepare($id, $sql_update_senha);
                mysqli_stmt_bind_param($stmt_senha, "ss", $senha_hash, $email);
                mysqli_stmt_execute($stmt_senha);
                mysqli_stmt_close($stmt_senha);
            }
            
            $success = "Funcionário atualizado com sucesso!";
            header("Location: meufuncionario.php?success=" . urlencode($success));
            exit();
        } else {
            $error = "Erro ao atualizar funcionário: " . mysqli_error($id);
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = "Por favor, preencha todos os campos obrigatórios!";
    }
}

// EXCLUIR FUNCIONÁRIO
if (isset($_GET['excluir'])) {
    $id_funcionario = intval($_GET['excluir']);
    
    // Primeiro buscar o email do funcionário para excluir da tabela usuario
    $sql_email = "SELECT email FROM funcionario WHERE id_funcionario = ? AND id_corretora = ?";
    $stmt_email = mysqli_prepare($id, $sql_email);
    mysqli_stmt_bind_param($stmt_email, "ii", $id_funcionario, $id_corretora);
    mysqli_stmt_execute($stmt_email);
    $result_email = mysqli_stmt_get_result($stmt_email);
    $funcionario = mysqli_fetch_assoc($result_email);
    
    if ($funcionario) {
        // Excluir da tabela usuario
        $sql_delete_usuario = "DELETE FROM usuario WHERE email = ?";
        $stmt_usuario = mysqli_prepare($id, $sql_delete_usuario);
        mysqli_stmt_bind_param($stmt_usuario, "s", $funcionario['email']);
        mysqli_stmt_execute($stmt_usuario);
        mysqli_stmt_close($stmt_usuario);
    }
    mysqli_stmt_close($stmt_email);
    
    // Agora excluir da tabela funcionario
    $sql_delete = "DELETE FROM funcionario WHERE id_funcionario = ? AND id_corretora = ?";
    $stmt = mysqli_prepare($id, $sql_delete);
    mysqli_stmt_bind_param($stmt, "ii", $id_funcionario, $id_corretora);
    
    if (mysqli_stmt_execute($stmt)) {
        $success = "Funcionário excluído com sucesso!";
        header("Location: meufuncionario.php?success=" . urlencode($success));
        exit();
    } else {
        $error = "Erro ao excluir funcionário: " . mysqli_error($id);
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Funcionários - ADR Seguros</title>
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
            left: -48px;
            top: -30px;
        }
        .text-logo{
            font-size: 35px;     
            font-weight: bold;    
            font-family: Georgia, serif; 
            position: relative;
            top: 5px;
            left: 56px;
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

        /* ALERTAS */
        .alert {
            padding: 1rem;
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

        /* FORM CADASTRO */
        .form-cadastro {
            background: #ffffff;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            border: 1px solid #e5e7eb;
        }

        .form-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #000000;
            margin-bottom: 1.5rem;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .input-group {
            display: flex;
            flex-direction: column;
        }

        .input-group label {
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #374151;
        }

        .input-group input {
            padding: 0.75rem 1rem;
            border: 2px solid #d1d5db;
            border-radius: 8px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
            background: white;
            color: #000000;
        }

        .input-group input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            font-size: 1rem;
            transition: background 0.3s ease;
        }

        .btn-primary:hover {
            background: #2563eb;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            font-size: 1rem;
            transition: background 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-secondary:hover {
            background: #4b5563;
        }

        /* LISTA DE FUNCIONÁRIOS */
        .funcionarios-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
        }

        .funcionario-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e5e7eb;
            transition: transform 0.3s ease;
        }

        .funcionario-card:hover {
            transform: translateY(-5px);
        }

        .funcionario-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1rem;
        }

        .funcionario-info {
            flex: 1;
        }

        .funcionario-nome {
            font-size: 1.25rem;
            font-weight: 600;
            color: #000000;
            margin-bottom: 0.25rem;
        }

        .funcionario-email {
            color: #6b7280;
            font-size: 0.875rem;
            margin-bottom: 0.5rem;
        }

        /* BOTÕES DE AÇÃO */
        .funcionario-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-edit {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.875rem;
            transition: background 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-edit:hover {
            background: #2563eb;
        }

        .btn-excluir {
            background: #ffffff;
            color: #000000;
            border: 1px solid #d1d5db;
            padding: 0.5rem 0.75rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-excluir:hover {
            background: #000000;
            color: #ffffff;
            border-color: #000000;
        }

        .funcionario-details {
            color: #6b7280;
            font-size: 0.875rem;
        }

        .funcionario-details p {
            margin-bottom: 0.25rem;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #d1d5db;
        }

        /* FOOTER */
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
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .form-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR ATUALIZADA -->
    <div class="sidebar">
        <div class="logo-container">
            <div class="logo">
                <label class="text-logo">ADR</label>
                <img src="../img/logomenor.png" alt="Logo ADR">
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
                <span class="badge"><?php echo $stats['total_clientes'] ?? 0; ?></span>
            </a>
            
            <a href="tela_avaliacoes.php" class="nav-item">
                <div class="nav-item-content">
                    <i class="fas fa-star"></i>
                    <span>Avaliações</span>
                </div>
                <span class="badge"><?php echo $stats['total_avaliacoes'] ?? 0; ?></span>
            </a>
            
            <a href="meufuncionario.php" class="nav-item active">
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
            <h1>Gerenciar Funcionários</h1>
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

        <!-- MENSAGENS -->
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

        <!-- FORMULÁRIO CADASTRO/EDIÇÃO -->
        <div class="form-cadastro">
            <h2 class="form-title">
                <?php echo $editando ? '✏️ Editar Funcionário' : '➕ Cadastrar Novo Funcionário'; ?>
            </h2>
            
            <?php if ($editando): ?>
                <div style="background: #eff6ff; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; border-left: 4px solid #3b82f6;">
                    <strong>Editando:</strong> <?php echo htmlspecialchars($funcionario_editando['nome']); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="meufuncionario.php">
                <?php if ($editando): ?>
                    <input type="hidden" name="id_funcionario" value="<?php echo $funcionario_editando['id_funcionario']; ?>">
                    <input type="hidden" name="editar_funcionario" value="1">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="input-group">
                        <label for="nome">Nome Completo *</label>
                        <input type="text" id="nome" name="nome" 
                            value="<?php echo $editando ? htmlspecialchars($funcionario_editando['nome']) : ''; ?>"
                            placeholder="Digite o nome completo" 
                            required
                            autofocus>
                    </div>
                    
                    <div class="input-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" 
                            value="<?php echo $editando ? htmlspecialchars($funcionario_editando['email']) : ''; ?>"
                            placeholder="email@exemplo.com" 
                            required>
                    </div>
                    
                    <div class="input-group">
                        <label for="telefone">Telefone</label>
                        <input type="text" id="telefone" name="telefone" 
                            value="<?php echo $editando ? htmlspecialchars($funcionario_editando['telefone']) : ''; ?>"
                            placeholder="(00) 00000-0000">
                    </div>
                    
                    <div class="input-group">
                        <label for="cpf">CPF</label>
                        <input type="text" id="cpf" name="cpf" 
                            value="<?php echo $editando ? htmlspecialchars($funcionario_editando['cpf']) : ''; ?>"
                            placeholder="000.000.000-00">
                    </div>
                    
                    <div class="input-group">
                        <label for="rg">RG</label>
                        <input type="text" id="rg" name="rg" 
                            value="<?php echo $editando ? htmlspecialchars($funcionario_editando['rg']) : ''; ?>"
                            placeholder="00.000.000-0">
                    </div>
                    
                    <div class="input-group">
                        <label for="data_nasc">Data de Nascimento</label>
                        <input type="date" id="data_nasc" name="data_nasc" 
                            value="<?php echo $editando ? htmlspecialchars($funcionario_editando['data_nasc']) : ''; ?>">
                    </div>
                    
                    <div class="input-group">
                        <label for="senha"><?php echo $editando ? 'Nova Senha' : 'Senha *'; ?></label>
                        <input type="password" id="senha" name="senha" 
                            placeholder="<?php echo $editando ? 'Deixe em branco para manter a atual' : 'Crie uma senha'; ?>"
                            <?php echo $editando ? '' : 'required'; ?>>
                        <?php if ($editando): ?>
                            <small style="color: #6b7280; font-size: 0.75rem;">Deixe em branco para manter a senha atual</small>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-primary">
                        <i class="fas <?php echo $editando ? 'fa-save' : 'fa-plus'; ?>"></i> 
                        <?php echo $editando ? 'Salvar Alterações' : 'Cadastrar Funcionário'; ?>
                    </button>
                    
                    <?php if ($editando): ?>
                        <a href="meufuncionario.php" class="btn-secondary">
                            <i class="fas fa-times"></i> Cancelar Edição
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- LISTA DE FUNCIONÁRIOS -->
        <div class="form-cadastro">
            <h2 class="form-title">Funcionários da Corretora (<?php echo count($funcionarios); ?>)</h2>
            
            <?php if (empty($funcionarios)): ?>
                <div class="empty-state">
                    <i class="fas fa-users"></i>
                    <h3>Nenhum funcionário cadastrado</h3>
                    <p>Comece cadastrando seu primeiro funcionário acima!</p>
                </div>
            <?php else: ?>
                <div class="funcionarios-grid">
                    <?php foreach($funcionarios as $funcionario): ?>
                    <div class="funcionario-card">
                        <div class="funcionario-header">
                            <div class="funcionario-info">
                                <h3 class="funcionario-nome">
                                    <?php echo htmlspecialchars($funcionario['nome']); ?>
                                </h3>
                                <div class="funcionario-email">
                                    <?php echo htmlspecialchars($funcionario['email']); ?>
                                </div>
                            </div>
                            <div class="funcionario-actions">
                                <!-- BOTÃO EDITAR -->
                                <a href="meufuncionario.php?editar=<?php echo $funcionario['id_funcionario']; ?>" 
                                   class="btn-edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <!-- BOTÃO EXCLUIR -->
                                <a href="meufuncionario.php?excluir=<?php echo $funcionario['id_funcionario']; ?>" 
                                   class="btn-excluir" 
                                   onclick="return confirm('Tem certeza que deseja excluir o funcionário: <?php echo htmlspecialchars($funcionario['nome']); ?>?')">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </div>
                        </div>
                        <div class="funcionario-details">
                            <?php if (!empty($funcionario['telefone'])): ?>
                                <p><strong>Telefone:</strong> <?php echo htmlspecialchars($funcionario['telefone']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($funcionario['cpf'])): ?>
                                <p><strong>CPF:</strong> <?php echo htmlspecialchars($funcionario['cpf']); ?></p>
                            <?php endif; ?>
                            <p><strong>Cadastrado em:</strong> <?php echo date('d/m/Y', strtotime($funcionario['data_cadastro'] ?? 'now')); ?></p>
                        </div>
                    </div>
                    <?php endforeach; ?>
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
        // Focar no input automaticamente
        document.getElementById('nome').focus();

        // Auto-remove alerts após 5 segundos
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>