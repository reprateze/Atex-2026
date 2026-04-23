<?php
session_start();
require '../../conexao.php';

header('Content-Type: application/json; charset=utf-8');

$id        = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
$nome      = trim($_POST['nome']      ?? '');
$descricao = trim($_POST['descricao'] ?? '');
$periodo   = isset($_POST['periodo']) ? (int)$_POST['periodo'] : null;

if ($nome === '') {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'Informe o nome da disciplina.'
    ]);
    exit;
}

if (!$periodo || $periodo < 1 || $periodo > 8) {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'Informe um período válido (1º ao 8º).'
    ]);
    exit;
}

try {
    if ($id) {
        $st = $pdo->prepare("
            UPDATE materias
               SET nome = ?, descricao = ?, periodo = ?
             WHERE id = ?
        ");
        $ok = $st->execute([$nome, $descricao, $periodo, $id]);

    } else {
        $st = $pdo->prepare("
            INSERT INTO materias (nome, descricao, periodo)
            VALUES (?, ?, ?)
        ");
        $ok = $st->execute([$nome, $descricao, $periodo]);

        if ($ok) {
            $id = (int)$pdo->lastInsertId();

            $stV = $pdo->prepare("
                INSERT INTO aluno_materias (aluno_id, materia_id)
                SELECT a.id AS aluno_id, :materia_id AS materia_id
                  FROM alunos a
                 WHERE a.periodo = :periodo
                    AND a.email <> 'pedro.professor@gmail.com'
            ");
            $stV->execute([
                ':materia_id' => $id,
                ':periodo'    => $periodo,
            ]);
        }
    }

    if (!$ok) {
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Falha ao salvar a disciplina no banco de dados.'
        ]);
        exit;
    }

    echo json_encode([
        'sucesso'  => true,
        'id'       => $id,
        'mensagem' => 'Disciplina salva com sucesso.'
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'Erro ao salvar disciplina: ' . $e->getMessage()
    ]);
}
