<?php
session_start();
require '../../conexao.php';

header('Content-Type: application/json; charset=utf-8');

// só professor pode excluir
if (empty($_SESSION['usuario_id']) || ($_SESSION['tipo'] ?? '') !== 'professor') {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'Acesso negado.'
    ]);
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

if ($id <= 0) {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'ID de aluno inválido.'
    ]);
    exit;
}

try {
    // pega o aluno pra conferir se existe e se não é o "professor"
    $st = $pdo->prepare('SELECT email FROM alunos WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $aluno = $st->fetch(PDO::FETCH_ASSOC);

    if (!$aluno) {
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Aluno não encontrado.'
        ]);
        exit;
    }

    if ($aluno['email'] === 'pedro.professor@gmail.com') {
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Este usuário não pode ser excluído.'
        ]);
        exit;
    }

    $pdo->beginTransaction();

    // remove vínculos
    $delVinc = $pdo->prepare('DELETE FROM aluno_materias WHERE aluno_id = ?');
    $delVinc->execute([$id]);

    // remove o aluno
    $delAluno = $pdo->prepare('DELETE FROM alunos WHERE id = ?');
    $delAluno->execute([$id]);

    $pdo->commit();

    echo json_encode([
        'sucesso'  => true,
        'mensagem' => 'Aluno excluído com sucesso.'
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'Erro ao excluir aluno: ' . $e->getMessage()
    ]);
}
