<?php
session_start();
require '../../conexao.php';

if (empty($_GET['id'])) { header('Location: ../visualizar_disciplinas.php'); exit; }
$materia_id = (int)$_GET['id'];

$st = $pdo->prepare("SELECT id, nome, descricao, periodo FROM materias WHERE id=?");
$st->execute([$materia_id]);
$disciplina = $st->fetch(PDO::FETCH_ASSOC);
if (!$disciplina) { die('Disciplina não encontrada'); }

$alunos = $pdo->query("
  SELECT id, nome, email
  FROM alunos
  WHERE email <> 'pedro.professor@gmail.com'
  ORDER BY nome
")->fetchAll(PDO::FETCH_ASSOC);

$assoc = $pdo->prepare("SELECT aluno_id FROM aluno_materias WHERE materia_id=?");
$assoc->execute([$materia_id]);
$associados = $assoc->fetchAll(PDO::FETCH_COLUMN);

function e($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function slug_disciplina($nome){
    $nome = trim((string)$nome);

    if (function_exists('mb_strtolower')) {
        $nome = mb_strtolower($nome, 'UTF-8');
    } else {
        $nome = strtolower($nome);
    }
    $nome = strtr($nome, [
        'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
        'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ï' => 'i',
        'ó' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ü' => 'u',
        'ç' => 'c',
        'Á' => 'a', 'À' => 'a', 'Ã' => 'a', 'Â' => 'a', 'Ä' => 'a',
        'É' => 'e', 'Ê' => 'e', 'Ë' => 'e',
        'Í' => 'i', 'Ï' => 'i',
        'Ó' => 'o', 'Õ' => 'o', 'Ô' => 'o', 'Ö' => 'o',
        'Ú' => 'u', 'Ü' => 'u',
        'Ç' => 'c',
    ]);

    $slug = preg_replace('/[^a-z0-9]+/', '_', $nome);

    $slug = preg_replace('/_+/', '_', $slug);
    $slug = trim($slug, '_');

    return $slug;
}



$professor_nome = $_SESSION['usuario_nome'] ?? 'Professor';

/* ===================== UPLOAD DE ARQUIVOS ===================== */

$baseDir = __DIR__ . '/../uploads';
if (!is_dir($baseDir)) {
    mkdir($baseDir, 0777, true);
}

$slug    = slug_disciplina($disciplina['nome']);
$discDir = $baseDir . '/' . $slug;
if (!is_dir($discDir)) {
    mkdir($discDir, 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_ajax'])) {

    header('Content-Type: application/json; charset=utf-8');

    if (empty($_FILES['arquivo']['name'])) {
        http_response_code(400);
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Nenhum arquivo enviado.'
        ]);
        exit;
    }

    if ($_FILES['arquivo']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(400);
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Erro no upload (código: ' . (int)$_FILES['arquivo']['error'] . ').'
        ]);
        exit;
    }

    $nomeArquivo = basename($_FILES['arquivo']['name']);
    $ext         = strtolower(pathinfo($nomeArquivo, PATHINFO_EXTENSION));

    if ($ext !== 'pdf') {
        http_response_code(400);
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Somente arquivos PDF são permitidos.'
        ]);
        exit;
    }

    if (!is_writable($discDir)) {
        @chmod($discDir, 0777);
    }

    if (!is_writable($discDir)) {
        http_response_code(500);
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Pasta "' . $discDir . '" não é gravável. Verifique as permissões.'
        ]);
        exit;
    }

    $nomeArquivoSan = preg_replace('/[^\w\.\-]/', '_', $nomeArquivo);
    $destino        = $discDir . '/' . $nomeArquivoSan;

    $ok = move_uploaded_file($_FILES['arquivo']['tmp_name'], $destino);

    if (!$ok) {
        $err = error_get_last();
        http_response_code(500);
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Falha ao salvar o arquivo no servidor.',
            'debug'    => [
                'tmp'      => $_FILES['arquivo']['tmp_name'],
                'destino'  => $destino,
                'is_dir'   => is_dir($discDir),
                'writable' => is_writable($discDir),
                'erro_php' => $err ? $err['message'] : null
            ]
        ]);
        exit;
    }

    echo json_encode(['sucesso' => true]);
    exit;
}

require __DIR__ . '/../../components/header.php';

$arquivos = [];
if (is_dir($discDir)) {
    $arquivos = array_values(array_diff(scandir($discDir), ['.', '..']));
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($disciplina['nome']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/components/header.css" />
<style>
:root{
  --bg:#f7f9fc;
  --surface:#ffffff;
  --text:#0f172a;
  --muted:#64748b;
  --primary:#2563eb;
  --primary-600:#1d4ed8;
  --danger:#ef4444;
  --danger-soft:#ef4444;
  --danger-soft-b:#f8c9c9;
  --border:#e6ebf2;
  --ring:0 0 0 3px rgba(57, 91, 163, 0.16);
  --shadow:0 10px 30px rgba(2,6,23,.08);
  --content:980px;
  --radius:16px;
}

*{ box-sizing:border-box }
body{
  margin:0;
  font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
  color:var(--text);
  background:var(--bg);
  min-height:100vh;
  display:flex; flex-direction:column; align-items:center;
  padding: 0 0 50px 0;
}

/* layout */
.content{ width:100%; max-width:var(--content) }
h1{ margin:8px 0 22px; font-size:40px; line-height:1.1; font-weight:900; text-align:center }

/* CARD ÚNICO */
.card{
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:var(--radius);
  box-shadow:var(--shadow);
  padding:22px 22px 18px;
}
.section-title{ font-size:18px; font-weight:900; margin:2px 0 10px; }
.title-info{ font-size:20px; font-weight:900; margin:2px 0rem 10px; justify-self: center; }
.divider{ height:1px; background:linear-gradient(90deg, transparent, #e9edf3, transparent); margin:14px 0 }

/* campos */
.field{ display:flex; flex-direction:column; gap:8px; margin-bottom:12px }
label{ font-weight:800; color:#1f2937 }

input,textarea,select{
  font:inherit; font-size:16px; line-height:1.35;
  padding:12px; border:1.5px solid #d6deea; border-radius:12px; background:#fff;
  transition:border-color .16s, box-shadow .16s;
}
input:focus,textarea:focus,select:focus{
  border-color:var(--primary); box-shadow:var(--ring); outline:0;
}
textarea{ min-height:120px; resize:vertical }

/* chips */
.chips{ display:grid; gap:12px; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); margin-top:6px }
.chip{
  display:flex; align-items:center; justify-content:center;
  padding:10px 14px; border:2px solid #d6deea; border-radius:12px;
  background:#fff; font-weight:800; color:#243143; cursor:pointer; user-select:none;
  transition:transform .05s, border-color .15s, background .15s, color .15s, box-shadow .15s
}
.chip:hover{ border-color:var(--primary); background:#f8fbff }
.chip:active{ transform:translateY(1px) }
.chip.associado{ border-color:var(--primary); background:#eaf2ff; color:#15346f; box-shadow:0 4px 14px rgba(37,99,235,.12) }

/* ações */
.actions{
  display:flex; gap:12px; justify-content:center; align-items:center;
  margin-top:18px; flex-wrap:wrap
}
.btn{
  --h:44px;
  display:inline-flex; align-items:center; justify-content:center; gap:10px;
  height:var(--h); padding:0 18px; border-radius:12px; border:1px solid transparent;
  font-weight:900; font-size:15px; letter-spacing:.2px; cursor:pointer; user-select:none;
  transition:transform .05s, filter .15s, box-shadow .15s, background .15s, color .15s, border-color .15s
}
.btn:active{ transform:translateY(1px) }

/* salvar = primário */
.btn-primary{
  color:#fff;
  background:linear-gradient(180deg, #4f8dfc 0%, #2563eb 100%);
  box-shadow:0 8px 20px rgba(37,99,235,.25);
  border-color: transparent;
}
.btn-primary:hover{
  color:#1d4ed8;
  background:#f3f7ff;
  border-color:#c7d9ff;
  box-shadow:0 6px 16px rgba(37,99,235,.12);
  filter:none;
}

.btn-danger-soft{
  color:#fff;
  background:var(--danger-soft);
  border-color:var(--danger-soft-b);
  box-shadow:0 6px 16px rgba(239,68,68,.10)
}
.btn-danger-soft:hover{
  background:#fee9e9;
  border-color:#f2b2b2;
  color:#8d1010
}

.voltar{ display:inline-block; margin-top:18px; color:var(--primary); font-weight:800; text-decoration:none }
.voltar:hover{ text-decoration:underline }

/* ===== UPLOAD ESTILIZADO ===== */
.upload-area{
  margin-top: 8px;
}

.upload-pill{
  display:flex;
  align-items:center;
  justify-content:center;
  gap:12px;
  width:100%;
  padding:14px 16px;
  border-radius:14px;
  border:2px dashed #c7d9ff;
  background:#f8fbff;
  cursor:pointer;
  transition:background .15s, border-color .15s, box-shadow .15s, transform .05s;
  text-align:center;
}

.upload-pill:hover{
  background:#eef4ff;
  border-color:#2563eb;
  box-shadow:0 4px 12px rgba(37,99,235,.12);
  transform:translateY(-1px);
}

.upload-pill.has-file{
  justify-content:space-between;
  border-style:solid;
  background:#eef4ff;
}

/* ícone estilo "U + seta" */
.upload-icon{
  width:32px;
  height:24px;
  position:relative;
  flex-shrink:0;
}
.upload-base{
  position:absolute;
  left:50%;
  bottom:1px;
  transform:translateX(-50%);
  width:20px;
  height:8px;
  border:2px solid #2563eb;
  border-top:none;
  border-radius:0 0 8px 8px;
}
.upload-arrow{
  position:absolute;
  left:50%;
  top:2px;
  transform:translateX(-50%);
  width:2px;
  height:11px;
  background:#2563eb;
}
.upload-arrow::after{
  content:"";
  position:absolute;
  left:50%;
  top:-4px;
  transform:translateX(-50%);
  width:0;
  height:0;
  border-left:5px solid transparent;
  border-right:5px solid transparent;
  border-bottom:7px solid #2563eb;
}

.upload-text{
  display:flex;
  flex-direction:column;
  align-items:center;
}
.upload-text-main{
  font-weight:700;
  color:#111827;
  font-size:14px;
}
.upload-text-sub{
  font-size:12px;
  color:#6b7280;
}

.selected-file-pill{
  display:flex;
  align-items:center;
  justify-content:space-between;
  width:100%;
  gap:10px;
}
.selected-file-name{
  font-size:13px;
  color:#111827;
  white-space:nowrap;
  overflow:hidden;
  text-overflow:ellipsis;
}

.files-list{
  margin-top:12px;
  display:flex;
  flex-direction:column;
  gap:8px;
}
.file-pill{
  display:flex;
  align-items:center;
  justify-content:space-between;
  padding:12px 16px;
  border-radius:14px;
  background:#eef4ff;
  border:1px solid #c7d9ff;
}
.file-pill-name{
  font-size:14px;
  font-weight:600;
  color:#111827;
  text-decoration:none;
  white-space:nowrap;
  overflow:hidden;
  text-overflow:ellipsis;
}

/* ícone de lixeira */
.trash{
  flex-shrink:0;
}
.icon-btn{
  border:none;
  background:transparent;
  cursor:pointer;
  padding:4px;
  border-radius:999px;
  display:inline-flex;
  align-items:center;
  justify-content:center;
}
.btn-delete svg{
  width:18px;
  height:18px;
  fill:#ef4444;
}
.btn-delete:hover svg{
  fill:#b91c1c;
}

/* esconde input nativo */
#arquivo-input{
  display:none;
}

@media (max-width:680px){
  h1{ font-size:34px }
  .actions .btn{ min-width:48% }
}
</style>
</head>
<body>

<?php
app_header([
  'home'   => '/professor/index.php',
  'logo'   => '../../Imagens/SimpatiaBranco.png',
  'logout' => '/logout.php',
]);
?>

<div class="content">
  <h1>Editar Disciplina</h1>

  <div class="card">
    <div class="title-info">Informações</div>
    <div class="divider"></div>

    <form id="formDetalhes" method="POST" action="salvar_disciplina.php">
      <input type="hidden" name="id" value="<?= $materia_id ?>">

      <div class="field">
        <label for="nome">Nome da Disciplina</label>
        <input id="nome" name="nome" value="<?= e($disciplina['nome']) ?>" required>
      </div>

      <div class="field">
        <label for="descricao">Descrição</label>
        <textarea id="descricao" name="descricao" rows="4"><?= e($disciplina['descricao']) ?></textarea>
      </div>

      <div class="field">
        <label for="periodo">Período</label>
        <select id="periodo" name="periodo" required>
          <?php
          $periodoAtual = isset($disciplina['periodo']) ? (int)$disciplina['periodo'] : null;
          for ($i = 1; $i <= 8; $i++):
          ?>
            <option value="<?= $i ?>" <?= $periodoAtual === $i ? 'selected' : '' ?>>
              <?= $i ?>º período
            </option>
          <?php endfor; ?>
        </select>
      </div>
    </form>

    <div class="divider" style="margin-top:10px"></div>
    <div class="section-title">Alunos associados</div>

    <div class="chips">
      <?php foreach($alunos as $a): $on = in_array($a['id'],$associados) ? 'associado' : ''; ?>
        <div class="chip <?= $on ?>" data-id="<?= $a['id'] ?>" onclick="toggleAssociacao(this)">
          <?= e($a['nome']) ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="divider" style="margin-top:20px"></div>
<div class="section-title">Arquivos da disciplina</div>

<?php if (!empty($arquivos)): ?>
  <div class="files-list">
    <?php foreach ($arquivos as $file): ?>
      <div class="file-pill">
        <a href="/professor/uploads/<?= $slug ?>/<?= e($file) ?>"
           target="_blank"
           class="file-pill-name"
           title="<?= e($file) ?>">
          <?= e($file) ?>
        </a>
          <button type="button"
              class="icon-btn btn-delete"
              onclick="excluirArquivo('<?= e($file) ?>')"
              aria-label="Excluir arquivo">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M9 3h6a1 1 0 0 1 1 1v1h4a1 1 0 1 1 0 2h-1.1l-1.2 12.1A3 3 0 0 1 14.7 23H9.3a3 3 0 0 1-2.97-2.89L5.1 7H4a1 1 0 1 1 0-2h4V4a1 1 0 0 1 1-1Zm1 2h4V5h-4V5Zm-2.9 2l1.17 11.5A1.5 1.5 0 0 0 9.3 20h5.4a1.5 1.5 0 0 0 1.43-1.5L17.3 7H7.1ZM10 9a1 1 0 0 1 1 1v6a1 1 0 1 1-2 0v-6a1 1 0 0 1 1-1Zm4 0a1 1 0 0 1 1 1v6a1 1 0 1 1-2 0v-6a1 1 0 0 1 1-1Z"/>
          </svg>
        </button>
      </div>
    <?php endforeach; ?>
  </div>

<?php else: ?>

  <!-- NÃO TEM ARQUIVO → mostra só a área de upload -->
  <div class="upload-area" style="margin-top:8px;">
    <label class="upload-pill" id="upload-pill" onclick="document.getElementById('arquivo-input').click()">
      <div class="upload-icon">
        <span class="upload-arrow"></span>
        <span class="upload-base"></span>
      </div>
      <div class="upload-text">
        <div class="upload-text-main">Faça o upload do arquivo aqui</div>
        <div class="upload-text-sub">Clique para escolher um arquivo PDF do seu computador</div>
      </div>
    </label>
    <input
      type="file"
      name="arquivo"
      id="arquivo-input"
      accept="application/pdf,.pdf"
      onchange="atualizarNomeArquivo(this)"
    >
  </div>

  <p style="color:var(--muted); font-size:14px; margin-top:4px;">
    Nenhum arquivo enviado ainda.
  </p>

<?php endif; ?>


    <div class="actions">
      <button type="button" class="btn btn-primary" id="btnSalvarAssoc">Salvar alterações</button>
      <button type="button" class="btn btn-danger-soft" id="btnApagar">Apagar disciplina</button>
    </div>
  </div>

  <a class="voltar" href="visualizar_disciplinas.php">← Voltar</a>
</div>

<?php include_once __DIR__ . '/../../assets/modal.php'; ?>

<script>
// HTML padrão da área de upload (sem arquivo)
const defaultUploadInner = `
  <div class="upload-icon">
    <span class="upload-arrow"></span>
    <span class="upload-base"></span>
  </div>
  <div class="upload-text">
    <div class="upload-text-main">Faça o upload do arquivo aqui</div>
    <div class="upload-text-sub">Clique para escolher um arquivo PDF do seu computador</div>
  </div>
`;

function atualizarNomeArquivo(input){
  const pill = document.getElementById('upload-pill');
  if (!input.files || !input.files.length){
    pill.classList.remove('has-file');
    pill.innerHTML = defaultUploadInner;
  } else {
    const name = input.files[0].name;
    pill.classList.add('has-file');
    pill.innerHTML = `
      <div class="selected-file-pill">
        <span class="selected-file-name" title="${name}">${name}</span>
        <div class="trash">
          <button type="button"
                  class="icon-btn btn-delete"
                  onclick="removerArquivoSelecionado(event)"
                  aria-label="Remover arquivo selecionado">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M9 3h6a1 1 0 0 1 1 1v1h4a1 1 0 1 1 0 2h-1.1l-1.2 12.1A3 3 0 0 1 14.7 23H9.3a3 3 0 0 1-2.97-2.89L5.1 7H4a1 1 0 1 1 0-2h4V4a1 1 0 0 1 1-1Zm1 2h4V5h-4V5Zm-2.9 2l1.17 11.5A1.5 1.5 0 0 0 9.3 20h5.4a1.5 1.5 0 0 0 1.43-1.5L17.3 7H7.1ZM10 9a1 1 0 0 1 1 1v6a1 1 0 1 1-2 0v-6a1 1 0 0 1 1-1Zm4 0a1 1 0 0 1 1 1v6a1 1 0 1 1-2 0v-6a1 1 0 0 1 1-1Z"/>
            </svg>
          </button>
        </div>
      </div>
    `;
  }
}

function removerArquivoSelecionado(ev){
  if (ev) ev.stopPropagation();
  const input = document.getElementById('arquivo-input');
  const pill  = document.getElementById('upload-pill');
  if (input) input.value = '';
  pill.classList.remove('has-file');
  pill.innerHTML = defaultUploadInner;
}

function toggleAssociacao(el){ el.classList.toggle('associado'); }

async function salvarDetalhes() {
  const form = document.getElementById('formDetalhes');
  const body = new FormData(form);
  body.append('ajax','1');

  const resp = await fetch('salvar_disciplina.php', { method:'POST', body });
  const txt = await resp.text();
  if (!resp.ok) throw new Error(txt || 'Falha ao salvar detalhes.');
}

async function salvarAssociacoes() {
  const ids = [...document.querySelectorAll('.chip.associado')].map(c=>c.dataset.id);
  const resp = await fetch('salvar_associacoes.php', {
    method:'POST',
    headers:{ 'Content-Type':'application/json' },
    body: JSON.stringify({ materia_id: <?= $materia_id ?>, alunos: ids })
  });
  const txt = await resp.text();
  if (!resp.ok) throw new Error(txt || 'Falha ao salvar associações.');
}

async function salvarArquivo() {
  const input = document.getElementById('arquivo-input');
  if (!input || !input.files || !input.files.length) return;

  const fd = new FormData();
  fd.append('arquivo', input.files[0]);
  fd.append('upload_ajax', '1');

  const resp  = await fetch('detalhes_disciplina.php?id=<?= $materia_id ?>', {
    method:'POST',
    body: fd
  });

  const text = await resp.text();
  let data = null;
  try { data = JSON.parse(text); } catch(_) {}

  if (!resp.ok || !data || !data.sucesso) {
    const msg =
      (data && data.mensagem) ? data.mensagem :
      (text && text.trim() !== '' ? text : 'Falha ao enviar arquivo.');
    throw new Error(msg);
  }
}

/* ===== NOVA FUNÇÃO EXCLUIR ARQUIVO (FORA de salvarArquivo) ===== */
async function excluirArquivo(nomeArquivo) {
  // confirmação bonitinha se tiver Modal, senão confirm padrão
  if (typeof Modal !== 'undefined' && Modal.confirm) {
    const ok = await Modal.confirm({
      title: 'Excluir arquivo',
      message: 'Deseja realmente excluir este arquivo?',
      okText: 'Excluir',
      cancelText: 'Cancelar',
      danger: true
    });
    if (!ok) return;
    Modal.loading({ title: 'Excluindo…', message: 'Aguarde um instante' });
  } else {
    if (!window.confirm('Deseja realmente excluir este arquivo?')) return;
  }

  try {
    const fd = new FormData();
    fd.append('materia_id', '<?= $materia_id ?>');
    fd.append('arquivo', nomeArquivo);

    const resp = await fetch('excluir_arquivo.php', {
      method: 'POST',
      body: fd
    });

    const text = await resp.text();
    let data = null;
    try { data = JSON.parse(text); } catch (_) {}

    if (!resp.ok || !data || !data.sucesso) {
      const msg =
        (data && data.mensagem) ? data.mensagem :
        (text && text.trim() !== '' ? text : 'Erro ao excluir arquivo.');
      throw new Error(msg);
    }

    if (typeof Modal !== 'undefined') {
      Modal.success({ message: 'Arquivo excluído com sucesso!', autocloseMs:600 });
      setTimeout(() => location.reload(), 600);
    } else {
      alert('Arquivo excluído com sucesso!');
      location.reload();
    }
  } catch (err) {
    const msg = err?.message || 'Erro ao excluir arquivo.';
    if (typeof Modal !== 'undefined') {
      Modal.error({ message: msg });
    } else {
      alert(msg);
    }
  }
}

document.getElementById('btnSalvarAssoc').addEventListener('click', async () => {
  if (typeof Modal !== 'undefined') Modal.loading({ title:'Salvando…', message:'Aguarde um instante' });
  try{
    await salvarArquivo();      // sobe o arquivo, se tiver
    await salvarDetalhes();     // salva nome/descrição/período
    await salvarAssociacoes();  // salva vínculos

    if (typeof Modal !== 'undefined') {
      Modal.success({ message:'Alterações salvas!', autocloseMs:900 });
      setTimeout(()=> location.href='visualizar_disciplinas.php', 900);
    } else {
      alert('Alterações salvas!');
      location.href='visualizar_disciplinas.php';
    }
  }catch(e){
    if (typeof Modal !== 'undefined') Modal.error({ message: e?.message || 'Erro ao salvar.' });
    else alert(e?.message || 'Erro ao salvar.');
  }
});

document.getElementById('btnApagar')?.addEventListener('click', async (ev) => {
  ev.preventDefault();
  excluirDisciplina(<?= (int)$materia_id ?>);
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

  try {
    const resp = await fetch('excluir_disciplina.php', {
      method:'POST',
      headers:{ 'Content-Type':'application/x-www-form-urlencoded' },
      body: 'id=' + encodeURIComponent(id)
    });

    let data = null;
    try { data = await resp.json(); } catch(_) {}

    if (resp.ok && data && data.sucesso) {
      if (typeof Modal !== 'undefined') {
        Modal.success({ message:'Excluída com sucesso!', autocloseMs:600 });
        setTimeout(()=> { location.href = 'visualizar_disciplinas.php'; }, 600);
      } else {
        location.href = 'visualizar_disciplinas.php';
      }
    } else {
      const msg = (data && data.mensagem) ? data.mensagem : 'Erro ao excluir.';
      if (typeof Modal !== 'undefined') Modal.error({ message: msg });
      else alert(msg);
    }
  } catch (err) {
    const msg = err?.message || 'Falha de conexão.';
    if (typeof Modal !== 'undefined') Modal.error({ message: msg });
    else alert(msg);
  }
}
</script>
</body>
</html>
