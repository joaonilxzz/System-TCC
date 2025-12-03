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

$mensagem = '';
$tipo_mensagem = '';

// Processar atualização do perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_perfil'])) {
    $nome = mysqli_real_escape_string($id, $_POST['nome'] ?? '');
    $email_novo = mysqli_real_escape_string($id, $_POST['email'] ?? '');
    $telefone = mysqli_real_escape_string($id, $_POST['telefone'] ?? '');
    $rg = mysqli_real_escape_string($id, $_POST['rg'] ?? '');
    $cpf = mysqli_real_escape_string($id, $_POST['cpf'] ?? '');
    $data_nasc = mysqli_real_escape_string($id, $_POST['data_nasc'] ?? '');
    $endereco = mysqli_real_escape_string($id, $_POST['endereco'] ?? '');

    // Validar campos obrigatórios
    if (empty($nome) || empty($email_novo) || empty($telefone)) {
        $mensagem = "Por favor, preencha todos os campos obrigatórios.";
        $tipo_mensagem = 'erro';
    } else {
        // Atualizar tabela cliente
        $sql_cliente = "UPDATE cliente SET 
                        nome = '$nome', 
                        email = '$email_novo', 
                        telefone = '$telefone', 
                        rg = '$rg', 
                        cpf = '$cpf', 
                        data_nasc = '$data_nasc', 
                        endereco = '$endereco' 
                        WHERE id_cliente = '$id_cliente'";
        
        if (mysqli_query($id, $sql_cliente)) {
            // Atualizar email na tabela usuario
            $email_atual = $_SESSION['email_usuario'];
            $sql_usuario = "UPDATE usuario SET email = '$email_novo' WHERE email = '$email_atual'";
            mysqli_query($id, $sql_usuario);
            
            // Atualizar a sessão com novo email
            $_SESSION['email_usuario'] = $email_novo;
            
            $mensagem = "Perfil atualizado com sucesso!";
            $tipo_mensagem = 'sucesso';

            // Recarregar dados do cliente
            $sql = "SELECT * FROM cliente WHERE id_cliente = '$id_cliente'";
            $result = mysqli_query($id, $sql);
            if ($result && mysqli_num_rows($result) > 0) {
                $cliente = mysqli_fetch_assoc($result);
            }
        } else {
            $mensagem = "Erro ao atualizar perfil: " . mysqli_error($id);
            $tipo_mensagem = 'erro';
        }
    }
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

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
            font-family: 'Inter', sans-serif;
        }

        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .btn-atualizar {
            background: #10b981;
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
            font-size: 1rem;
            width: 100%;
            margin-top: 1rem;
        }

        .btn-atualizar:hover {
            background: #059669;
        }

        .mensagem {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            text-align: center;
            font-weight: 600;
        }

        .mensagem.sucesso {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }

        .mensagem.erro {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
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

        .debug-info {
            background: #f3f4f6;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-family: monospace;
            font-size: 0.8rem;
        }

        @media (max-width: 768px) {
            .form-row {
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
                <a href="tela_info.php" class="nav-link">Ver Informações</a>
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
                    <p class="perfil-subtitle">Gerencie suas informações pessoais</p>
                </div>

                <?php if ($mensagem): ?>
                    <div class="mensagem <?php echo $tipo_mensagem; ?>">
                        <?php echo $mensagem; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($cliente)): ?>
                <div class="perfil-card">
                    <form method="POST" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="nome">Nome Completo *</label>
                                <input type="text" id="nome" name="nome" class="form-input" 
                                       value="<?php echo htmlspecialchars($cliente['nome'] ?? ''); ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="email">E-mail *</label>
                                <input type="email" id="email" name="email" class="form-input" 
                                       value="<?php echo htmlspecialchars($cliente['email'] ?? ''); ?>" 
                                       required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="telefone">Telefone *</label>
                                <input type="text" id="telefone" name="telefone" class="form-input" 
                                       value="<?php echo htmlspecialchars($cliente['telefone'] ?? ''); ?>" 
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="data_nasc">Data de Nascimento</label>
                                <input type="date" id="data_nasc" name="data_nasc" class="form-input" 
                                       value="<?php echo htmlspecialchars($cliente['data_nasc'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label" for="cpf">CPF</label>
                                <input type="text" id="cpf" name="cpf" class="form-input" 
                                       value="<?php echo htmlspecialchars($cliente['cpf'] ?? ''); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label" for="rg">RG</label>
                                <input type="text" id="rg" name="rg" class="form-input" 
                                       value="<?php echo htmlspecialchars($cliente['rg'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="endereco">Endereço</label>
                            <input type="text" id="endereco" name="endereco" class="form-input" 
                                   value="<?php echo htmlspecialchars($cliente['endereco'] ?? ''); ?>">
                        </div>

                        <button type="submit" name="atualizar_perfil" class="btn-atualizar">
                            <i class="fas fa-save"></i> Atualizar Perfil
                        </button>
                    </form>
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

    <script>
        // Máscara para telefone
        document.getElementById('telefone')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 11) {
                value = value.replace(/(\d{2})(\d)/, '($1) $2');
                value = value.replace(/(\d{5})(\d)/, '$1-$2');
                e.target.value = value;
            }
        });

        // Máscara para CPF
        document.getElementById('cpf')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length <= 11) {
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d)/, '$1.$2');
                value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
                e.target.value = value;
            }
        });

        // Auto-fechar mensagens após 5 segundos
        setTimeout(function() {
            const mensagens = document.querySelectorAll('.mensagem');
            mensagens.forEach(function(mensagem) {
                mensagem.style.opacity = '0';
                mensagem.style.transition = 'opacity 0.5s ease';
                setTimeout(function() {
                    mensagem.remove();
                }, 500);
            });
        }, 5000);
    </script>
</body>
</html>