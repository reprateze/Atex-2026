<?php
session_start();
require '../conexao.php'; // arquivo PDO

$erro = ''; // evita notice se não definir

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    $stmt = $pdo->prepare("SELECT * FROM alunos WHERE email = ?");
    $stmt->execute([$email]);
    $aluno = $stmt->fetch(PDO::FETCH_ASSOC);

    // aqui você está comparando senha em texto puro com coluna senha_hash
    // (ideal seria password_verify, mas vou manter sua lógica)
    if ($aluno && $senha === $aluno['senha_hash']) {

        // zera sessão antiga e evita fixation
        session_regenerate_id(true);

        $_SESSION['usuario_id']   = $aluno['id'];
        $_SESSION['usuario_nome'] = $aluno['nome'];

        // 🔹 Se o e-mail for o do professor, marca tipo=professor
        if ($email === 'pedro.professor@gmail.com') {
            $_SESSION['tipo'] = 'professor';
            header('Location: ../professor/index.php');
            exit;
        }

        // 🔹 Caso contrário, aluno normal
        $_SESSION['tipo'] = 'aluno';
        header('Location: ../index.php');
        exit;

    } else {
        $erro = "Email ou senha inválidos.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | Quiz Simpat.IA</title>
<link rel="stylesheet" href="login.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>
<div class="login-container">
    <h2>Login</h2>

    <?php if (!empty($erro)): ?>
        <div class="erro"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="email" name="email" placeholder="E-mail" required>
        <input type="password" name="senha" placeholder="Senha" required>
        <button type="submit">Entrar</button>
    </form>

    <div class="cadastro-link">
        Não tem conta? <a href="../cadastro/cadastro.php">Cadastre-se</a>
    </div>
</div>
</body>
</html>
