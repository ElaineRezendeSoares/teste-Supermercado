<?php
require 'auth.php';
require 'conexao.php';

$vendas = $pdo->query("SELECT id, data_venda, valor_total FROM vendas ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

$totalGeral = 0;
foreach ($vendas as $v) {
    $totalGeral += (float) $v['valor_total'];
}

$itensPorVenda = [];
$stmtItens = $pdo->query("
    SELECT iv.venda_id, iv.quantidade, iv.preco_unitario, p.nome, p.codigo_barras
    FROM itens_venda iv
    INNER JOIN produtos p ON p.id = iv.produto_id
    ORDER BY iv.id ASC
");
foreach ($stmtItens->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $itensPorVenda[(int)$row['venda_id']][] = $row;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Histórico de Vendas - Mercado Subtil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">Mercado Subtil — Vendas</a>
        <div class="d-flex gap-2">
            <a href="index.php" class="btn btn-outline-light btn-sm">Início</a>
            <a href="produtos.php" class="btn btn-outline-light btn-sm">Produtos</a>
            <a href="pdv.php" class="btn btn-success btn-sm">PDV</a>
        </div>
    </div>
</nav>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h4 class="mb-0">Histórico de Vendas</h4>
        <span class="badge bg-primary fs-6">Total Vendido: R$ <?= number_format($totalGeral, 2, ',', '.') ?></span>
    </div>

    <?php if (empty($vendas)): ?>
        <div class="alert alert-info">Nenhuma venda registrada até o momento. Vá ao PDV e finalize uma venda para testar!</div>
    <?php else: ?>
        <?php foreach ($vendas as $venda): ?>
            <?php $idVenda = (int) $venda['id']; ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <strong>Venda #<?= $idVenda ?></strong>
                        <span class="text-muted ms-2 small"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($venda['data_venda']))) ?></span>
                    </div>
                    <span class="fw-bold text-success">R$ <?= number_format((float)$venda['valor_total'], 2, ',', '.') ?></span>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Produto</th>
                                <th class="text-center">Qtd</th>
                                <th class="text-end">Unitário</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($itensPorVenda[$idVenda] ?? [] as $it): ?>
                            <?php $sub = (int)$it['quantidade'] * (float)$it['preco_unitario']; ?>
                            <tr>
                                <td><?= htmlspecialchars($it['codigo_barras']) ?></td>
                                <td><?= htmlspecialchars($it['nome']) ?></td>
                                <td class="text-center"><?= (int)$it['quantidade'] ?></td>
                                <td class="text-end">R$ <?= number_format((float)$it['preco_unitario'], 2, ',', '.') ?></td>
                                <td class="text-end">R$ <?= number_format($sub, 2, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>