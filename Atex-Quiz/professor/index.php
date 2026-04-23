<?php
session_start();
require '../conexao.php';
require __DIR__ . '/../components/header.php';

/**
 * Autorização: só deixa entrar se:
 *  - existir usuario_id
 *  - e o tipo for professor
 */
if (empty($_SESSION['usuario_id']) || ($_SESSION['tipo'] ?? '') !== 'professor') {
  header('Location: ../login/login.php');
  exit;
}

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Nome que aparece no header / painel
$professor_nome = $_SESSION['usuario_nome'] ?? 'Professor';

/* Métricas rápidas */
$totalDisciplinas = (int)$pdo->query("SELECT COUNT(*) FROM materias")->fetchColumn();
$totalAlunos      = (int)$pdo->query("SELECT COUNT(*) FROM alunos WHERE email <> 'pedro.professor@gmail.com'")->fetchColumn();
$totalVinculos    = (int)$pdo->query("SELECT COUNT(*) FROM aluno_materias")->fetchColumn();

/* últimas disciplinas (5) */
$ultimas = $pdo->query("SELECT id, nome, descricao FROM materias ORDER BY id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

/* ====== DADOS PARA OS MODAIS ====== */
$alunos = $pdo->query("
  SELECT id, nome, email
  FROM alunos
  WHERE email <> 'pedro.professor@gmail.com'
  ORDER BY nome
")->fetchAll(PDO::FETCH_ASSOC);

$vinculosRaw = $pdo->query("
  SELECT a.id   AS aluno_id,
         a.nome AS aluno_nome,
         a.email,
         m.id   AS materia_id,
         m.nome AS materia_nome
  FROM aluno_materias am
  JOIN alunos   a ON a.id = am.aluno_id
  JOIN materias m ON m.id = am.materia_id
  ORDER BY a.nome, m.nome
")->fetchAll(PDO::FETCH_ASSOC);

/* Agrupa vínculos por aluno */
$vinculosPorAluno = [];
foreach ($vinculosRaw as $r) {
  $aid = (int)$r['aluno_id'];
  if (!isset($vinculosPorAluno[$aid])) {
    $vinculosPorAluno[$aid] = [
      'nome'     => $r['aluno_nome'],
      'email'    => $r['email'],
      'materias' => []
    ];
  }
  $vinculosPorAluno[$aid]['materias'][] = [
    'id'   => $r['materia_id'],
    'nome' => $r['materia_nome']
  ];
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Painel do Professor</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/components/header.css" />
<style>
  :root{
    --bg:#f6f7fb; --surface:#ffffff; --text:#0f172a; --muted:#64748b;
    --primary:#3b82f6; --primary-600:#2563eb; --border:#dbe1ea; --border-strong:#b7c5df;
    --shadow:0 16px 40px rgba(2,6,23,.10); --content:1080px;
    --chip-bg:#eef4ff; --card-border:#c9d4e9;
  }
  *{box-sizing:border-box}

  body{
    margin:0;
    font-family:Inter,system-ui,Arial;
    color:var(--text);
    background:#fff;
    min-height:100vh;
  }
  .container{ max-width:var(--content); margin:0 auto; }

  .hero{ text-align:center; margin:8px 0 18px; }
  .hero h1{ margin:0 0 6px; font-size:32px; font-weight:800; }
  .hero p{ margin:0; color:var(--muted); }

  .metrics{
    display:grid; grid-template-columns: repeat(3, 1fr);
    gap:16px; margin:26px 0 30px;
  }
  .metric{
    display:flex; flex-direction:column; justify-content:center; align-items:center; text-align:center;
    min-height:96px; background:#fbfdff; border:2px solid #c9d4e9; border-radius:16px; padding:18px;
    box-shadow:var(--shadow);
    transition:transform .12s, box-shadow .12s, border-color .12s, background .12s;
  }
  .metric:hover{ transform:translateY(-2px); border-color:var(--primary); background:#fff; box-shadow:0 22px 52px rgba(2,6,23,.14); }
  .metric .kpi{ font-size:28px; font-weight:800; color:#1e1b4b; }
  .metric .label{ color:var(--muted); margin-top:4px; font-size:13px; }

  .metric-btn{
    display:block; width:100%; cursor:pointer; appearance:none; -webkit-appearance:none;
    background:transparent; color:inherit; font:inherit; border-radius:16px;
  }
  .metric-btn:focus-visible{ outline:3px solid var(--primary); outline-offset:3px; }

  .actions{
    display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap:18px; margin:4px 0 34px;
  }
  .card{
    position:relative; background:var(--surface); border:2px solid #c9d4e9; border-radius:18px;
    padding:22px 60px 22px 18px; text-decoration:none; color:var(--text);
    display:flex; flex-direction:column; gap:6px; box-shadow:var(--shadow);
    transition:transform .12s, box-shadow .12s, border-color .12s, background .12s;
  }
  .card:hover{ transform:translateY(-4px); border-color:var(--primary); box-shadow:0 22px 52px rgba(2,6,23,.14); background:#fff; }
  .card:focus-visible{ outline:3px solid var(--primary); outline-offset:3px; }
  .card::after{
    content:"→"; position:absolute; right:16px; top:50%; transform:translateY(-50%);
    width:36px; height:36px; border-radius:10px; display:grid; place-items:center; font-weight:800;
    border:1.5px solid var(--primary); color:var(--primary);
  }
  .card:hover::after{ background:var(--primary); color:#fff; }
  .card .kicker{ font-size:11px; letter-spacing:.08em; text-transform:uppercase; color:var(--muted); font-weight:700; }
  .card .title{ font-weight:800; font-size:16px; }
  .card .desc{ font-size:13px; color:var(--muted) }

  .section-title{ margin:10px 0 12px; font-size:18px; font-weight:800; }
  .list{
    background:#fbfdff;
    border:2px solid #c9d4e9;
    border-radius:16px;
    box-shadow:var(--shadow);
  }
  .row{
    display:flex; gap:16px; align-items:center;
    padding:14px 16px; border-bottom:1px solid var(--border);
  }
  .row:last-child{ border-bottom:none }
  .row .name{ font-weight:800; }
  .row .desc{ color:var(--muted); font-size:13px }
  .row .spacer{ flex:1 }
  .link{
    text-decoration:none; font-weight:700; color:var(--primary);
    border:1px solid var(--primary); padding:6px 10px; border-radius:10px;
  }
  .link:hover{ background:var(--primary); color:#fff; }

  @media (max-width: 860px){
    .metrics{ grid-template-columns:1fr; }
  }

  .modal-backdrop{
    position:fixed;
    inset:0;
    background:rgba(15,23,42,.45);
    display:none;
    align-items:center;
    justify-content:center;
    z-index:10; /* bem baixo pra qualquer outro modal ficar por cima */
  }

  .modal{
    width:min(980px, 94vw);
    max-height:88vh;
    overflow:auto;
    background:#fff;
    border:2px solid #c9d4e9;
    border-radius:16px;
    box-shadow:var(--shadow);
    padding:22px 24px;
  }

  .modal header{ display:flex; align-items:center; gap:12px; margin-bottom:14px; }
  .modal h2{ font-size:18px; margin:0; }

  .modal .close{
    margin-left:auto; display:inline-grid; place-items:center; width:36px; height:36px;
    border-radius:10px; border:1.5px solid #fecaca; background:#fee2e2; color:#991b1b; cursor:pointer;
    transition:transform .08s ease, filter .12s ease;
  }
  .modal .close::before{ content:"×"; font-size:18px; font-weight:900; line-height:1; }
  .modal .close:hover{ filter:brightness(.97); }
  .modal .close:active{ transform:scale(.96); }

  .modal .muted{ color:var(--muted); font-size:13px; }

  .alunos-list .row:hover{ background:#fff; }

  .caps-list{
    display:flex;
    flex-direction:column;
    gap:14px;
    padding:4px 2px;
  }

  .capsule{
    border:2px solid #c9d4e9;
    border-radius:16px;
    background:#fbfdff;
    box-shadow:var(--shadow);
    overflow:hidden;
    transition:transform .12s, box-shadow .12s, border-color .12s, background .12s;
  }
  .capsule:hover{
    transform:translateY(-2px);
    border-color:var(--primary);
    background:#fff;
    box-shadow:0 18px 40px rgba(2,6,23,.12);
  }

  .capsule .row-header{
    display:flex;
    align-items:flex-start;
    gap:12px;
    padding:14px 48px 14px 16px;
    cursor:pointer;
    position: relative;
  }
  .capsule .info{
    display:flex;
    flex-direction:column;
    gap:4px;
    min-width:0;
  }

  .capsule .top-line{
    display:flex;
    flex-wrap:wrap;
    gap:6px;
    align-items:baseline;
  }

  .capsule .info .name{
    font-weight:800;
  }

  .capsule .disc-count{
    font-size:13px;
    font-weight:600;
    color:#1e40af;
  }

  .capsule .email{
    color:var(--muted);
    word-break:break-all;
    font-size:13px;
  }

  .capsule .meta{
    display:flex;
    flex-wrap:wrap;
    gap:6px 10px;
    align-items:center;
    font-size:13px;
  }

  .capsule .meta .email{
    color:var(--muted);
    word-break:break-all;
  }

  .capsule .row-header + .row-body{
    border-top:1px dashed var(--border);
  }

  .badge{
    font-size:12px;
    padding:5px 12px;
    border-radius:999px;
    background:var(--chip-bg);
    color:#1e3a8a;
    border:1px solid rgba(30,58,138,.08);
  }

  .capsule .chev{
    position:absolute;
    right:18px;
    top:50%;
    transform:translateY(-50%);
    width:10px;
    height:10px;
    flex-shrink:0;
  }

  .capsule .chev::before{
    content:"";
    position:absolute;
    inset:0;
    border-right:2px solid #1e40af;
    border-bottom:2px solid #1e40af;
    transform:rotate(45deg);
  }

  .capsule.open .chev{
    transform:translateY(-50%) rotate(180deg);
  }

  .row-body{
    max-height:0;
    overflow:hidden;
    opacity:.0;
    transition:max-height .28s ease, opacity .2s ease, padding .2s ease;
    padding:0 16px;
  }
  .capsule.open .row-body{
    max-height:240px;
    opacity:1;
    padding:12px 16px 14px;
    background:linear-gradient(180deg,#ffffff, #fbfdff);
  }

  .chips{ display:flex; flex-wrap:wrap; gap:10px; }
  .chip{
    text-decoration:none;
    font-weight:700;
    font-size:12px;
    color:#1e3a8a;
    background:var(--chip-bg);
    padding:7px 12px;
    border-radius:999px;
    border:1px solid rgba(30,58,138,.08);
    display:inline-block;
  }
  .chip:hover{ background:#e6efff; }

  /* botão ícone (lixeira) */
  .icon-btn{
    border:none;
    background:transparent;
    cursor:pointer;
    padding:6px;
    border-radius:999px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    transition:background .12s ease, transform .05s ease, box-shadow .12s ease;
  }

  .icon-btn svg{
    width:16px;
    height:16px;
    display:block;
  }

  .icon-btn-danger{
    color:#b91c1c;
  }

  .icon-btn-danger:hover{
    background:#fee2e2;
    box-shadow:0 0 0 1px rgba(248,113,113,.5);
    transform:translateY(-1px);
  }

  .icon-btn-danger:active{
    transform:scale(.96);
  }

  /* Responsivo extra para mobile */
  @media (max-width: 600px){
    .modal{
      width:100vw;
      max-height:100vh;
      border-radius:0;
      border-left:none;
      border-right:none;
    }

    .capsule .row-header{
      flex-direction:column;
      align-items:flex-start;
    }

    .capsule .meta{
      flex-direction:column;
      align-items:flex-start;
    }
  }
#chat-btn {
    position: fixed;
    bottom: 20px;
    right: 20px;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: white;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    justify-content: center;
    align-items: center;
    cursor: pointer;
    z-index: 9999;
    font-size: 24px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    transition: transform .2s;
}
#chat-btn:hover { transform: scale(1.1); }

#chat-box {
    position: fixed;
    bottom: 90px;
    right: 20px;

    width: 420px;          /* tamanho padrão desktop */
    height: 520px;

    max-width: 95vw;       /* nunca passa da tela */
    max-height: 80vh;

    background: #fff;
    border-radius: 16px;
    display: none;
    flex-direction: column;
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    overflow: hidden;
    z-index: 9999;
}

@media (max-width: 768px) {
    #chat-box {
        width: 95%;
        height: 80%;
        right: 10px;
        bottom: 80px;
    }
}

@keyframes fadeIn {
    from {opacity:0; transform: translateY(10px);}
    to {opacity:1; transform: translateY(0);}
}

#chat-header {
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: white;
    padding: 16px 18px;
    font-size: 16px;
    font-weight: 600;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

#chat-close {
    cursor: pointer;
    font-size: 18px;
}

#chat-messages {
    flex: 1;
    padding: 16px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

/* scrollbar */
#chat-messages::-webkit-scrollbar {
    width: 6px;
}
#chat-messages::-webkit-scrollbar-thumb {
    background: #ccc;
    border-radius: 4px;
}

/* mensagens */
.msg {
    padding: 12px 14px;
    border-radius: 14px;
    max-width: 75%;
    font-size: 15px;
    line-height: 1.5;
}

.msg.user {
    background: #4f46e5;
    color: white;
    align-self: flex-end;
}

.msg.bot {
    background: #f1f5f9;
    color: #111;
    align-self: flex-start;
}

/* digitando */
.typing {
    font-size: 12px;
    color: #666;
    font-style: italic;
}

/* input */
#chat-input-area {
    display: flex;
    align-items: center;
    padding: 12px;
    border-top: 1px solid #eee;
    background: #fafafa;
    gap: 8px;
}

#chat-input {
    flex: 1;
    padding: 16px;
    border-radius: 13px;
    border: 1px solid #ddd;
    font-size: 15px;
    
    /* ADIÇÕES PARA CORRIGIR O ALINHAMENTO */
    margin: 0; /* Remove qualquer margem invisível padrão do navegador */
    box-sizing: border-box; /* Garante que o padding não "estufe" o input de forma imprevisível */
    outline: none; /* Remove aquela borda dupla externa (halo) que o navegador coloca quando clicado */
}
#chat-input:focus {
    border-color: #7c3aed;
}

#chat-input-area button {
    width: 48px;
    height: 48px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: #4f46e5;
    border: none;
    color: white;

    border-radius: 50%;
    cursor: pointer;

    padding: 0;
    margin: 0;
}

@media (max-width: 768px) {
    #chat-box {
        width: 95%;
        height: 80%;
        right: 10px;
        bottom: 80px;
    }
}

</style>
</head>
<body>
  <?php
  app_header([
    'home' => '/professor/index.php',
    'logo' => '../Imagens/SimpatiaBranco.png',
    'logout' => '/logout.php',
  ]);
  ?>

  <div class="container">
    <div class="hero">
      <h1>Painel do Professor</h1>
      <p>Gerencie suas disciplinas, alunos e associações num só lugar.</p>
    </div>

    <section class="metrics" aria-label="Métricas rápidas">
      <a class="metric" href="/professor/Disciplina/visualizar_disciplinas.php" style="text-decoration:none">
        <div class="kpi"><?= $totalDisciplinas ?></div><div class="label">Disciplinas</div>
      </a>
      <button class="metric metric-btn" type="button" data-open="#modal-alunos">
        <div class="kpi" id="kpi-alunos"><?= $totalAlunos ?></div><div class="label">Alunos</div>
      </button>
      <button class="metric metric-btn" type="button" data-open="#modal-vinculos">
        <div class="kpi"><?= $totalVinculos ?></div><div class="label">Vínculos aluno ↔ disciplina</div>
      </button>
    </section>

    <section class="actions" aria-label="Atalhos">
      <a class="card" href="/professor/Disciplina/cadastrar_disciplina.php" aria-label="Cadastrar uma nova disciplina">
        <div class="kicker">Cadastro</div><div class="title">Cadastrar Disciplina</div>
        <div class="desc">Crie uma nova deisciplina para seus alunos.</div>
      </a>
      <a class="card" href="/professor/Disciplina/visualizar_disciplinas.php" aria-label="Visualizar e gerenciar disciplinas">
        <div class="kicker">Gerenciamento</div><div class="title">Visualizar Disciplinas</div>
        <div class="desc">Gerencie, associe alunos e edite detalhes.</div>
      </a>
    </section>

    <section aria-label="Últimas disciplinas">
      <div class="section-title">Últimas disciplinas cadastradas</div>
      <div class="list">
        <?php if (empty($ultimas)): ?>
          <div class="row"><span class="muted">Nenhuma disciplina cadastrada ainda.</span></div>
        <?php else: foreach ($ultimas as $d): ?>
          <div class="row">
            <div class="name"><?= e($d['nome']) ?></div>
            <div class="desc"><?= e($d['descricao']) ?></div>
            <div class="spacer"></div>
            <a class="link" href="/professor/Disciplina/detalhes_disciplina.php?id=<?= $d['id'] ?>">Abrir</a>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </section>
  </div>

  <!-- MODAL: ALUNOS -->
  <div class="modal-backdrop" id="modal-alunos" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="ttl-alunos">
      <header>
        <h2 id="ttl-alunos">Alunos cadastrados (<?= count($alunos) ?>)</h2>
        <button class="close" data-close aria-label="Fechar"></button>
      </header>

      <div class="list alunos-list">
        <?php if (empty($alunos)): ?>
          <div class="row"><span class="muted">Nenhum aluno cadastrado.</span></div>
        <?php else: foreach ($alunos as $al): ?>
          <div class="row" data-row-aluno-id="<?= (int)$al['id'] ?>">
            <div class="name"><?= e($al['nome']) ?></div>
            <div class="muted"><?= e($al['email']) ?></div>
            <div class="spacer"></div>

            <!-- botão de lixeira -->
            <button
              type="button"
              class="icon-btn icon-btn-danger"
              title="Excluir aluno"
              data-delete-aluno
              data-id="<?= (int)$al['id'] ?>"
              data-nome="<?= e($al['nome']) ?>"
            >
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M9 3h6a1 1 0 0 1 .96.73L16.5 5H19a1 1 0 1 1 0 2h-1v11a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V7H5a1 1 0 0 1 0-2h2.5l.54-1.27A1 1 0 0 1 9 3Zm1 6a1 1 0 0 0-1 1v7a1 1 0 1 0 2 0v-7a1 1 0 0 0-1-1Zm4 0a1 1 0 0 0-1 1v7a1 1 0 1 0 2 0v-7a1 1 0 0 0-1-1Z"/>
              </svg>
            </button>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>

  <!-- MODAL: VÍNCULOS (CÁPSULAS) -->
  <div class="modal-backdrop" id="modal-vinculos" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="ttl-vinculos">
      <header>
        <h2 id="ttl-vinculos">Vínculos aluno ↔ disciplina</h2>
        <button class="close" data-close aria-label="Fechar"></button>
      </header>

      <?php if (empty($vinculosPorAluno)): ?>
        <div class="muted">Nenhum vínculo encontrado.</div>
      <?php else: ?>
        <div class="caps-list">
          <?php foreach ($vinculosPorAluno as $alunoId => $info): ?>
            <div class="capsule acc">
              <div class="row-header" data-acc>
                <div class="info">
                  <div class="top-line">
                    <span class="name"><?= e($info['nome']) ?></span>
                    <span class="disc-count">— <?= count($info['materias']) ?> disciplina(s)</span>
                  </div>
                  <div class="email muted"><?= e($info['email']) ?></div>
                </div>
                <span class="chev" aria-hidden="true"></span>
              </div>

              <div class="row-body">
                <div class="chips">
                  <?php foreach ($info['materias'] as $mat): ?>
                    <a class="chip" href="/professor/Disciplina/detalhes_disciplina.php?id=<?= (int)$mat['id'] ?>">
                      <?= e($mat['nome']) ?>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <script>
    // Abrir modal
    document.querySelectorAll('[data-open]').forEach(btn=>{
      btn.addEventListener('click', ()=>{
        const el = document.querySelector(btn.getAttribute('data-open'));
        if (el){
          el.style.display = 'flex';
          el.setAttribute('aria-hidden','false');
        }
      });
    });

    // Fechar modal (botão ou clique fora)
    document.querySelectorAll('.modal-backdrop').forEach(back=>{
      back.addEventListener('click', (e)=>{
        if (e.target === back){
          back.style.display = 'none';
          back.setAttribute('aria-hidden','true');
        }
      });
      back.querySelectorAll('[data-close]').forEach(c=>{
        c.addEventListener('click', ()=>{
          back.style.display = 'none';
          back.setAttribute('aria-hidden','true');
        });
      });
    });

    // Toggle das cápsulas no modal de vínculos (cabeçalho abre/fecha)
    document.addEventListener('click', (e)=>{
      const header = e.target.closest('#modal-vinculos .row-header');
      if (!header) return;
      header.closest('.capsule').classList.toggle('open');
    });

    // Exclusão de aluno via botão de lixeira usando o mesmo modal bonitinho da disciplina
    document.addEventListener('click', async function(e){
      const btn = e.target.closest('[data-delete-aluno]');
      if (!btn) return;

      const id   = btn.getAttribute('data-id');
      const nome = btn.getAttribute('data-nome') || 'o aluno';
      if (!id) return;

      // Se Modal.confirm existir, usa o modal personalizado
      if (typeof Modal !== 'undefined' && Modal.confirm) {
        const ok = await Modal.confirm({
          title: 'Apagar aluno',
          message: `Deseja realmente apagar o aluno ${nome}?`,
          okText: 'Apagar',
          cancelText: 'Cancelar',
          danger: true
        });
        if (!ok) return;

        Modal.loading({ title:'Apagando…', message:'Aguarde um instante' });
      } else {
        // fallback pro confirm padrão
        const ok = window.confirm(`Tem certeza que deseja excluir o aluno ${nome}? Esta ação não poderá ser desfeita.`);
        if (!ok) return;
      }

      fetch('Aluno/excluir_aluno.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
        },
        body: 'id=' + encodeURIComponent(id)
      })
      .then(r => r.json())
      .then(data => {
        if (data.sucesso) {
          // remove a linha da lista
          const row = document.querySelector(`.alunos-list .row[data-row-aluno-id="${id}"]`);
          if (row) row.remove();

          // atualiza contador no título "Alunos cadastrados (N)"
          const ttl = document.getElementById('ttl-alunos');
          if (ttl) {
            const match = ttl.textContent.match(/\((\d+)\)/);
            if (match) {
              const atual = parseInt(match[1], 10);
              const novo  = Math.max(atual - 1, 0);
              ttl.textContent = `Alunos cadastrados (${novo})`;
            }
          }

          // atualiza métrica do topo
          const kpiAlunos = document.getElementById('kpi-alunos');
          if (kpiAlunos) {
            const atual = parseInt(kpiAlunos.textContent, 10);
            if (!Number.isNaN(atual)) {
              const novo = Math.max(atual - 1, 0);
              kpiAlunos.textContent = novo;
            }
          }

          if (typeof Modal !== 'undefined' && Modal.success) {
            Modal.success({
              message: data.mensagem || 'Aluno excluído com sucesso.',
              autocloseMs: 1100
            });
          } else {
            alert(data.mensagem || 'Aluno excluído com sucesso.');
          }
        } else {
          const msg = data.mensagem || 'Erro ao excluir aluno.';
          if (typeof Modal !== 'undefined' && Modal.error) {
            Modal.error({ message: msg });
          } else {
            alert(msg);
          }
        }
      })
      .catch(err => {
        const msg = err?.message || 'Erro de comunicação com o servidor.';
        if (typeof Modal !== 'undefined' && Modal.error) {
          Modal.error({ message: msg });
        } else {
          alert(msg);
        }
      });
    });
      // ===== CHAT =====

function toggleChat() {
    const box = document.getElementById("chat-box");
    box.style.display = box.style.display === "flex" ? "none" : "flex";
}

function enviarPergunta() {
    const input = document.getElementById("chat-input");
    const pergunta = input.value.trim();
    if (!pergunta) return;

    const chat = document.getElementById("chat-messages");

    chat.innerHTML += `<div class="msg user">${pergunta}</div>`;
    input.value = "";

    fetch("../chat.php", { // ⚠️ professor usa ../
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: "pergunta=" + encodeURIComponent(pergunta) + "&tipo=professor"
    })
    .then(r => r.text())
    .then(res => {
        chat.innerHTML += `<div class="msg bot">${res}</div>`;
        chat.scrollTop = chat.scrollHeight;
    });
}

// ENTER
document.addEventListener("DOMContentLoaded", () => {
    document.getElementById("chat-input").addEventListener("keypress", function(e) {
        if (e.key === "Enter") {
            e.preventDefault();
            enviarPergunta();
        }
    });
});

// VOZ
function startVoice() {
    const recognition = new (window.SpeechRecognition || window.webkitSpeechRecognition)();

    recognition.lang = "pt-BR";
    recognition.start();

    recognition.onresult = function(event) {
        const texto = event.results[0][0].transcript;
        document.getElementById("chat-input").value = texto;
        enviarPergunta();
    };
}              
    
  </script>

  <?php include_once __DIR__ . '/../assets/modal.php'; ?>

  <!-- BOTÃO -->
<div id="chat-btn" onclick="toggleChat()">💬</div>

<!-- CHAT -->
<div id="chat-box">
    <div id="chat-header">
        Assistente do Professor
        <span id="chat-close" onclick="toggleChat()">✕</span>
    </div>

    <div id="chat-messages"></div>

    <div id="chat-input-area">
        <button onclick="startVoice()">🎤</button>
        <input type="text" id="chat-input" placeholder="Como posso te ajudar?">
        <button onclick="enviarPergunta()">➤</button>
    </div>
</div>
</body>
</html>
