<?php
require 'auth.php';
require 'conexao.php';

$mensagem = '';
$tipoAlerta = 'success';

// Cadastrar novo produto
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cadastrar') {
    $codigo = trim($_POST['codigo_barras'] ?? '');
    $nome = trim($_POST['nome'] ?? '');
    $preco = (float) ($_POST['preco'] ?? 0);
    $estoque = (int) ($_POST['estoque'] ?? 0);

    if ($codigo === '' || $nome === '' || $preco <= 0) {
        $mensagem = 'Preencha código de barras, nome e um preço válido.';
        $tipoAlerta = 'danger';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO produtos (codigo_barras, nome, preco, estoque) VALUES (:codigo, :nome, :preco, :estoque)");
            $stmt->execute([
                ':codigo' => $codigo,
                ':nome' => $nome,
                ':preco' => $preco,
                ':estoque' => $estoque
            ]);
            $mensagem = 'Produto cadastrado com sucesso!';
        } catch (PDOException $e) {
            $mensagem = 'Erro ao cadastrar (verifique se o código de barras já existe).';
            $tipoAlerta = 'danger';
        }
    }
}

// Atualizar estoque rapidamente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'atualizar_estoque') {
    $id = (int) ($_POST['id'] ?? 0);
    $novoEstoque = max(0, (int) ($_POST['estoque'] ?? 0));

    $stmt = $pdo->prepare("UPDATE produtos SET estoque = :estoque WHERE id = :id");
    $stmt->execute([':estoque' => $novoEstoque, ':id' => $id]);
    $mensagem = 'Estoque atualizado!';
}

// Excluir produto
if (isset($_GET['excluir'])) {
    $idExcluir = (int) $_GET['excluir'];
    try {
        $stmt = $pdo->prepare("DELETE FROM produtos WHERE id = :id");
        $stmt->execute([':id' => $idExcluir]);
        $mensagem = 'Produto removido.';
    } catch (PDOException $e) {
        $mensagem = 'Não é possível excluir um produto que já possui vendas registradas.';
        $tipoAlerta = 'warning';
    }
}

// Busca e listagem
$busca = trim($_GET['busca'] ?? '');
if ($busca !== '') {
    $stmt = $pdo->prepare("SELECT * FROM produtos WHERE nome LIKE :busca OR codigo_barras LIKE :busca ORDER BY nome ASC");
    $stmt->execute([':busca' => "%$busca%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM produtos ORDER BY nome ASC");
}
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Produtos e Estoque - Mercado Subtil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="produtos.php">Mercado Subtil — Estoque</a>
        <div class="d-flex gap-2">
            <a href="produtos.php" class="btn btn-outline-light btn-sm">Produtos</a>
            <a href="pdv.php" class="btn btn-success btn-sm">Ir para o PDV</a>
        </div>
    </div>
</nav>

<div class="container">
    <?php if ($mensagem !== ''): ?>
        <div class="alert alert-<?= $tipoAlerta ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($mensagem) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card shadow-sm">
                <div class="card-header fw-bold">Cadastrar Produto</div>
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="acao" value="cadastrar">
                        <div class="mb-2">
                            <label class="form-label">Código de Barras</label>
                            <input type="text" name="codigo_barras" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Nome do Produto</label>
                            <input type="text" name="nome" class="form-control" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Preço (R$)</label>
                            <input type="number" step="0.01" min="0.01" name="preco" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Estoque Inicial</label>
                            <input type="number" min="0" name="estoque" class="form-control" value="0" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Salvar Produto</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="fw-bold">Produtos Cadastrados</span>
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" name="busca" class="form-control form-control-sm" placeholder="Buscar nome ou código..." value="<?= htmlspecialchars($busca) ?>">
                        <button class="btn btn-sm btn-secondary" type="submit">Buscar</button>
                    </form>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>Código</th>
                                <th>Produto</th>
                                <th>Preço</th>
                                <th>Estoque</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($produtos as $p): ?>
                            <?php $estoqueBaixo = ((int)$p['estoque']) <= 10; ?>
                            <tr class="<?= $estoqueBaixo ? 'table-warning' : '' ?>">
                                <td><?= htmlspecialchars($p['codigo_barras']) ?></td>
                                <td>
                                    <?= htmlspecialchars($p['nome']) ?>
                                    <?php if ($estoqueBaixo): ?>
                                        <span class="badge bg-danger ms-1">Estoque baixo</span>
                                    <?php endif; ?>
                                </td>
                                <td>R$ <?= number_format((float)$p['preco'], 2, ',', '.') ?></td>
                                <td style="min-width: 150px;">
                                    <form method="POST" class="d-flex gap-1">
                                        <input type="hidden" name="acao" value="atualizar_estoque">
                                        <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                        <input type="number" name="estoque" min="0" value="<?= (int)$p['estoque'] ?>" class="form-control form-control-sm" style="width: 75px;">
                                        <button type="submit" class="btn btn-sm btn-outline-dark">OK</button>
                                    </form>
                                </td>
                                <td>
                                    <a href="?excluir=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Excluir este produto?')">Excluir</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($produtos)): ?>
                            <tr><td colspan="5" class="text-center text-muted">Nenhum produto encontrado.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>