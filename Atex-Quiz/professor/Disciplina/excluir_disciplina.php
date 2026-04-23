<?php
session_start();
require '../../conexao.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método inválido.']);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'ID inválido.']);
    exit;
}

// mesma função de slug da tela de detalhes
function slug_disciplina($nome){
    $semAcento = iconv('UTF-8', 'ASCII//TRANSLIT', $nome);
    if ($semAcento === false) {
        $semAcento = $nome;
    }
    $slug = preg_replace('/[^a-zA-Z0-9_\-]/', '_', strtolower($semAcento));
    $slug = preg_replace('/_+/', '_', $slug);
    return trim($slug, '_');
}

// função pra apagar pasta recursivamente
function rrmdir($dir){
    if (!is_dir($dir)) return;
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . DIRECTORY_SEPARATOR . $item;
        if (is_dir($path)) {
            rrmdir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

// pega nome da disciplina
$st = $pdo->prepare("SELECT nome FROM materias WHERE id = ?");
$st->execute([$id]);
$disc = $st->fetch(PDO::FETCH_ASSOC);

if (!$disc) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Disciplina não encontrada.']);
    exit;
}

$slug    = slug_disciplina($disc['nome']);
$baseDir = __DIR__ . '/../uploads';
$discDir = $baseDir . '/' . $slug;

try {
    $pdo->beginTransaction();

    // remove vínculos da tabela relacional
    $pdo->prepare("DELETE FROM aluno_materias WHERE materia_id = ?")->execute([$id]);

    // remove a disciplina em si
    $pdo->prepare("DELETE FROM materias WHERE id = ?")->execute([$id]);

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao excluir disciplina.']);
    exit;
}

// apaga pasta da disciplina (se existir)
if (is_dir($discDir)) {
    rrmdir($discDir);
}

echo json_encode(['sucesso' => true]);
exit;
