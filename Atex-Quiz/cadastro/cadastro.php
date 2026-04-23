<?php
session_start();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cadastro | Quiz Simpat.IA</title>
<link rel="stylesheet" href="cadastro.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>
<div class="login-container">
    <h2>Criar conta</h2>

    <!-- não precisamos mais mostrar erro/sucesso aqui, o modal cuida disso -->

    <form method="POST" action="" id="formCadastro">
        <input
            type="text"
            name="nome"
            placeholder="Nome completo"
            required
        >

        <select name="periodo" required>
            <!-- placeholder que aparece no campo, mas não pode ser selecionado depois -->
            <option value="" disabled hidden selected>Selecione o período</option>
            <?php for ($i = 1; $i <= 8; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?>º período</option>
            <?php endfor; ?>
        </select>

        <input
            type="email"
            name="email"
            placeholder="E-mail"
            required
        >
        <input type="password" name="senha" placeholder="Senha (mín. 8 caracteres)" required>
        <input type="password" name="confirmar" placeholder="Confirmar senha" required>

        <button type="submit" id="btnCadastrar">Cadastrar</button>
    </form>

    <div class="cadastro-link">
        Já tem conta? <a href="../Login/login.php">Entrar</a>
    </div>
</div>

<?php
// mesmo esquema da página de disciplina
// ajusta o caminho se o seu /assets estiver em outro lugar
include_once __DIR__ . '/../assets/modal.php';
?>

<script>
// submit igual ao da disciplina, só trocando a URL e as mensagens
document.getElementById('formCadastro').addEventListener('submit', async (e) => {
    e.preventDefault();

    const btn = document.getElementById('btnCadastrar');
    btn.disabled = true;

    Modal.loading({
        title: 'Criando sua conta…',
        message: 'Aguarde um instante'
    });

    try {
        const resp = await fetch('salvar_aluno.php', {
            method: 'POST',
            body: new FormData(e.target)
        });

        const text = await resp.text();
        let data = null;
        try {
            data = JSON.parse(text);
        } catch (e) {
        }

        if (resp.ok && data && data.sucesso) {
            Modal.success({
                message: data.mensagem || 'Conta criada com sucesso!',
                autocloseMs: 1200
            });

            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1200);
            }
        } else {
            const msg =
                (data && data.mensagem)          ? data.mensagem :
                (text && text.trim().length > 0) ? text :
                                                   'Não foi possível criar a conta.';
            Modal.error({ message: msg });
            btn.disabled = false;
        }
    } catch (err) {
        Modal.error({
            message: err?.message || 'Falha de conexão. Tente novamente.'
        });
        btn.disabled = false;
    }
});
</script>
</body>
</html>
