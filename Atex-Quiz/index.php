<?php
session_start();
require 'conexao.php';
require __DIR__ . '/components/header.php';

/* ===== Verifica login e tipo de usuário ===== */
$tipo = $_SESSION['tipo'] ?? null;
$usuario_id = $_SESSION['usuario_id'] ?? null;

// Ninguém logado → vai pro login
if (!$usuario_id || !$tipo) {
  header('Location: /login/login.php');
  exit;
}

// Se for professor, manda pro painel do professor
if ($tipo !== 'aluno') {
  header('Location: /professor/index.php');
  exit;
}

// A partir daqui, sabemos que é ALUNO
$aluno_id = $usuario_id;

/* ===== Busca matérias do aluno ===== */
$stmt = $pdo->prepare("
  SELECT m.id, m.nome 
  FROM materias m
  INNER JOIN aluno_materias am ON m.id = am.materia_id
  WHERE am.aluno_id = ?
  ORDER BY m.nome
");
$stmt->execute([$aluno_id]);
$materias = $stmt->fetchAll(PDO::FETCH_ASSOC);

$mensagem = '';
if (!$materias) {
  $stmt = $pdo->query("SELECT id, nome FROM materias ORDER BY nome");
  $materias = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $mensagem = $materias
    ? "Nenhuma matéria vinculada ao seu usuário ainda. Mostrando todas as matérias disponíveis."
    : "Nenhuma matéria cadastrada no sistema.";
}

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Quiz com IA</title>

  <link rel="stylesheet" href="style.css" />
  <link rel="stylesheet" href="/components/header.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">

  <style>
    /* ===== Botão "Ver Estatísticas" + layout desktop ===== */
    .actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      margin-top: 20px;
    }
    .btn-stats {
      display: inline-flex;
      height: 45px;
      padding: 15px 24px;
      justify-content: center;
      align-items: center;
      border-radius: 8px;
      border: 1px solid #370199;
      background: linear-gradient(180deg, #370199 0%, #370199 100%);
      color: #DBE9FC;
      font-family: 'Inter', sans-serif;
      font-size: 16px;
      font-weight: 500;
      text-decoration: none;
      transition: all .3s ease;
    }
    .btn-stats:hover {
      opacity: .9;
      transform: translateY(-2px);
    }

    /* =========================
       MOBILE: hero + formulário
       ========================= */
    @media (max-width: 900px) {

  /* hero mais compacto, com frase + rapaz + logo */
  .quiz-header {
    padding: 0 0 8px;
  }

  .quiz-header .header-elements {
    position: relative;
    max-width: 380px;
    margin: 0 auto;
    min-height: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
  }

  .quiz-header img {
    height: auto;
  }

  /* frase em cima, centralizada */
  .quiz-header .frase {
    position: static !important;
    width: 55%;
    max-width: 260px;
    margin: 110px 210px 0 50px;
  }

  /* tira o fundo azul largo, pra não “empurrar” nada */
  .quiz-header .quiz-fundo {
    display: none !important;
  }

  /* rapaz centralizado e um pouco menor, inteiro na tela */
  .quiz-header .quiz-homem {
    display: block;
    width: 55%;
    max-width: 220px;
    margin: 2px 45px 10px;
  }

  /* logo redonda no cantinho superior direito do hero */
  .quiz-header .quiz-bola {
    position: absolute !important;
    right: 12px;
    top: 6px;
    width: 58px;
  }

  /* form mais colado no hero */
  .container {
    margin-top: 4px;
    padding: 18px 16px 24px;
  }

  /* labels e inputs ocupando toda a largura */
  .container form label {
    font-size: 0.9rem;
  }

  .container select,
  .container input[type="number"],
  .container input[type="text"] {
    width: 100%;
  }

  /* botões um embaixo do outro e 100% */
  .actions {
    flex-direction: column;
    align-items: stretch;
    gap: 10px;
  }

  .actions #btn-gerar,
  .actions .btn-stats {
    width: 100%;
  }
}

  </style>
</head>

<body>
  <?php
  app_header([
    'home' => '/index.php',              // home do ALUNO
    'logo' => '/Imagens/SimpatiaBranco.png',
    'logout' => '/logout.php',
  ]);
  ?>

  <div class="quiz-header">
    <div class="header-elements">
      <img src="Imagens/frase.png" alt="frase" class="frase" />
      <img src="Imagens/LogoBolaUnifenas.png" alt="Logo Bola" class="quiz-bola" />
      <img src="Imagens/homem.png" alt="homem sorrindo" class="quiz-homem" />
      <img src="Imagens/FundoAzul.png" alt="Fundo" class="quiz-fundo" />
    </div>
  </div>

  <div class="container">
    <?php if (!empty($mensagem)): ?>
      <div class="info"><?= e($mensagem) ?></div>
    <?php endif; ?>

    <form action="gerar.php" method="POST" id="form-quiz" novalidate>
      <!-- MATÉRIA (envia ID e NOME) -->
      <label for="materia">Escolha a matéria:</label>
      <select id="materia" name="materia_id" required>
        <?php foreach($materias as $m): ?>
          <option value="<?= (int)$m['id'] ?>">
            <?= e($m['nome']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <!-- o gerar.php ainda usa "tema" como nome da disciplina -->
      <input type="hidden" name="tema" id="tema-hidden">

      <div class="row" style="margin-top: 20px;">
        <label for="quantidade">Quantidade de questões:</label>
        <input
          class="w-qs"
          type="number"
          id="quantidade"
          name="quantidade"
          placeholder="1 a 20"
          min="1"
          max="20"
          step="1"
          inputmode="numeric"
          required
        />
      </div>
      <div id="erro-quantidade" class="err"></div>

      <div class="actions">
        <button type="submit" id="btn-gerar">Gerar Questões</button>
        <a href="Dash/dash.php" class="btn-stats">Ver Estatísticas</a>
      </div>
    </form>
  </div>

  <script>
    (function () {
      const form = document.getElementById("form-quiz");
      const btn  = document.getElementById("btn-gerar");
      const qtd  = document.getElementById("quantidade");
      const err  = document.getElementById("erro-quantidade");
      const selMateria = document.getElementById("materia");
      const temaHidden = document.getElementById("tema-hidden");

      function showError(msg) {
        err.textContent = msg;
        err.style.display = "block";
        qtd.setAttribute("aria-invalid", "true");
        qtd.focus();
      }
      function clearError() {
        err.textContent = "";
        err.style.display = "none";
        qtd.removeAttribute("aria-invalid");
      }

      qtd.addEventListener("input", clearError);

      form.addEventListener("submit", (e) => {
        clearError();
        const raw = (qtd.value || "").trim();
        const n = Number(raw);
        if (raw === "" || !Number.isInteger(n) || n < 1 || n > 20) {
          e.preventDefault();
          showError("Informe um número inteiro entre 1 e 20.");
          return;
        }

        // preenche o "tema" com o nome textual da matéria selecionada
        if (selMateria && temaHidden) {
          const opt = selMateria.options[selMateria.selectedIndex];
          temaHidden.value = opt ? opt.textContent.trim() : "";
        }

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span>Gerando questões...';
      });
    })();
  </script>
  <!-- CHAT -->
  <div id="chat-btn" onclick="toggleChat()">💬</div>

<div id="chat-box">
    <div id="chat-header">
        Assistente Simpat.IA
        <span id="chat-close" onclick="toggleChat()">✕</span>
    </div>

    <!-- 🔥 FALTAVA ISSO -->
    <div id="chat-messages"></div>

    <div id="chat-input-area">
        <button onclick="startVoice()">🎤</button>
        <input type="text" id="chat-input" placeholder="Como posso te ajudar ?">
        <button onclick="enviarPergunta()">➤</button>
    </div>
</div>
   <script>
function toggleChat() {
    const box = document.getElementById("chat-box");
    box.style.display = box.style.display === "flex" ? "none" : "flex";
}

function startVoice() {
    const recognition = new (window.SpeechRecognition || window.webkitSpeechRecognition)();

    recognition.lang = "pt-BR";
    recognition.start();

    recognition.onresult = function(event) {
        const texto = event.results[0][0].transcript;
        document.getElementById("chat-input").value = texto;

        enviarPergunta();
    };

    recognition.onerror = function(e) {
        console.log("Erro voz:", e);
    };
}

document.getElementById("chat-input").addEventListener("keypress", function(e) {
    if (e.key === "Enter") {
        e.preventDefault();
        enviarPergunta();
    }
});

function enviarPergunta() {
    const input = document.getElementById("chat-input");
    const pergunta = input.value.trim();
    if (!pergunta) return;

    const chat = document.getElementById("chat-messages");

    chat.innerHTML += `<div class="msg user">${pergunta}</div>`;
    input.value = "";

    const typing = document.createElement("div");
    typing.className = "typing";
    typing.innerText = "Digitando...";
    chat.appendChild(typing);

    fetch("chat.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: "pergunta=" + encodeURIComponent(pergunta)
    })
    .then(r => r.text())
    .then(res => {
        typing.remove();
        chat.innerHTML += `<div class="msg bot">${res}</div>`;
        chat.scrollTop = chat.scrollHeight;
    });
}
</script>



</body>
</html>
