<?php session_start(); 
// Verificar se há agendamento bem-sucedido 
$mostrar_popup = isset($_GET['agendamento_sucesso']) && $_GET['agendamento_sucesso'] == 1; 

// Limpar a sessão após mostrar o popup para evitar que apareça novamente 
if ($mostrar_popup) { 
    $ultimo_agendamento = $_SESSION['ultimo_agendamento'] ?? null; 
    unset($_SESSION['ultimo_agendamento']); 
} 
?>

<!DOCTYPE html> 
<html lang="pt-BR"> 
<head> 
    <meta charset="UTF-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> 
    <title>Agendamento de Reuniões - ADR</title> 
    <link rel="stylesheet" href="../css/telalogado.css"> 
    <link rel="preconnect" href="https://fonts.googleapis.com"> 
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin> 
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet"> 
    <link href="../css/fontawesome/fontawesome-free-7.1.0-web/css/all.min.css" rel="stylesheet"> 
    <style> 
        /* POPUP STYLES */ 
        .popup-overlay { 
            position: fixed; 
            top: 0; 
            left: 0; 
            width: 100%; 
            height: 100%; 
            background: rgba(0, 0, 0, 0.6); 
            display: none; 
            align-items: center; 
            justify-content: center; 
            z-index: 1000; 
            animation: fadeIn 0.3s ease; 
        } 
        
        .popup-container { 
            background: white; 
            border-radius: 20px; 
            padding: 2rem; 
            max-width: 450px; 
            width: 90%; 
            text-align: center; 
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); 
            animation: slideUp 0.4s ease; 
            border: 1px solid #e5e7eb; 
        } 
        
        .popup-icon { 
            font-size: 4rem; 
            margin-bottom: 1rem; 
        } 
        
        .popup-icon.success { 
            color: #10b981; 
        } 
        
        .popup-content h3 { 
            color: #000000; 
            font-size: 1.5rem; 
            font-weight: 700; 
            margin-bottom: 0.5rem; 
        } 
        
        .popup-content p { 
            color: #6b7280; 
            font-size: 1rem; 
            line-height: 1.5; 
            margin-bottom: 1.5rem; 
        } 
        
        .agendamento-info { 
            background: #f8fafc; 
            border-radius: 12px; 
            padding: 1rem; 
            margin: 1.5rem 0; 
            border-left: 4px solid #3b82f6; 
        } 
        
        .info-item { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
        } 
        
        .info-label { 
            font-weight: 600; 
            color: #374151; 
        } 
        
        .info-value { 
            color: #3b82f6; 
            font-weight: 700; 
            font-size: 1.1rem; 
        } 
        
        .popup-actions { 
            display: flex; 
            flex-direction: column; 
            gap: 0.75rem; 
            margin-top: 1.5rem; 
        } 
        
        .btn-popup-primary { 
            background: #10b981; 
            color: white; 
            border: none; 
            padding: 0.75rem 1.5rem; 
            border-radius: 10px; 
            font-weight: 600; 
            cursor: pointer; 
            transition: background 0.3s ease; 
            font-size: 1rem; 
        } 
        
        .btn-popup-primary:hover { 
            background: #059669; 
        } 
        
        .btn-popup-secondary { 
            background: transparent; 
            color: #6b7280; 
            border: 2px solid #e5e7eb; 
            padding: 0.75rem 1.5rem; 
            border-radius: 10px; 
            font-weight: 600; 
            cursor: pointer; 
            transition: all 0.3s ease; 
            text-decoration: none; 
            font-size: 1rem; 
        } 
        
        .btn-popup-secondary:hover { 
            background: #f8fafc; 
            border-color: #d1d5db; 
        } 
        
        @keyframes fadeIn { 
            from { opacity: 0; } 
            to { opacity: 1; } 
        } 
        
        @keyframes slideUp { 
            from { opacity: 0; transform: translateY(30px); } 
            to { opacity: 1; transform: translateY(0); } 
        } 
        
        /* Mostrar popup quando a classe active estiver presente */ 
        .popup-overlay.active { 
            display: flex; 
        }
        
        /* Estilos para os botões do perfil */
        .perfil-botoes {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .btn-perfil {
            background: #3b82f6;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .btn-perfil:hover {
            background: #2563eb;
        }
        
        .btn-sair {
            background: #ef4444;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s ease;
            font-size: 0.9rem;
        }
        
        .btn-sair:hover {
            background: #dc2626;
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
                <a href="telalogado.php" class="nav-link active">Início</a> 
                <a href="tela_cliente.php" class="nav-link">Procurar</a> 
                <a href="tela_agendamentos.php" class="nav-link">Meus Agendamentos</a>
                <a href="tela_perfil.php" class="nav-link">Editar Perfil</a>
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
            <section class="left-section"> 
                <h1 class="title">AGENDAMENTO DE<br>REUNIÕES</h1> 
                <p class="subtitle">FECHANDO SEGUROS DE FORMA RÁPIDA E PRÁTICA</p> 
                <a href="tela_cliente.php" class="btn-comecar">Procurar</a> 
            </section> 
            <section class="right-section"> 
                <img src="../img/logo.png" alt="Logo ADR Grande" class="logo-grande"> 
                <h2 class="tagline">O SEU SEGURO COMEÇA AQUI</h2> 
            </section> 
        </main> 
        <footer class="footer"> 
            <p class="copyright"> Copyright © Todos os direitos estão reservados - João Nilo Rosa & Vinicius Souza </p> 
        </footer> 
    </div> 

    <!-- POPUP DE SUCESSO --> 
    <div id="popupSucesso" class="popup-overlay <?php echo $mostrar_popup ? 'active' : ''; ?>"> 
        <div class="popup-container"> 
            <div class="popup-icon success"> 
                <i class="fas fa-check-circle"></i> 
            </div> 
            <div class="popup-content"> 
                <h3>Agendamento Concluído!</h3> 
                <p>Seu agendamento foi realizado com sucesso. Em breve você receberá uma confirmação.</p> 
                <?php if (isset($ultimo_agendamento)): ?> 
                <div class="agendamento-info"> 
                    <div class="info-item"> 
                        <span class="info-label">Nº do Agendamento:</span> 
                        <span class="info-value">#<?php echo $ultimo_agendamento; ?></span> 
                    </div> 
                </div> 
                <?php endif; ?> 
            </div> 
            <div class="popup-actions"> 
                <button onclick="fecharPopup()" class="btn-popup-primary">OK, Entendi</button> 
                <a href="tela_agendamentos.php" class="btn-popup-secondary">Ver Meus Agendamentos</a> 
            </div> 
        </div> 
    </div> 

    <script> 
        function fecharPopup() { 
            const popup = document.getElementById('popupSucesso'); 
            popup.classList.remove('active'); 
            // Remover o parâmetro da URL sem recarregar a página 
            if (window.history.replaceState) { 
                const url = new URL(window.location); 
                url.searchParams.delete('agendamento_sucesso'); 
                window.history.replaceState({}, '', url); 
            } 
        } 

        // Fechar popup clicando fora 
        document.getElementById('popupSucesso').addEventListener('click', function(e) { 
            if (e.target === this) { 
                fecharPopup(); 
            } 
        }); 

        // Fechar popup com ESC 
        document.addEventListener('keydown', function(e) { 
            if (e.key === 'Escape') { 
                fecharPopup(); 
            } 
        }); 

        // Auto-fechar após 8 segundos 
        setTimeout(function() { 
            const popup = document.getElementById('popupSucesso'); 
            if (popup.classList.contains('active')) { 
                fecharPopup(); 
            } 
        }, 8000); 

        // Prevenir que o popup apareça novamente ao voltar na página 
        window.addEventListener('pageshow', function(event) { 
            if (event.persisted) { 
                const popup = document.getElementById('popupSucesso'); 
                popup.classList.remove('active'); 
                if (window.history.replaceState) { 
                    const url = new URL(window.location); 
                    url.searchParams.delete('agendamento_sucesso'); 
                    window.history.replaceState({}, '', url); 
                } 
            } 
        }); 
    </script> 
</body> 
</html>