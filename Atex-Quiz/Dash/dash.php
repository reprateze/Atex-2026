<?php
session_start();
require_once __DIR__ . '/../conexao.php';
require __DIR__ . '/../components/header.php';

if (
    empty($_SESSION['usuario_id']) ||
    ($_SESSION['tipo'] ?? '') !== 'aluno'
) {
    header('Location: /Login/login.php');
    exit;
}

$aluno_id   = (int)($_SESSION['aluno_id']   ?? $_SESSION['usuario_id']);
$aluno_nome =        $_SESSION['aluno_nome'] ?? ($_SESSION['usuario_nome'] ?? 'Aluno');

/* ===== Matérias do aluno ===== */
$stmt = $pdo->prepare("
    SELECT m.id, m.nome, m.descricao
    FROM materias m
    JOIN aluno_materias am ON am.materia_id = m.id
    WHERE am.aluno_id = ?
    ORDER BY m.nome
");
$stmt->execute([$aluno_id]);
$materias = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ===== Tentativas (AGORA LENDO NIVEL/NIVEL_ROTULO) ===== */
$stmt = $pdo->prepare("
    SELECT 
        t.id,
        t.materia_id,
        m.nome AS materia,
        t.tema,
        t.acertos,
        t.total_questoes,
        t.data_registro AS data_tentativa,
        t.expires_at,
        t.nivel,
        t.nivel_rotulo
    FROM tentativas t
    LEFT JOIN materias m ON t.materia_id = m.id
    WHERE t.aluno_id = ?
    ORDER BY t.data_registro ASC
");
$stmt->execute([$aluno_id]);
$tentativas = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ===== Monta histórico ===== */
$historico = [];
foreach ($tentativas as $t) {
    $total    = (int)($t['total_questoes'] ?? 0);
    $acertos  = (int)($t['acertos'] ?? 0);
    $erros    = max(0, $total - $acertos);
    $percent  = $total > 0 ? round(($acertos / $total) * 100, 1) : 0;

    try {
        $dt         = new DateTime($t['data_tentativa']);
        $dataFormat = $dt->format('d/m/Y H:i');
    } catch (Exception $e) {
        $dataFormat = $t['data_tentativa'] ?? date('d/m/Y H:i');
    }

    // rótulo do BD tem prioridade; se vier vazio, usa o cálculo antigo por %.
    $dificuldadeBD = isset($t['nivel_rotulo']) ? trim((string)$t['nivel_rotulo']) : '';
    $dificuldade   = $dificuldadeBD !== ''
        ? $dificuldadeBD                           // Fundamental / Médio / Superior
        : (($percent >= 80) ? 'Fácil' : (($percent >= 50) ? 'Médio' : 'Difícil')); // fallback

    // CONTROLE DE EXPIRAÇÃO
    $expiresRaw = isset($t['expires_at']) ? trim((string)$t['expires_at']) : '';
    $expiresFmt = null;
    $valido     = false;

    // Se não tiver data ou for 0000-00-00, considera como "sem vencimento" (sempre válido)
    if ($expiresRaw === '' || $expiresRaw === '0000-00-00 00:00:00') {
        $valido = true;
    } else {
        try {
            $expiresDT = new DateTime($expiresRaw);
            $now       = new DateTime('now', $expiresDT->getTimezone());

            // se ainda não passou da data de expiração → válido
            $valido    = ($expiresDT >= $now);
            $expiresFmt = $expiresDT->format('d/m/Y H:i');
        } catch (Exception $e) {
            // se der erro na data, marca como expirado
            $valido = false;
        }
    }

    $historico[] = [
        'id'           => (int)$t['id'],
        'materia_id'   => (int)$t['materia_id'],
        'materia'      => $t['materia'] ?? '—',
        'tema'         => $t['tema'] ?? 'Quiz',
        'data'         => $dataFormat,
        'total'        => $total,
        'acertos'      => $acertos,
        'erros'        => $erros,
        'percentual'   => $percent,
        'dificuldade'  => $dificuldade,
        'nivel'        => $t['nivel'] ?? null,
        'nivel_rotulo' => $t['nivel_rotulo'] ?? null,
        'expires_at'   => $expiresFmt,   // formatado para mostrar no HTML
        'valido'       => $valido,       // TRUE se pode ver novamente
    ];

}

if (empty($historico)) {
    $historico = [
        ['tema'=>'Matemática','data'=>'10/10/2025 10:00','total'=>10,'acertos'=>7,'erros'=>3,'percentual'=>70,'dificuldade'=>'Médio','materia'=>'Matemática','materia_id'=>1,'id'=>1,'expires_at'=>null,'valido'=>false],
        ['tema'=>'História','data'=>'11/10/2025 10:00','total'=>10,'acertos'=>9,'erros'=>1,'percentual'=>90,'dificuldade'=>'Fácil','materia'=>'História','materia_id'=>2,'id'=>2,'expires_at'=>null,'valido'=>false],
    ];
}

$temas = array_values(array_unique(array_map(fn($h)=>$h['tema'], $historico)));
$materias_do_aluno = $materias;

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Dashboard | Quiz Simpat.IA</title>

<link rel="stylesheet" href="/Dash/dashboard-style.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/components/header.css" />
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

  <?php
  app_header([
    'home' => '/index.php',
    'logo' => '../Imagens/SimpatiaBranco.png',
    'logout' => '/logout.php',
  ]);
  ?>

<main class="dashboard-main-content">
  <section class="dashboard-hero">
    <div class="hero-title">
      <h1>Dashboard de Desempenho</h1>
      <p>Analise seus resultados e acompanhe sua evolução.</p>
    </div>

<div style="display:flex;gap:12px;align-items:center">
  <div class="filter-container">
    <label for="materiaFiltro">Matéria:</label>
    <select id="materiaFiltro">
      <option value="all">Todas as matérias</option>
      <?php foreach($materias_do_aluno as $m): ?>
        <option value="<?= (int)$m['id'] ?>"><?= e($m['nome']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

  </section>

  <div class="charts-grid">
    <div class="chart-card">
      <h2>Aproveitamento por Quiz (todos)</h2>
      <div class="chart-container"><canvas id="graficoTodosQuizzes"></canvas></div>
    </div>

    <div class="chart-card">
      <h2>Evolução Geral</h2>
      <div class="chart-container"><canvas id="graficoEvolucao"></canvas></div>
    </div>

    <div class="chart-card">
      <h2>Acertos vs Erros</h2>
      <div class="chart-container"><canvas id="graficoAcertosErros"></canvas></div>
    </div>

    <div class="chart-card">
      <h2>Média por Tema</h2>
      <div class="chart-container"><canvas id="graficoMediaTema"></canvas></div>
    </div>

    <div class="chart-card">
      <h2>Erros por Tema</h2>
      <div class="chart-container"><canvas id="graficoErrosTema"></canvas></div>
    </div>

    <div class="chart-card">
      <h2>Desempenho por Dificuldade</h2>
      <div class="chart-container"><canvas id="graficoDificuldade"></canvas></div>
    </div>
  </div>

  <section class="table-section">
    <h2>Histórico Detalhado</h2>
    <table>
      <thead>
        <tr>
          <th>#</th><th>Matéria</th><th>Tema</th><th>Data</th>
          <th>Total</th><th>Acertos</th><th>Erros</th>
          <!-- pequena “chegadinha” pro lado -->
          <th style="padding-left: 12px;">Aproveitamento</th>
          <th>Revisão</th>
        </tr>
      </thead>
      <tbody id="historicoTableBody">
        <?php foreach($historico as $i=>$h): ?>
        <tr data-materia-id="<?= e($h['materia_id']??'') ?>" data-tema="<?= e($h['tema']) ?>">
            <td><?= $i+1 ?></td>
            <td><?= e($h['materia']??'—') ?></td>
            <td><?= e($h['tema']) ?></td>
            <td><?= e($h['data']) ?></td>
            <td><?= e($h['total']) ?></td>
            <td><?= e($h['acertos']) ?></td>
            <td><?= e($h['erros']) ?></td>
            <?php
              $p = (float)$h['percentual'];
              if ($p < 40) {
                  $clsAprov = 'aprove-red';
              } elseif ($p < 60) {
                  $clsAprov = 'aprove-yellow';
              } else {
                  $clsAprov = 'aprove-green';
              }
            ?>
            <td style="padding-left: 12px;">
                <span class="<?= $clsAprov ?>"><?= e($p) ?>%</span>
            </td>
            <td class="review-cell">
                <?php if (!empty($h['valido'])): ?>
                    <a class="review-btn" href="rever.php?tid=<?= (int)$h['id'] ?>">Ver novamente</a>
                    <?php if (!empty($h['expires_at'])): ?>
                    <span class="review-meta">expira em <?= e($h['expires_at']) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="review-meta review-meta--expired">
                    <?php if (!empty($h['expires_at'])): ?>
                        expirado em <?= e($h['expires_at']) ?>
                    <?php else: ?>
                        expirado
                    <?php endif; ?>
                    </span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>

  <div style="margin-top:18px">
    <a href="/index.php" class="btn">Iniciar Novo Quiz</a>
  </div>
</main>

<style>
.badge{display:inline-block;padding:.15rem .5rem;border-radius:999px;font-size:.8rem;font-weight:600}
.badge-green{background:#e8f7ec;color:#1b7a2a}
.badge-amber{background:#fff4e0;color:#8a5a00}
.badge-red{background:#fdeaea;color:#a31212}

/* cores do aproveitamento */
.aprove-red {
    color: #c70000;
    font-weight: 600;
}
.aprove-yellow {
    color: #d18b00;
    font-weight: 600;
}
.aprove-green {
    color: #0f8d2c;
    font-weight: 600;
}
/* Scroll do histórico em telas menores */
@media (max-width: 768px) {
  .table-section {
    overflow-x: auto;      /* habilita arrastar pro lado */
  }

  .table-section table {
    min-width: 900px;      /* garante espaço pra todas as colunas */
  }
}

@media (max-width: 600px) {
  .chart-card {
    padding: 10px 10px 8px;   /* menos padding embaixo */
  }

  .chart-card .chart-container {
    height: 170px;           /* deixa o gráfico mais baixo */
  }
}

.review-cell {
  white-space: nowrap;        /* evita quebra bizarra de linha na data */
}

.review-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.45rem 0.95rem;
  border-radius: 999px;
  background: #4f46e5;
  color: #ffffff;
  font-size: 0.85rem;
  font-weight: 600;
  text-decoration: none;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
  border: none;
}

.review-btn:hover {
  background: #4338ca;
}

.review-meta {
  display: block;
  margin-top: 0.25rem;
  font-size: 0.75rem;
  color: #6b7280;
}

.review-meta--expired {
  color: #b91c1c;
  font-weight: 500;
}

/* Em telas menores a gente encosta um pouco mais e reduz tudo */
@media (max-width: 600px) {
  .review-cell {
    text-align: right;
    padding-right: 8px;
  }

  .review-btn {
    padding: 0.35rem 0.8rem;
    font-size: 0.8rem;
  }

  .review-meta {
    font-size: 0.72rem;
  }
}

</style>

<script>
  window.historico = <?= json_encode($historico, JSON_UNESCAPED_UNICODE) ?>;
</script>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const H = Array.isArray(window.historico) ? window.historico : [];

  const elMateria = document.getElementById('materiaFiltro');

  const pct = (a,t)=> t>0 ? +(((+a)/(+t))*100).toFixed(1) : 0;

  const filtra = () => H.filter(r =>
    (elMateria?.value === 'all' || String(r.materia_id) === String(elMateria?.value))
  );

  const ctxTodos = document.getElementById('graficoTodosQuizzes').getContext('2d');
  const ctxEvol  = document.getElementById('graficoEvolucao').getContext('2d');
  const ctxAE    = document.getElementById('graficoAcertosErros').getContext('2d');
  const ctxMedia = document.getElementById('graficoMediaTema').getContext('2d');
  const ctxErros = document.getElementById('graficoErrosTema').getContext('2d');
  const ctxDif   = document.getElementById('graficoDificuldade').getContext('2d');

  // helper: transforma "12/11/2025 19:45" em ["12/11/2025", "19:45"]
const formatLabel = (r) => {
  const d = r.data || '';
  const [dia, hora] = d.split(' ');
  const largura = window.innerWidth || document.documentElement.clientWidth;

  // Em telas pequenas, só a hora
  if (largura <= 600) {
    return hora || dia;
  }

  // Em telas maiores, data + hora em duas linhas
  return hora ? [dia, hora] : [dia];
};


const chTodos = new Chart(ctxTodos, {
  type:'bar',
  data:{ labels:[], datasets:[{ label:'Aproveitamento (%)', data:[] }] },
  options:{
    responsive:true,
    plugins: {
      tooltip: {
        callbacks: {
          // título do tooltip = data completa (ex.: 12/11/2025 19:37)
          title: function(items) {
            const idx = items[0].dataIndex;
            const full = (window.labelsTodosFull || [])[idx];
            return full || items[0].label; // fallback
          }
        }
      }
    },
    scales:{
      x: { 
        ticks:{
          autoSkip:false,
          maxRotation:0,
          minRotation:0,
          padding:6
        }
      },
      y: { min:0, max:100 }
    }
  }
});

const chEvol = new Chart(ctxEvol, {
  type:'line',
  data:{
    labels:[],
    datasets:[{ label:'Aproveitamento (%)', data:[], tension:.25 }]
  },
  options:{
    responsive:true,
    layout:{
      padding:{ top: 10, bottom: 10 }
    },
    scales:{
      y:{
        min: 0,
        suggestedMax: 100,   // alvo
        grace: '10%',        // folguinha extra acima do maior valor
        ticks:{ stepSize: 10 }
      }
    }
  }
});


  const chAE = new Chart(ctxAE, {
    type:'bar',
    data:{ labels:[], datasets:[
      { label:'Acertos', data:[] },
      { label:'Erros',   data:[] }
    ]},
    options:{
      responsive:true,
      scales:{
        x: { ticks:{ autoSkip:false, maxRotation:0, minRotation:0 } },
        y: { beginAtZero:true }
      }
    }
  });

  const chMedia = new Chart(ctxMedia, {
    type:'bar',
    data:{ labels:[], datasets:[{ label:'Média por Tema (%)', data:[] }] },
    options:{ responsive:true, scales:{ y:{ min:0, max:100 } } }
  });

  const corErrosAE =
    Array.isArray(chAE.data.datasets[1].backgroundColor)
      ? chAE.data.datasets[1].backgroundColor[0]
      : (chAE.data.datasets[1].backgroundColor || '#ff6384');

    const chErrosTema = new Chart(ctxErros, {
        type: 'bar',
        data: { labels: [], datasets: [{ label: 'Erros (Qtde)', data: [], backgroundColor: corErrosAE }] },
        options: { responsive: true, scales: { y: { beginAtZero: true } } }
    });

    const chDificuldade = new Chart(ctxDif, {
        type:'bar',
        data:{ labels:['Fácil (≥80%)','Médio (50–79%)','Difícil (<50%)'],
        datasets:[{ label:'Média por Dificuldade (%)', data:[0,0,0] }] },
        options:{ responsive:true, scales:{ y:{ min:0, max:100 } } }
    });

    function atualizar() {
        const dados = filtra();

        // define quantos pontos mostrar conforme a largura da tela
        const largura = window.innerWidth || document.documentElement.clientWidth;
        const maxPontos = (largura <= 600) ? 5 : 7;   // <= 600px: 5 pontos, senão 7

        const dadosUltimos = dados.slice(-maxPontos);

        window.labelsTodosFull = dadosUltimos.map(r => r.data || '');


        // 1) Aproveitamento por Quiz
        chTodos.data.labels = dadosUltimos.map(r => formatLabel(r));
        chTodos.data.datasets[0].data = dadosUltimos.map(r => pct(+r.acertos||0, +r.total||0));
        chTodos.update();

        // 2) Evolução Geral
        chEvol.data.labels = dadosUltimos.map(r => formatLabel(r));
        chEvol.data.datasets[0].data = dadosUltimos.map(r => pct(+r.acertos||0, +r.total||0));
        chEvol.update();

        // 3) Acertos vs Erros
        chAE.data.labels = dadosUltimos.map(r => formatLabel(r));
        chAE.data.datasets[0].data = dadosUltimos.map(r => +r.acertos||0);
        chAE.data.datasets[1].data = dadosUltimos.map(r => Math.max(0,(+r.total||0)-(+r.acertos||0)));
        chAE.update();

        // 🔸 Demais gráficos ainda usam TODOS os dados filtrados
        const byTema = {};
        dados.forEach(r=>{
        const k = r.tema || '—';
        if (!byTema[k]) byTema[k] = {a:0,t:0,e:0};
        byTema[k].a += +r.acertos||0;
        byTema[k].t += +r.total||0;
        byTema[k].e += Math.max(0,(+r.total||0)-(+r.acertos||0));
        });
        const temasLabels = Object.keys(byTema);
        chMedia.data.labels = temasLabels;
        chMedia.data.datasets[0].data = temasLabels.map(k => pct(byTema[k].a, byTema[k].t));
        chMedia.update();

        chErrosTema.data.labels = temasLabels;
        chErrosTema.data.datasets[0].data = temasLabels.map(k => byTema[k].e);
        chErrosTema.update();

        let buckets = { facil:{a:0,t:0 }, medio:{a:0,t:0 }, dificil:{a:0,t:0 } };
        dados.forEach(r=>{
        const p = pct(+r.acertos||0, +r.total||0);
        const key = (p>=80) ? 'facil' : (p>=50 ? 'medio' : 'dificil');
        buckets[key].a += +r.acertos||0;
        buckets[key].t += +r.total||0;
        });
        chDificuldade.data.datasets[0].data = [
        pct(buckets.facil.a,  buckets.facil.t),
        pct(buckets.medio.a,  buckets.medio.t),
        pct(buckets.dificil.a,buckets.dificil.t)
        ];
        chDificuldade.update();
    }

  document.getElementById('materiaFiltro')?.addEventListener('change', atualizar);

  atualizar();
});
</script>

</body>
</html>
