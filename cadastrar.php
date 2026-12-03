<?php
session_start();
require 'conexao.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $usuario = trim($_POST['usuario'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $confirmarSenha = $_POST['confirmar_senha'] ?? '';

    if ($nome === '' || $usuario === '' || $email === '' || $senha === '') {
        $erro = 'Preencha todos os campos.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';
    } elseif (strlen($senha) < 8) {
        $erro = 'A senha deve ter pelo menos 8 caracteres.';
    } elseif (!hash_equals($senha, $confirmarSenha)) {
        $erro = 'As senhas não conferem.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (nome, usuario, email, senha, perfil)
                 VALUES (:nome, :usuario, :email, :senha, :perfil)'
            );
            $stmt->execute([
                ':nome' => $nome,
                ':usuario' => $usuario,
                ':email' => $email,
                ':senha' => password_hash($senha, PASSWORD_DEFAULT),
                ':perfil' => 'operador'
            ]);
            header('Location: login.php?cadastrado=1');
            exit;
        } catch (PDOException $e) {
            $erro = 'Não foi possível cadastrar. Usuário ou e-mail já estão em uso.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cadastrar usuário - Mercado Subtil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card shadow-lg" style="width:100%;max-width:500px">
        <div class="card-body p-4">
            <h3 class="text-center mb-4">Criar conta</h3>
            <?php if ($erro !== ''): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label" for="nome">Nome completo</label>
                    <input class="form-control" id="nome" name="nome" maxlength="100" required value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="usuario">Usuário</label>
                    <input class="form-control" id="usuario" name="usuario" maxlength="50" required value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">E-mail</label>
                    <input class="form-control" type="email" id="email" name="email" maxlength="100" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="senha">Senha</label>
                    <input class="form-control" type="password" id="senha" name="senha" minlength="8" maxlength="20" required>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="confirmar_senha">Confirmar senha</label>
                    <input class="form-control" type="password" id="confirmar_senha" name="confirmar_senha" minlength="8" maxlength="20" required>
                </div>
                <button class="btn btn-primary w-100" type="submit">Cadastrar</button>
            </form>
            <div class="text-center mt-3">
                <a href="login.php">Voltar ao login</a>
            </div>
        </div>
    </div>
</body>
</html>
