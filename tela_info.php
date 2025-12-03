<?php
session_start();
require_once '../php/conexao.php';

// DEBUG - Verificar sessão
echo "<pre>";
echo "SESSION: ";
print_r($_SESSION);
echo "</pre>";

// Verificar se o usuário está logado como cliente
if (!isset($_SESSION['email_usuario']) || $_SESSION['tipo_usuario'] !== 'cliente') {
    echo "<script>alert('Você precisa estar logado como cliente para acessar esta página.'); window.location.href = 'telalogado.php';</script>";
    exit();
}

// Usar o id_cliente que já está na sessão
$id_cliente = $_SESSION['id_cliente'] ?? null;

if (!$id_cliente) {
    echo "<script>alert('ID do cliente não encontrado na sessão.'); window.location.href = 'telalogado.php';</script>";
    exit();
}

// Buscar dados do cliente usando o id_cliente da sessão
$sql_cliente = "SELECT * FROM cliente WHERE id_cliente = '$id_cliente'";
$result_cliente = mysqli_query($id, $sql_cliente);

if ($result_cliente && mysqli_num_rows($result_cliente) > 0) {
    $cliente = mysqli_fetch_assoc($result_cliente);
} else {
    echo "<script>alert('Cliente não encontrado no banco de dados.'); window.location.href = 'telalogado.php';</script>";
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - ADR</title>
    <link rel="stylesheet" href="../css/telalogado.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="../css/fontawesome/fontawesome-free-7.1.0-web/css/all.min.css" rel="stylesheet">
    <style>
        .perfil-container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .perfil-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .perfil-title {
            font-size: 2rem;
            font-weight: 700;
            color: #000;
            margin-bottom: 0.5rem;
        }

        .perfil-subtitle {
            color: #6b7280;
            font-size: 1rem;
        }

        .perfil-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid #e5e7eb;
        }

        .info-group {
            margin-bottom: 1.5rem;
            padding: 1rem;
            border-radius: 10px;
            background: #f8fafc;
            border-left: 4px solid #3b82f6;
        }

        .info-label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .info-value {
            display: block;
            color: #1f2937;
            font-size: 1rem;
            padding: 0.5rem 0;
            font-weight: 500;
        }

        .info-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .voltar-link {
            display: inline-flex;
            align-items: center;
            color: #6b7280;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 1rem;
            transition: color 0.3s ease;
        }

        .voltar-link:hover {
            color: #374151;
        }

        .voltar-link i {
            margin-right: 0.5rem;
        }

        .empty-value {
            color: #9ca3af;
            font-style: italic;
        }

        .debug-info {
            background: #f3f4f6;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-family: monospace;
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .info-row {
                grid-template-columns: 1fr;
            }
            
            .perfil-container {
                margin: 1rem auto;
            }
            
            .perfil-card {
                padding: 1.5rem;
            }
        }
    </style>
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
                <a href="tela_perfil.php" class="nav-link">Editar Perfil</a>
            </nav>
            <div class="perfil">
                <div class="circle"></div>
                <div class="perfil-botoes">
                    <form action="../php/logout.php" method="POST">
                        <button type="submit" class="btn-sair">Sair</button>
                    </form>
                </div>
            </div>
        </header>
        
        <div class="divider"></div>

        <main class="main-content">
            <div class="perfil-container">

                <div class="perfil-header">
                    <h1 class="perfil-title">Meu Perfil</h1>
                    <p class="perfil-subtitle">Visualize suas informações pessoais</p>
                </div>

                <?php if (isset($cliente)): ?>
                <div class="perfil-card">
                    <div class="info-row">
                        <div class="info-group">
                            <span class="info-label">Nome Completo</span>
                            <span class="info-value"><?php echo htmlspecialchars($cliente['nome'] ?? ''); ?></span>
                        </div>
                        
                        <div class="info-group">
                            <span class="info-label">E-mail</span>
                            <span class="info-value"><?php echo htmlspecialchars($cliente['email'] ?? ''); ?></span>
                        </div>
                    </div>

                    <div class="info-row">
                        <div class="info-group">
                            <span class="info-label">Telefone</span>
                            <span class="info-value">
                                <?php echo !empty($cliente['telefone']) ? htmlspecialchars($cliente['telefone']) : '<span class="empty-value">Não informado</span>'; ?>
                            </span>
                        </div>
                        
                        <div class="info-group">
                            <span class="info-label">Data de Nascimento</span>
                            <span class="info-value">
                                <?php 
                                if (!empty($cliente['data_nasc'])) {
                                    $data_nasc = DateTime::createFromFormat('Y-m-d', $cliente['data_nasc']);
                                    echo $data_nasc ? $data_nasc->format('d/m/Y') : htmlspecialchars($cliente['data_nasc']);
                                } else {
                                    echo '<span class="empty-value">Não informada</span>';
                                }
                                ?>
                            </span>
                        </div>
                    </div>

                    <div class="info-row">
                        <div class="info-group">
                            <span class="info-label">CPF</span>
                            <span class="info-value">
                                <?php echo !empty($cliente['cpf']) ? htmlspecialchars($cliente['cpf']) : '<span class="empty-value">Não informado</span>'; ?>
                            </span>
                        </div>
                        
                        <div class="info-group">
                            <span class="info-label">RG</span>
                            <span class="info-value">
                                <?php echo !empty($cliente['rg']) ? htmlspecialchars($cliente['rg']) : '<span class="empty-value">Não informado</span>'; ?>
                            </span>
                        </div>
                    </div>

                    <div class="info-group">
                        <span class="info-label">Endereço</span>
                        <span class="info-value">
                            <?php echo !empty($cliente['endereco']) ? htmlspecialchars($cliente['endereco']) : '<span class="empty-value">Não informado</span>'; ?>
                        </span>
                    </div>
                </div>
                <?php else: ?>
                <div class="mensagem erro">
                    Erro: Não foi possível carregar os dados do perfil.
                </div>
                <?php endif; ?>
            </div>
        </main>

        <footer class="footer">
            <p class="copyright">
                Copyright © Todos os direitos estão reservados - João Nilo Rosa & Vinicius Souza
            </p>
        </footer>
    </div>
</body>
</html>