<?php
header('Content-Type: application/json; charset=utf-8');
session_start();

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['sucesso' => false, 'mensagem' => 'Faça login para continuar.']);
    exit;
}

require 'conexao.php';

$acao = $_GET['acao'] ?? '';

// 1. Buscar produto pelo código de barras
if ($acao === 'buscar') {
    $codigo = trim($_GET['codigo'] ?? '');
    if ($codigo === '') {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Informe o código do produto.']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT * FROM produtos WHERE codigo_barras = ?");
    $stmt->execute([$codigo]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($produto) {
        echo json_encode(['sucesso' => true, 'produto' => $produto]);
    } else {
        echo json_encode(['sucesso' => false, 'mensagem' => 'Produto não encontrado!']);
    }
    exit;
}

// 2. Finalizar venda e dar baixa automática no estoque
if ($acao === 'finalizar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = json_decode(file_get_contents('php://input'), true);
    $itens = is_array($dados['itens'] ?? null) ? $dados['itens'] : [];

    $formaPagamento = trim($dados['forma_pagamento'] ?? 'Dinheiro');
    $formasPermitidas = ['Dinheiro', 'PIX', 'Cartão de Débito', 'Cartão de Crédito'];
    if (!in_array($formaPagamento, $formasPermitidas, true)) {
        $formaPagamento = 'Dinheiro';
    }

    if (empty($itens)) {
        echo json_encode(['sucesso' => false, 'mensagem' => 'O carrinho está vazio.']);
        exit;
    }

    $quantidades = [];
    foreach ($itens as $item) {
        $id = filter_var($item['id'] ?? null, FILTER_VALIDATE_INT);
        $qtd = filter_var($item['qtd'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1 || $qtd === false || $qtd < 1) {
            echo json_encode(['sucesso' => false, 'mensagem' => 'Itens inválidos no carrinho.']);
            exit;
        }
        $quantidades[$id] = ($quantidades[$id] ?? 0) + $qtd;
    }

    try {
        $pdo->beginTransaction();
        $total = 0.0;
        $produtosVenda = [];

        $stmtProduto = $pdo->prepare("SELECT id, nome, preco, estoque FROM produtos WHERE id = ? FOR UPDATE");
        $stmtEstoque = $pdo->prepare("UPDATE produtos SET estoque = estoque - ? WHERE id = ? AND estoque >= ?");
        $stmtItem = $pdo->prepare("INSERT INTO itens_venda (venda_id, produto_id, quantidade, preco_unitario) VALUES (?, ?, ?, ?)");

        foreach ($quantidades as $id => $qtd) {
            $stmtProduto->execute([$id]);
            $produto = $stmtProduto->fetch(PDO::FETCH_ASSOC);
            if (!$produto) {
                throw new Exception('Produto não encontrado.');
            }
            if ((int) $produto['estoque'] < $qtd) {
                throw new Exception('Estoque insuficiente para: ' . $produto['nome']);
            }

            $stmtEstoque->execute([$qtd, $id, $qtd]);
            if ($stmtEstoque->rowCount() !== 1) {
                throw new Exception('Não foi possível atualizar o estoque de: ' . $produto['nome']);
            }

            $preco = (float) $produto['preco'];
            $total += $preco * $qtd;
            $produtosVenda[] = [$id, $qtd, $preco];
        }

        $stmtVenda = $pdo->prepare("INSERT INTO vendas (valor_total, forma_pagamento) VALUES (?, ?)");
        $stmtVenda->execute([round($total, 2), $formaPagamento]);
        $vendaId = (int) $pdo->lastInsertId();

        foreach ($produtosVenda as $itemVenda) {
            $stmtItem->execute([$vendaId, $itemVenda[0], $itemVenda[1], $itemVenda[2]]);
        }

        $pdo->commit();
        echo json_encode(['sucesso' => true, 'venda_id' => $vendaId]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['sucesso' => false, 'mensagem' => $e->getMessage()]);
    }
    exit;
}

http_response_code(404);
echo json_encode(['sucesso' => false, 'mensagem' => 'Ação inválida.']);