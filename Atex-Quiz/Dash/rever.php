<?php
session_start();
require_once __DIR__ . '/../conexao.php';
require __DIR__ . '/../components/header.php';

/* ==== LOGIN / TIPO ==== */
$usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
$tipo       = $_SESSION['tipo'] ?? null;

if ($usuario_id <= 0) {
    header('Location: /Login/login.php');
    exit;
}

/* ==== PEGAR ID DA TENTATIVA ==== */
$tid = (int)($_GET['tid'] ?? 0);
if ($tid <= 0) {
    die('Tentativa inválida');
}

/* ==== CHECA SE A TENTATIVA É DO ALUNO LOGADO ==== */
$stmt = $pdo->prepare("
    SELECT aluno_id, tema, expires_at
    FROM tentativas
    WHERE id = ?
    LIMIT 1
");
$stmt->execute([$tid]);
$t = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$t || (int)$t['aluno_id'] !== $usuario_id) {
    die('Não autorizado');
}

/* ==== CARREGA QUESTÕES DA TENTATIVA ==== */
$stmtQ = $pdo->prepare("
  SELECT pergunta, alternativas, correta, selecionada,
         justificativa_correta, justificativas_alternativas
  FROM questoes
  WHERE tentativa_id = ?
  ORDER BY id ASC
");
$stmtQ->execute([$tid]);
$qs = $stmtQ->fetchAll(PDO::FETCH_ASSOC);

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Revisão do Quiz</title>

  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/components/header.css" />

  <style>
    :root { --azul:#006FFF; }

    body{
      font-family:'Inter',sans-serif;
      background:#f3f4f6;
      margin:0;
      color:#111827;
    }

    .page{
      padding: 0 20px 24px;
    }

    .wrapper{
      max-width:900px;
      margin:0 auto;
      background:#e5e7eb;
      border-radius:18px;
      padding:22px 22px 26px;
      box-shadow:0 10px 25px rgba(0,0,0,.06);
    }

    .wrapper h2{
      margin:0 0 18px;
    }

    /* CARD DA QUESTÃO */
    .q{
      position:relative;
      border:1px solid #d1d5db;
      border-radius:16px;
      padding:20px 18px 18px;
      margin:24px 0;
      background:#ffffff;
      box-shadow:0 10px 20px rgba(15,23,42,.06);
    }

    /* barrinha azul no topo do card */
    .q::before{
      content:"";
      position:absolute;
      left:0;
      right:0;
      top:0;
      height:4px;
      border-radius:16px 16px 0 0;
      background:linear-gradient(90deg, #4f46e5, #3b82f6);
    }

    .q > div:first-child{
      margin-top:8px; /* pra não colar na barrinha */
      font-weight:600;
      margin-bottom:8px;
    }

    /* ALTERNATIVAS – DESKTOP: texto + badges NA MESMA LINHA */
    .alt{
      border:1px solid #e5e7eb;
      border-radius:10px;
      padding:10px 14px;
      margin:10px 0;
      background:#f9fafb;
    }

    .alt.correta{
      background:#f1fdf3;
      border-color:#34d399;
    }

    .alt.errada{
      background:#fff5f5;
      border-color:#ef4444;
    }

    .alt-main{
      display:flex;
      align-items:center;
      gap:8px;
      flex-wrap:wrap;
    }

    .alt-text{
      flex:0 1 auto;
    }

    .alt-badges{
      display:flex;
      flex-wrap:wrap;
      gap:4px;
    }

    .badge{
      font-size:.75rem;
      padding:2px 8px;
      border-radius:999px;
      background:#e5e7eb;
      white-space:nowrap;
    }

    .badge.ok{
      background:#34d399;
      color:#fff;
    }

    .badge.sel{
      background:#6366f1;
      color:#fff;
    }

    .just{
      color:#6b7280;
      margin-top:6px;
      font-size:.925rem;
    }

    .btn{
      display:inline-block;
      background:#4f46e5;
      color:#fff;
      text-decoration:none;
      padding:10px 14px;
      border-radius:8px;
    }

    /* ===== ESTILO ESPECIAL PARA CELULAR (badges EMBAIXO do texto) ===== */
    @media (max-width: 600px) {

      .wrapper{
        padding:14px;
        border-radius:14px;
        background:#f3f4f6;
        box-shadow:none;
      }

      .q{
        padding:18px 14px 16px;
        margin:22px 0;
        border-radius:16px;
        border:1px solid #e5e7eb;
        background:#fff;
        box-shadow:0 2px 6px rgba(0,0,0,0.06);
      }

      .q > div:first-child{
        font-size:1rem;
        margin-bottom:14px;
        line-height:1.45;
      }

      .alt{
        padding:14px;
        margin:12px 0;
        border-radius:12px;
        font-size:0.97rem;
        line-height:1.45;
        border-width:1px;
        background:#f9fafb;
      }

      .alt.correta{
        background:#e8fbe8;
        border-color:#34d399;
      }

      .alt.errada{
        background:#ffecec;
        border-color:#ef4444;
      }

      .alt-main{
        display:flex;
        align-items:flex-start;
        gap:4px;          /* menos espaço entre texto e badges */
        flex-wrap:wrap;
      }

      .alt-badges{
        margin-top:6px;        /* badges abaixo do texto */
      }

      .badge{
        font-size:0.72rem;
        padding:4px 8px;
      }

      .just{
        font-size:0.9rem;
        margin-top:10px;
        line-height:1.35;
      }

      .btn{
        width:100%;
        display:block;
        text-align:center;
        margin-top:26px;
        padding:14px;
        font-size:1rem;
      }

      body{
        overflow-y:auto;
        -webkit-overflow-scrolling:touch;
      }
    }
  </style>
</head>
<body>

  <?php
  app_header([
    'home' => '../index.php',
    'logo' => '../Imagens/SimpatiaBranco.png',
    'logout' => '/logout.php',
    'user' => $_SESSION['usuario_nome'] ?? 'Aluno',
  ]);
  ?>

<div class="page">
  <div class="wrapper">
    <h2>Revisão — <?= e($t['tema'] ?? 'Quiz') ?></h2>

    <?php foreach ($qs as $i=>$q):
      $alts  = json_decode($q['alternativas'] ?? '[]', true) ?: [];
      $sel   = is_null($q['selecionada']) ? null : (int)$q['selecionada'];
      $cor   = is_null($q['correta']) ? null : (int)$q['correta'];
      $justC = $q['justificativa_correta'] ?? null;
      $justA = json_decode($q['justificativas_alternativas'] ?? '[]', true) ?: [];
    ?>
      <div class="q">
        <div><?= ($i+1) ?>. <?= e($q['pergunta']) ?></div>
        <?php foreach ($alts as $idx=>$txt):
          $classes = '';
          if ($idx === $cor) $classes .= ' correta';
          if (!is_null($sel) && $idx === $sel && $idx !== $cor) $classes .= ' errada';
        ?>
          <div class="alt<?= $classes ?>">
            <div class="alt-main">
              <span class="alt-text"><?= e($txt) ?></span>

              <?php if ($idx === $cor || (!is_null($sel) && $idx === $sel)): ?>
                <span class="alt-badges">
                  <?php if ($idx === $cor): ?>
                    <span class="badge ok">correta</span>
                  <?php endif; ?>
                  <?php if (!is_null($sel) && $idx === $sel): ?>
                    <span class="badge sel">sua escolha</span>
                  <?php endif; ?>
                </span>
              <?php endif; ?>
            </div>

            <?php
              $j = $justA[$idx] ?? ($idx === $cor ? $justC : null);
              if ($j): ?>
                <div class="just"><?= e($j) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <div style="text-align:center;margin-top:14px">
      <a href="/Dash/dash.php" class="btn">Voltar ao Dashboard</a>
    </div>
  </div>
</div>
</body>
</html>
