<?php
session_start();
require_once __DIR__ . '/conexao.php';

/* ===============================
   1) Coleta e correção de respostas
   =============================== */
$respostas = $_POST['resposta'] ?? [];
$corretas  = $_POST['correta']  ?? [];
$total     = count($corretas);
$acertos   = 0;

foreach ($corretas as $i => $certa) {
    if (isset($respostas[$i]) && (int)$respostas[$i] === (int)$certa) {
        $acertos++;
    }
}
$erros      = $total - $acertos;
$percentual = $total > 0 ? round(($acertos / $total) * 100, 1) : 0;

/* ===============================
   2) Contexto do quiz/usuário/nível
   =============================== */
$quiz       = $_SESSION['quiz'] ?? [];
$tema_atual = $_POST['tema'] ?? ($_SESSION['tema'] ?? 'Quiz');

// nível vindo do gerar.php (hidden) com fallbacks da sessão
$nivelEscolhido = $_POST['nivel_escolhido'] ?? ($_SESSION['nivel_escolhido'] ?? 'medio');
$nivelRotulo    = $_POST['nivel_rotulo']    ?? ($_SESSION['nivel_rotulo']    ?? 'Médio');

// saneamento do nível
$nivelEscolhido = strtolower(trim((string)$nivelEscolhido));
$permitidos = ['fundamental','medio','superior'];
if (!in_array($nivelEscolhido, $permitidos, true)) {
    $nivelEscolhido = 'medio';
}
$rotulos = ['fundamental'=>'Fundamental','medio'=>'Médio','superior'=>'Superior'];
$nivelRotulo = $rotulos[$nivelEscolhido] ?? 'Médio';

// ids
// 🔹 agora pega materia_id também da sessão (caso venha de gerar.php)
$materia_id = isset($_POST['materia_id'])
    ? (int)$_POST['materia_id']
    : (int)($_SESSION['materia_id'] ?? 0);

// 🔹 aluno_id com fallback para usuario_id (caso só ele exista)
$aluno_id = (int)($_SESSION['aluno_id'] ?? ($_SESSION['usuario_id'] ?? 0));

/* se não veio materia_id, tenta mapear pelo nome do tema */
if ($materia_id <= 0 && !empty($tema_atual)) {
    try {
        $stmtBusca = $pdo->prepare("SELECT id FROM materias WHERE nome = ? LIMIT 1");
        $stmtBusca->execute([$tema_atual]);
        $found = $stmtBusca->fetch(PDO::FETCH_ASSOC);
        if ($found && !empty($found['id'])) {
            $materia_id = (int)$found['id'];
        }
    } catch (PDOException $e) {
        error_log("Falha ao mapear materia_id pelo tema: " . $e->getMessage());
    }
}

/* Limpa quiz da sessão e guarda respostas (compat) */
unset($_SESSION['quiz']);
$_SESSION['respostas_usuario'] = $respostas;

/* ===============================
   3) Histórico em sessão (inclui nível)
   =============================== */
if (!isset($_SESSION['historico'])) {
    $_SESSION['historico'] = [];
}
$_SESSION['historico'][] = [
    'tema'        => $tema_atual,
    'total'       => $total,
    'acertos'     => $acertos,
    'erros'       => $erros,
    'percentual'  => $percentual,
    'nivel'       => $nivelEscolhido,    // fundamental|medio|superior
    'nivel_label' => $nivelRotulo,       // Fundamental / Médio / Superior
    'data'        => date('d/m/Y H:i')
];

/* ===============================
   4) Salvamento no BD (tentativas + questões)
      com validade de 7 dias — agora sempre com nivel/nivel_rotulo
   =============================== */

// 🔹 agora só exigimos aluno_id > 0.
//    Se materia_id não existir, salvamos como NULL mesmo.
if ($aluno_id > 0) {
    try {
        $materiaParam = $materia_id > 0 ? $materia_id : null;

        $stmt = $pdo->prepare("
            INSERT INTO tentativas (
                aluno_id, materia_id, tema, acertos, total_questoes, data_registro, expires_at,
                nivel, nivel_rotulo
            ) VALUES (?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY), ?, ?)
        ");
        $stmt->execute([
            $aluno_id,
            $materiaParam,
            $tema_atual,
            $acertos,
            $total,
            $nivelEscolhido,
            $nivelRotulo
        ]);

        $tentativa_id = (int)$pdo->lastInsertId();

        // salva o detalhamento das questões
        if ($tentativa_id && $quiz && is_array($quiz)) {
            $stmtQ = $pdo->prepare("
                INSERT INTO questoes (
                    tentativa_id, pergunta, alternativas, correta, selecionada, justificativa_correta, justificativas_alternativas
                ) VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($quiz as $i => $q) {
                $pergunta = $q['pergunta'] ?? "Pergunta " . ($i + 1);
                $alts     = $q['alternativas'] ?? [];
                $idxCor   = isset($corretas[$i])  ? (int)$corretas[$i]  : null;
                $idxSel   = isset($respostas[$i]) ? (int)$respostas[$i] : null;

                $justCor  = $q['justificativa_correta'] ?? null;
                $justAlt  = (isset($q['justificativas_alternativas']) && is_array($q['justificativas_alternativas']))
                          ? $q['justificativas_alternativas'] : null;

                $stmtQ->execute([
                    $tentativa_id,
                    $pergunta,
                    json_encode($alts, JSON_UNESCAPED_UNICODE),
                    $idxCor,
                    $idxSel,
                    $justCor,
                    $justAlt ? json_encode($justAlt, JSON_UNESCAPED_UNICODE) : null
                ]);
            }
        }
    } catch (PDOException $e) {
        error_log("Erro ao salvar resultado em tentativas/questoes: " . $e->getMessage());
    }
} else {
    // Log para diagnosticar quando faltar aluno_id
    error_log("Tentativa NÃO salva: aluno_id={$aluno_id}, materia_id={$materia_id}, tema={$tema_atual}");
}

/* Helper HTML seguro */
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Resultado - Quiz Simpat.IA</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<style>
  body{
    font-family:'Inter',sans-serif;
    background:#f4f4f9;
    color:#333;
    margin:0;
  }
  .top-bar{
    position:fixed;
    top:0;left:0;
    width:100%;
    height:70px;
    background:#006FFF;
    z-index:1000;
    box-shadow:0 2px 4px rgba(0,0,0,.1);
    display:flex;
    align-items:center;
    gap:12px;
    padding:0 20px;
  }
  .top-bar .quiz-logo{height:42px;width:auto;display:block}
  .logout-form{margin-left:auto}
  .logout-btn{
    height:40px;
    padding:0 16px;
    border-radius:8px;
    border:1px solid rgba(255,255,255,.6);
    background:transparent;
    color:#fff;
    font-weight:600;
    cursor:pointer;
    margin-right:36px
  }
  .logout-btn:hover{background:rgba(255,255,255,.15)}
  .container{
    max-width:1000px;
    margin:110px auto 24px auto;
    background:#fff;
    padding:24px;
    border-radius:10px;
    box-shadow:0 2px 12px rgba(0,0,0,.08)
  }
  h2{margin:0 0 10px}
  .resumo{margin:0 0 24px}
  .meta{margin:6px 0 18px;font-size:.95rem;color:#555}
  .badge{
    display:inline-block;
    padding:3px 10px;
    border-radius:999px;
    background:#eef3ff;
    color:#214a9c;
    font-weight:600;
    margin-left:6px
  }
  .questao{
    border:1px solid #eee;
    border-radius:10px;
    margin:18px 0;
    overflow:hidden
  }
  .q-header{
    padding:10px 14px;
    font-weight:600
  }
  .q-header.errada{
    background:#fde7e7;
    color:#a40000;
    border-bottom:1px solid #f8cccc
  }
  .q-header.certa{
    background:#e8f6e8;
    color:#166b1a;
    border-bottom:1px solid #cfe9cf
  }
  .q-body{padding:14px}
  .pergunta{
    margin:0 0 8px;
    font-weight:600
  }
  .alt{
    padding:10px 12px;
    border-radius:8px;
    margin:6px 0;
    border:1px solid #eee;
    display:flex;
    gap:10px;
    align-items:flex-start
  }
  .alt.correta{border-color:#4caf50;background:#f2fbf2}
  .alt.marcada.errada{border-color:#e53935;background:#fff6f6}
  .chip{
    font-size:.78rem;
    padding:2px 8px;
    border-radius:999px;
    background:#eee
  }
  .chip.marcada{background:#2196f3;color:#fff}
  .chip.correta{background:#4caf50;color:#fff}
  .just{font-size:.92rem;color:#555;margin-top:6px}
  .rodape{margin-top:20px;text-align:center}
  .rodape a button{
    background:#007bff;
    color:#fff;
    border:0;
    border-radius:6px;
    padding:10px 14px;
    cursor:pointer;
    margin:6px
  }
  .rodape a button:hover{background:#0561c4}

  /* ====== RESPONSIVO (TABLET / CELULAR) ====== */
  @media (max-width: 768px){
    .top-bar{
      height:60px;
      padding:0 12px;
    }
    .logout-btn{
      margin-right:8px;
      padding:0 10px;
      font-size:.85rem;
    }
    .container{
      margin:80px 12px 18px;
      padding:18px 14px;
    }
    .questao{
      margin:14px 0;
    }
  }

  @media (max-width: 600px){
    body{
      background:#f4f4f9;
    }
    .top-bar .quiz-logo{
      height:34px;
    }
    .container{
      margin:78px 10px 18px;
      padding:16px 12px 20px;
      border-radius:8px;
    }
    h2{
      font-size:1.2rem;
    }
    .meta{
      font-size:0.85rem;
      margin-bottom:12px;
    }
    .resumo{
      font-size:0.95rem;
      margin-bottom:18px;
    }
    .questao{
      margin:12px 0;
      border-radius:8px;
    }
    .q-body{
      padding:10px 10px 12px;
    }
    .pergunta{
      font-size:0.98rem;
      line-height:1.35;
    }
    .alt{
      padding:9px 9px;
      font-size:0.9rem;
      /* empilha o conteúdo pra não ficar esguelhado */
      flex-direction:row;
    }
    .alt > div:first-child{
      margin-top:2px;
    }
    .alt .chip.marcada,
    .alt .chip.correta{
      margin-left:4px;
      margin-top:0;
    }
    .just{
      font-size:0.85rem;
    }
    .rodape a button{
      display:block;
      width:100%;
      max-width:260px;
      margin:8px auto;
    }
  }
</style>
</head>
<body>

<!-- TOP BAR -->
<div class="top-bar">
  <img src="Imagens/SimpatiaBranco.png" alt="Quiz Simpat.IA" class="quiz-logo" />
  <form action="logout.php" method="post" class="logout-form">
    <button type="submit" class="logout-btn">Sair</button>
  </form>
</div>

<div class="container">
  <h2>Resultado</h2>

  <p class="meta">
    Tema: <strong><?= e($tema_atual) ?></strong>
    <span class="badge"><?= e($nivelRotulo) ?></span>
  </p>

  <p class="resumo">Você acertou <strong><?= $acertos ?></strong> de <strong><?= $total ?></strong> questões (<strong><?= $percentual ?>%</strong> de aproveitamento).</p>

  <?php if (!empty($quiz) && is_array($quiz)): ?>
    <?php foreach ($quiz as $i => $q):
        $pergunta = $q['pergunta'] ?? "Pergunta ".($i+1);
        $alts     = $q['alternativas'] ?? [];
        $idxCor   = (int)($corretas[$i] ?? -1);
        $idxMarc  = isset($respostas[$i]) ? (int)$respostas[$i] : null;
        $justCor  = $q['justificativa_correta'] ?? null;
        $justAlt  = isset($q['justificativas_alternativas']) && is_array($q['justificativas_alternativas'])
                    ? $q['justificativas_alternativas'] : [];
        $acertou  = ($idxMarc !== null && $idxMarc === $idxCor);
    ?>
      <div class="questao">
        <div class="q-header <?= $acertou ? 'certa' : 'errada' ?>">
          <?= $acertou ? 'Você acertou!' : 'Resposta incorreta.' ?>
        </div>
        <div class="q-body">
          <p class="pergunta"><?= ($i+1) ?>. <?= e($pergunta) ?></p>
          <?php foreach ($alts as $idx => $alt):
              $isCor   = ($idx === $idxCor);
              $isMarc  = ($idxMarc !== null && $idx === $idxMarc);
              $classes = [];
              if ($isCor)  $classes[]='correta';
              if ($isMarc && !$isCor) $classes[]='marcada errada';
          ?>
            <div class="alt <?= implode(' ', $classes) ?>">
              <div><span class="chip"><?= chr(65+$idx) ?></span></div>
              <div style="flex:1">
                <div><?= e($alt) ?>
                  <?php if ($isMarc): ?><span class="chip marcada">sua escolha</span><?php endif; ?>
                  <?php if ($isCor):  ?><span class="chip correta">correta</span><?php endif; ?>
                </div>
                <?php
                  $just = $justAlt[$idx] ?? ($isCor ? $justCor : null);
                  if ($just):
                ?>
                  <div class="just"><?= e($just) ?></div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
          <?php if (!$acertou && $justCor): ?>
            <div class="just" style="margin-top:8px">
              <span class="chip correta">Por que a resposta está errada</span>
              <div style="margin-top:6px"><?= e($justCor) ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  <?php else: ?>
    <p><em>Não foi possível exibir a revisão das questões.</em></p>
  <?php endif; ?>

  <div class="rodape">
    <a href="index.php"><button>Novo Quiz</button></a>
    <a href="Dash/dash.php"><button>Ver Estatísticas</button></a>
  </div>
</div>
</body>
</html>
