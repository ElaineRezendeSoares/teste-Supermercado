<?php
require 'auth.php';
require 'conexao.php';

$totalProdutos = (int) $pdo->query("SELECT COUNT(*) FROM produtos")->fetchColumn();
$estoqueBaixo = (int) $pdo->query("SELECT COUNT(*) FROM produtos WHERE estoque <= 10")->fetchColumn();
$qtdVendas = (int) $pdo->query("SELECT COUNT(*) FROM vendas")->fetchColumn();
$faturamento = (float) $pdo->query("SELECT COALESCE(SUM(valor_total), 0) FROM vendas")->fetchColumn();
$nomeUsuario = $_SESSION['usuario_nome'] ?? 'Operador';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Painel - Mercado Subtil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">Mercado Subtil — Sistema de Gestão</a>
        <div class="d-flex align-items-center gap-2">
            <span class="text-light small me-2"><?= htmlspecialchars($nomeUsuario) ?></span>
            <a href="login.php?sair=1" class="btn btn-outline-warning btn-sm">Sair</a>
        </div>
    </div>
</nav>

<div class="container">
    <h4 class="mb-4">Resumo Operacional</h4>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Produtos Cadastrados</div>
                    <div class="fs-3 fw-bold"><?= $totalProdutos ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Alerta Estoque Baixo (≤ 10)</div>
                    <div class="fs-3 fw-bold text-danger"><?= $estoqueBaixo ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Vendas Realizadas</div>
                    <div class="fs-3 fw-bold"><?= $qtdVendas ?></div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <div class="text-muted small">Total Vendido</div>
                    <div class="fs-3 fw-bold text-success">R$ <?= number_format($faturamento, 2, ',', '.') ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="card-title">Frente de Caixa (PDV)</h5>
                        <p class="card-text text-muted small">Bipe produtos, monte o carrinho, finalize vendas e dê baixa automática no estoque.</p>
                    </div>
                    <a href="pdv.php" class="btn btn-success mt-3">Abrir PDV</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="card-title">Produtos e Estoque</h5>
                        <p class="card-text text-muted small">Cadastre novos itens, busque por nome/código, ajuste quantidades e veja alertas.</p>
                    </div>
                    <a href="produtos.php" class="btn btn-primary mt-3">Gerenciar Estoque</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div>
                        <h5 class="card-title">Histórico de Vendas</h5>
                        <p class="card-text text-muted small">Consulte vendas concluídas, valores totais e os itens vendidos em cada cupom.</p>
                    </div>
                    <a href="vendas.php" class="btn btn-dark mt-3">Ver Vendas</a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>