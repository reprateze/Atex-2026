<?php
require __DIR__ . '/../../components/header.php';

session_start();
if (empty($_SESSION['usuario_id']) || ($_SESSION['tipo'] ?? '') !== 'professor') {
  header('Location: ../login/login.php');
  exit;
}
function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
$aluno_nome = $_SESSION['aluno_nome'] ?? 'Professor';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cadastrar Disciplina</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/components/header.css" />
<style>
  :root{
    --bg:#f6f7fb; --surface:#ffffff; --text:#0f172a; --muted:#64748b;
    --primary:#3b82f6; --primary-200:#93c5fd; --primary-600:#2563eb;
    --border:#e5e7eb; --shadow:0 16px 40px rgba(2,6,23,.10);
    --content: 720px;
  }
  *{ box-sizing:border-box }

  /* LAYOUT */
  body{
    margin:0; font-family:Inter,system-ui,Arial;
    color:var(--text); background:#fff; min-height:100vh;
    padding:96px 16px 60px;
    display:flex; justify-content:center;
  }
  .wrap{
    width:100%; max-width:var(--content);
    display:flex; flex-direction:column; align-items:center;
  }
  h1{ margin:6px 0 22px; font-size:34px; font-weight:800; text-align:center; }

  /* CARD DO FORM */
  form.card{
    width:100%; background:var(--surface);
    border:1px solid var(--border); border-radius:16px;
    padding:22px; box-shadow:var(--shadow);
    display:flex; flex-direction:column; gap:14px;
  }
  .field{ display:flex; flex-direction:column; gap:8px; }
  label{ font-weight:800; font-size:14px; color:#1f2937; }

  /* inputs, textarea e SELECT com o mesmo estilo */
  input, textarea, select{
    font:inherit; font-size:16px;
    padding:12px; border-radius:10px;
    border:1.5px solid var(--primary-200); background:#fff;
    transition:border-color .18s, box-shadow .18s;
  }
  input:focus, textarea:focus, select:focus{
    border-color:var(--primary-600); outline:none;
    box-shadow:0 0 0 3px rgba(37,99,235,.15);
  }

  .btn{
    border:none; border-radius:12px; padding:12px; width:100%;
    font-size:15px; font-weight:800; cursor:pointer;
    transition:background .15s, transform .05s;
    box-shadow:0 6px 14px rgba(2,6,23,.08);
    background:var(--primary); color:#fff;
  }
  .btn:hover{ background:var(--primary-600); }
  .btn:active{ transform:scale(.99) }

  .back{ margin-top:16px; color:var(--primary-600); text-decoration:none; font-weight:800; }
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

<main class="wrap" role="main">
  <h1>Cadastrar Disciplina</h1>

  <form class="card" id="formDisc">
    <div class="field">
      <label for="nome">Nome da disciplina</label>
      <input type="text" id="nome" name="nome" placeholder="Ex.: História" required>
    </div>

    <div class="field">
      <label for="descricao">Descrição</label>
      <textarea id="descricao" name="descricao" rows="4" placeholder="Breve descrição da disciplina"></textarea>
    </div>

    <!-- NOVO CAMPO: PERÍODO -->
    <div class="field">
      <label for="periodo">Período</label>
      <select id="periodo" name="periodo" required>
        <option value="" disabled selected>Selecione o período</option>
        <?php for ($i = 1; $i <= 8; $i++): ?>
          <option value="<?= $i ?>"><?= $i ?>º período</option>
        <?php endfor; ?>
      </select>
    </div>

    <button type="submit" class="btn" id="btnSalvar">Salvar</button>
  </form>

  <a href="../index.php" class="back">← Voltar</a>
</main>

<?php
// inclui o modal genérico (carrega /assets/modal.css e /assets/modal.js)
include_once __DIR__ . '/../../assets/modal.php';
?>

<script>
// submit com modal genérico
document.getElementById('formDisc').addEventListener('submit', async (e)=>{
  e.preventDefault();

  const btn = document.getElementById('btnSalvar');
  btn.disabled = true;

  Modal.loading({ title:'Salvando…', message:'Aguarde um instante' });

  try{
    const resp = await fetch('salvar_disciplina.php', {
      method:'POST',
      body: new FormData(e.target)   // aqui vai nome, descricao e periodo
    });

    const text = await resp.text();   // 1) lê como texto
    let data = null;
    try {
      data = JSON.parse(text);       // 2) tenta converter pra JSON
    } catch (_) {
    }

    if (resp.ok && data && data.sucesso){
      Modal.success({ message:'Disciplina cadastrada!', autocloseMs:1200 });
      setTimeout(()=> location.href='visualizar_disciplinas.php', 1200);
    } else {
      const msg =
        (data && data.mensagem)                ? data.mensagem :
        (text && text.trim().length > 0)       ? text          :
                                                 'Erro ao salvar.';
      Modal.error({ message: msg });
      btn.disabled = false;
    }
  }catch(err){
    Modal.error({ message: err?.message || 'Falha de conexão.' });
    btn.disabled = false;
  }
});
</script>


</body>
</html>
