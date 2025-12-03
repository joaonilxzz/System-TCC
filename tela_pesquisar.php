<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Agendamento de Reuniões - ADR</title>

  <link rel="stylesheet" href="../css/tela_pesquisar.css">
  <link rel="stylesheet" href="../css/popuppesquisar.css">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
   <link href="../css/fontawesome/fontawesome-free-7.1.0-web/css/all.min.css" rel="stylesheet">

</head>

<body>
  <div class="container">
    <header class="header">
      <div class="logo">
        <img src="../img/logomenor.png" alt="Logo ADR">
      </div>

      <nav class="nav">
        <a href="telainicial.html" class="nav-link">Início</a>
        <a href="tela_pesquisar.php" class="nav-link active">Procurar</a>
      </nav>

      <div class="btn-entrar" id="btnEntrar">
        <i class="fas fa-right-to-bracket"></i>
        <span class="entrar-text">Entrar</span>
      </div>
    </header>

    <div class="divider"></div>

    <main class="main-content">
      <p class="data">
        <?= strftime('%a, %d de %b de %Y', strtotime('now')) ?>
      </p>

      <div class="busca">
        <input type="search" placeholder="Encontre sua corretora...">
      </div>
      <div class="botoes">
        <button class="btn"><i class="fas fa-user"></i> Nome</button>
        <button class="btn"><i class="fas fa-map-marker-alt"></i> Endereço</button>
      </div>
    </main>

    <!-- ✅ POP-UP 4 (LOGIN) -->
    <div class="overlay" id="overlay4"></div>
    <div class="card" id="card4">
      <span class="fechar" id="fechar4">✖</span>
      <h2>Fazer Login</h2>
      <form class="form-cadastro" action="../php/autentica.php" method="POST">
        <label>Email:</label>
        <input type="email" name="email" placeholder="Digite seu email" required>
        <label>Senha:</label>
        <input type="password" name="senha" placeholder="Digite sua senha" required>
        <button type="submit">Entrar</button>
      </form>
    </div>

    <footer class="footer">
      <p class="copyright">
        Copyright © Todos os direitos estão reservados - João Nilo Rosa & Vinicius Souza
      </p>
    </footer>
  </div>

  <script>
  // ==== Lógica de busca ====
  const inputBusca = document.querySelector('.busca input');
  const botoes = document.querySelectorAll('.botoes .btn');
  let campoAtual = 'nome';

  botoes.forEach(btn => {
    btn.addEventListener('click', () => {
      campoAtual = btn.textContent.toLowerCase().includes('endereco') ? 'endereco' : 'nome';
      buscarCorretoras();
    });
  });

  inputBusca.addEventListener('input', buscarCorretoras);

  function buscarCorretoras() {
    const termo = inputBusca.value.trim();
    if (termo === '') {
      document.querySelector('.resultados')?.remove();
      return;
    }

    fetch(`../php/get_corretora.php?busca=${encodeURIComponent(termo)}&campo=${campoAtual}`)
      .then(res => res.json())
      .then(data => mostrarResultados(data))
      .catch(err => console.error('Erro ao buscar corretoras:', err));
  }

  function mostrarResultados(corretoras) {
    document.querySelector('.resultados')?.remove();

    const div = document.createElement('div');
    div.classList.add('resultados');

    if (!Array.isArray(corretoras) || corretoras.length === 0) {
      div.innerHTML = '<p>Nenhuma corretora encontrada.</p>';
    } else {
      div.innerHTML = corretoras.map(c => `
        <div class="item-corretora">
          <h3>${c.nome ?? ''}</h3>
          <p><strong>Endereço:</strong> ${c.endereco ?? ''}</p>
          <p><strong>Cidade:</strong> ${c.cidade ?? ''}</p>
          <p><strong>Telefone:</strong> ${c.telefone ?? ''}</p>
          <p><strong>E-mail:</strong> ${c.email ?? ''}</p>
          <p><strong>Horário de Atendimento:</strong> ${c.horario_atende ?? ''}</p>
          <small><strong>CNPJ:</strong> ${c.cnpj ?? ''}</small>
          <br>
          <button class="btn-agendar" onclick="agendarReuniao('${encodeURIComponent(c.nome)}')">
            Agendar Reunião
          </button>
        </div>
      `).join('');
    }

    document.querySelector('.main-content').appendChild(div);
  }

  function agendarReuniao(nomeCorretora) {
    window.location.href = `tela_agendar.php`;
  }

  // ==== POPUP LOGIN ====
  const btnEntrar = document.getElementById('btnEntrar');
  const overlay4 = document.getElementById('overlay4');
  const card4 = document.getElementById('card4');
  const fechar4 = document.getElementById('fechar4');

  function abrir(overlay, card) {
    overlay.style.display = 'block';
    setTimeout(() => card.classList.add('show'), 50);
    card.style.display = 'block';
  }

  function fechar(overlay, card) {
    card.classList.remove('show');
    setTimeout(() => {
      overlay.style.display = 'none';
      card.style.display = 'none';
    }, 200);
  }

  btnEntrar.onclick = () => abrir(overlay4, card4);
  fechar4.onclick = () => fechar(overlay4, card4);
  overlay4.onclick = () => fechar(overlay4, card4);
  </script>
</body>
</html>