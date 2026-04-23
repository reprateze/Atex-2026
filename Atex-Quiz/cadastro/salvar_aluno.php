<?php
session_start();
require '../conexao.php';

header('Content-Type: application/json; charset=utf-8');

$nome    = trim($_POST['nome']  ?? '');
$email   = trim($_POST['email'] ?? '');
$senha   = $_POST['senha'] ?? '';
$conf    = $_POST['confirmar'] ?? '';
$periodo = isset($_POST['periodo']) ? (int)$_POST['periodo'] : 0;

// validações
if ($nome === '' || $email === '' || $senha === '' || $conf === '') {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'Preencha todos os campos.'
    ]);
    exit;
}

if ($periodo < 1 || $periodo > 8) {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'Selecione um período válido (1 a 8).'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'Informe um e-mail válido.'
    ]);
    exit;
}

if (strlen($senha) < 8) {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'A senha deve ter pelo menos 8 caracteres.'
    ]);
    exit;
}

if ($senha !== $conf) {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'As senhas não coincidem.'
    ]);
    exit;
}

try {
    // verifica se e-mail já existe
    $stmt = $pdo->prepare('SELECT id FROM alunos WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Este e-mail já está cadastrado.'
        ]);
        exit;
    }

    // cadastra aluno (mantendo seu esquema de senha_hash simples)
    $stmt = $pdo->prepare('
        INSERT INTO alunos (nome, email, senha_hash, periodo)
        VALUES (?, ?, ?, ?)
    ');
    $ok = $stmt->execute([$nome, $email, $senha, $periodo]);

    if (!$ok) {
        echo json_encode([
            'sucesso'  => false,
            'mensagem' => 'Falha ao salvar aluno no banco de dados.'
        ]);
        exit;
    }

    $alunoId = (int)$pdo->lastInsertId();

    // cria vínculos com TODAS as matérias do mesmo período
    $stmtVinc = $pdo->prepare('
        INSERT INTO aluno_materias (aluno_id, materia_id)
        SELECT :aluno_id, m.id
        FROM materias m
        WHERE m.periodo = :periodo
    ');
    $stmtVinc->execute([
        ':aluno_id' => $alunoId,
        ':periodo'  => $periodo,
    ]);

    // autologin
    $_SESSION['aluno_id']   = $alunoId;
    $_SESSION['aluno_nome'] = $nome;

    echo json_encode([
        'sucesso'  => true,
        'mensagem' => 'Conta criada com sucesso!',
        'redirect' => '../index.php'
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'sucesso'  => false,
        'mensagem' => 'Erro ao cadastrar aluno: ' . $e->getMessage()
    ]);
}
