<?php
session_start();
require '../../conexao.php';
require __DIR__ . '/../../components/header.php';

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$aluno_nome = $_SESSION['aluno_nome'] ?? 'Professor';

$stmt = $pdo->query("SELECT id, nome, descricao FROM materias ORDER BY nome ASC");
$disciplinas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Visualizar Disciplinas</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/components/header.css" />
<style>
  :root{
    --bg:#f6f7fb; --surface:#fcfdff; --text:#0f172a; --muted:#64748b;
    --primary:#3b82f6; --danger:#ef4444;
    --shadow:0 12px 34px rgba(2,6,23,.08);
  }
  *{box-sizing:border-box}
  body{
    margin:0; font-family:Inter,system-ui,Arial; color:var(--text); background:var(--bg);
    min-height:100vh;
    display:flex; flex-direction:column; align-items:center;
  }

  /* CONTEÚDO */
  h1{ margin:6px 0 26px; font-size:30px; font-weight:800; text-align:center; }

  .lista{ width:100%; max-width:880px; display:flex; flex-direction:column; gap:18px; }
  .card{
    position:relative; background:var(--surface);
    border:3px solid #e6edf7; border-radius:18px;
    padding:18px 56px 18px 20px; box-shadow:var(--shadow);
    transition:transform .12s ease, border-color .12s ease, background .12s ease;
    cursor:pointer;
  }
  .card:hover{ transform:translateY(-3px); border-color:#3b82f6; background:#fff; }
  .title{ margin:0 0 6px; font-size:18px; font-weight:800 }
  .desc{ margin:0; color:var(--muted); font-size:14px; line-height:1.45 }

  /* botão lixeira */
  .trash{ position:absolute; right:10px; top:25px; }
  .icon-btn{
    display:inline-flex; align-items:center; justify-content:center;
    width:36px; height:36px; border-radius:10px; border:none; background:transparent; cursor:pointer;
    transition:background .15s, transform .05s;
  }
  .icon-btn svg{ width:18px; height:18px; fill:var(--danger); }
  .icon-btn:hover{ background:#fee2e2 }
  .icon-btn:active{ transform:scale(.96) }

  .voltar{ margin-top:22px; color:#3b82f6; text-decoration:none; font-weight:700 }
</style>
</head>
<body>

  <?php
  app_header([
    'home' => '/professor/index.php',
    'logo' => '../../Imagens/SimpatiaBranco.png',
    'logout' => '/logout.php',
  ]);
  ?>

  <h1>Visualizar Disciplinas</h1>

  <div class="lista" id="listaDisciplinas">
    <?php foreach ($disciplinas as $d): ?>
      <div class="card" data-open-id="<?= (int)$d['id'] ?>">
        <h2 class="title"><?= htmlspecialchars($d['nome']) ?></h2>
        <p class="desc"><?= htmlspecialchars($d['descricao']) ?></p>

        <div class="trash">
          <button type="button"
                  class="icon-btn btn-delete"
                  data-id="<?= (int)$d['id'] ?>"
                  aria-label="Apagar disciplina">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M9 3h6a1 1 0 0 1 1 1v1h4a1 1 0 1 1 0 2h-1.1l-1.2 12.1A3 3 0 0 1 14.7 23H9.3a3 3 0 0 1-2.97-2.89L5.1 7H4a1 1 0 1 1 0-2h4V4a1 1 0 0 1 1-1Zm1 2h4V5h-4V5Zm-2.9 2l1.17 11.5A1.5 1.5 0 0 0 9.3 20h5.4a1.5 1.5 0 0 0 1.43-1.5L17.3 7H7.1ZM10 9a1 1 0 0 1 1 1v6a1 1 0 1 1-2 0v-6a1 1 0 0 1 1-1Zm4 0a1 1 0 0 1 1 1v6a1 1 0 1 1-2 0v-6a1 1 0 0 1 1-1Z"/>
            </svg>
          </button>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <a href="../index.php" class="voltar">← Voltar</a>

  <?php include_once __DIR__ . '/../../assets/modal.php'; ?>

<script>
// abrir card ao clicar fora do lixo
document.querySelectorAll('.card').forEach(card=>{
  card.addEventListener('click', () => {
    const id = card.dataset.openId;
    window.location.href = 'detalhes_disciplina.php?id=' + id;
  });
});

// impedir propagação e excluir
document.querySelectorAll('.btn-delete').forEach(btn=>{
  btn.addEventListener('click', (ev)=>{
    ev.stopPropagation();
    excluirDisciplina(btn.dataset.id);
  });
});

async function excluirDisciplina(id){
  if (typeof Modal === 'undefined' || !Modal.confirm) {
    if (!window.confirm('Deseja realmente apagar esta disciplina?')) return;
  } else {
    const ok = await Modal.confirm({
      title: 'Apagar disciplina',
      message: 'Deseja realmente apagar esta disciplina?',
      okText: 'Apagar',
      cancelText: 'Cancelar',
      danger: true
    });
    if (!ok) return;
    Modal.loading({ title:'Apagando…', message:'Aguarde um instante' });
  }

  try{
    const resp = await fetch('excluir_disciplina.php', {
      method:'POST',
      headers:{ 'Content-Type':'application/x-www-form-urlencoded' },
      body: 'id=' + encodeURIComponent(id)
    });
    const data = await resp.json();

    if (resp.ok && data.sucesso){
      if (typeof Modal !== 'undefined') {
        Modal.success({ message:'Excluída com sucesso!', autocloseMs:1100 });
        setTimeout(()=> location.reload(), 1100);
      } else {
        alert('Excluída com sucesso'); location.reload();
      }
    } else {
      const msg = data?.mensagem || 'Erro ao excluir.';
      if (typeof Modal !== 'undefined') Modal.error({ message: msg });
      else alert(msg);
    }
  }catch(err){
    const msg = err?.message || 'Falha de conexão.';
    if (typeof Modal !== 'undefined') Modal.error({ message: msg });
    else alert(msg);
  }
}
</script>
</body>
</html>
