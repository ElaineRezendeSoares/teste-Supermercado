<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
require 'conexao.php';

if (isset($_GET['sair'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    header('Location: login.php');
    exit;
}

if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';
$sucesso = isset($_GET['cadastrado']) ? 'Cadastro realizado com sucesso! Faça login para continuar.' : '';

if (isset($_GET['erroLogin']) && $_GET['erroLogin'] === 'dadosInvalidos') {
    $erro = 'E-mail ou senha inválidos!';
}

try {
    $totalUsuarios = (int) $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
    if ($totalUsuarios === 0) {
        $senhaInicial = password_hash('12345678', PASSWORD_DEFAULT);
        $stmtSeed = $pdo->prepare("
            INSERT INTO usuarios (nome, usuario, email, senha, perfil)
            VALUES (:nome, :usuario, :email, :senha, :perfil)
        ");
        $stmtSeed->execute([
            ':nome' => 'Administrador Subtil',
            ':usuario' => 'admin',
            ':email' => 'admin@mercadosubtil.com',
            ':senha' => $senhaInicial,
            ':perfil' => 'admin'
        ]);
    }
} catch (PDOException $e) {
    // Segue mesmo se a tabela ainda não estiver criada
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['EMAIL'] ?? '');
    $senha = $_POST['SENHA'] ?? '';

    if ($email === '' || $senha === '') {
        header('Location: login.php?erroLogin=dadosInvalidos');
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, nome, email, senha, perfil FROM usuarios WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($senha, $user['senha'])) {
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = $user['id'];
            $_SESSION['usuario_nome'] = $user['nome'];
            $_SESSION['usuario_email'] = $user['email'];
            $_SESSION['usuario_perfil'] = $user['perfil'];
            header('Location: index.php');
            exit;
        }

        header('Location: login.php?erroLogin=dadosInvalidos');
        exit;
    } catch (PDOException $e) {
        $erro = 'Erro ao consultar usuários no banco. Verifique a tabela usuarios.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Mercado Subtil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
        }
        .login-card {
            width: 100%;
            max-width: 400px;
            border: 0;
            border-radius: 14px;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">
    <div class="card login-card shadow-lg">
        <div class="card-body p-4 p-sm-5">
            <div class="text-center mb-4">
                <span class="badge bg-success-subtle text-success border border-success-subtle mb-2 px-3 py-2 rounded-pill">
                    Mercado Subtil
                </span>
                <h3 class="fw-bold mb-1">Acesso ao Sistema</h3>
                <p class="text-muted small mb-0">Entre para gerenciar estoque e frente de caixa</p>
            </div>

            <?php if ($sucesso !== ''): ?>
                <div class="alert alert-success text-center py-2 small" role="alert">
                    <?= htmlspecialchars($sucesso) ?>
                </div>
            <?php endif; ?>

            <?php if ($erro !== ''): ?>
                <div class="alert alert-warning text-center py-2 small" role="alert">
                    <strong><?= htmlspecialchars($erro) ?></strong>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="mb-3">
                    <label for="EMAIL" class="form-label fw-semibold">E-mail</label>
                    <input
                        type="email"
                        id="EMAIL"
                        name="EMAIL"
                        class="form-control form-control-lg"
                        placeholder="Ex. admin@mercadosubtil.com"
                        value="admin@mercadosubtil.com"
                        minlength="8"
                        maxlength="100"
                        required
                        autofocus
                    >
                </div>

                <div class="mb-4">
                    <label for="SENHA" class="form-label fw-semibold">Senha</label>
                    <input
                        type="password"
                        id="SENHA"
                        name="SENHA"
                        class="form-control form-control-lg"
                        placeholder="********"
                        value="12345678"
                        minlength="8"
                        maxlength="20"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
                    Entrar
                </button>
            </form>

            <hr class="my-4">

            <div class="text-center small">
                <p class="text-muted mb-0">
                    Ainda não possui um cadastro?
                    <a href="cadastrar.php" class="fw-semibold text-decoration-none">Clique aqui!</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>