<?php
session_start();
require '../../conexao.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método inválido.']);
    exit;
}

$materia_id   = isset($_POST['materia_id']) ? (int)$_POST['materia_id'] : 0;
$nomeArquivo  = $_POST['arquivo'] ?? '';

if ($materia_id <= 0 || $nomeArquivo === '') {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Parâmetros inválidos.']);
    exit;
}

/**
 * MESMA função slug_disciplina usada em detalhes_disciplina.php
 */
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
    return trim($slug, '_');
}

// pega o nome da disciplina
$st = $pdo->prepare("SELECT nome FROM materias WHERE id = ?");
$st->execute([$materia_id]);
$disc = $st->fetch(PDO::FETCH_ASSOC);

if (!$disc) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Disciplina não encontrada.']);
    exit;
}

$slug    = slug_disciplina($disc['nome']);
$baseDir = __DIR__ . '/../uploads';   // professor/uploads
$discDir = $baseDir . '/' . $slug;

// evita path traversal no nome do arquivo
$caminho = $discDir . '/' . basename($nomeArquivo);

if (!file_exists($caminho)) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Arquivo não encontrado.']);
    exit;
}

if (!@unlink($caminho)) {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Erro ao excluir arquivo.']);
    exit;
}

echo json_encode(['sucesso' => true]);
exit;
