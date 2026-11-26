<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php?aviso=1&redirect=pagamento.php");
    exit;
}

if (empty($_SESSION['carrinho'])) {
    header("Location: index.php");
    exit;
}

// Remover item completamente
if (isset($_GET['remover'])) {
    $idRemover = (int)$_GET['remover'];
    unset($_SESSION['carrinho'][$idRemover]);
    header("Location: pagamento.php");
    exit;
}

// Aumentar ou diminuir quantidade
if (isset($_GET['acao']) && isset($_GET['id'])) {
    $idItem = (int)$_GET['id'];
    if (isset($_SESSION['carrinho'][$idItem])) {
        $stmtUn = $pdo->prepare("SELECT tipo_unidade FROM produtos WHERE id = ?");
        $stmtUn->execute([$idItem]);
        $prod = $stmtUn->fetch(PDO::FETCH_ASSOC);
        
        $passo = ($prod && strtoupper($prod['tipo_unidade']) === 'KG') ? 0.1 : 1;

        if ($_GET['acao'] === 'mais') {
            $_SESSION['carrinho'][$idItem] += $passo;
        } elseif ($_GET['acao'] === 'menos') {
            $_SESSION['carrinho'][$idItem] = round($_SESSION['carrinho'][$idItem] - $passo, 3);
            if ($_SESSION['carrinho'][$idItem] <= 0) {
                unset($_SESSION['carrinho'][$idItem]);
            }
        }
    }
    header("Location: pagamento.php");
    exit;
}

$ids = implode(',', array_keys($_SESSION['carrinho']));
$stmt = $pdo->query("SELECT * FROM produtos WHERE id IN ($ids)");
$produtosCarrinho = $stmt->fetchAll(PDO::FETCH_ASSOC);

$itensResumo = [];
$valorProdutos = 0;

foreach ($produtosCarrinho as $p) {
    $qtd = $_SESSION['carrinho'][$p['id']];
    $subtotal = $p['preco'] * $qtd;
    $valorProdutos += $subtotal;

    $itensResumo[] = [
        'id' => $p['id'],
        'nome' => $p['nome'],
        'preco' => $p['preco'],
        'unidade' => $p['tipo_unidade'],
        'quantidade' => $qtd,
        'subtotal' => $subtotal
    ];
}

// Definição do Frete Fixo de R$ 5,00
$valorFrete = 5.00;
$valorTotal = $valorProdutos + $valorFrete;

$pedidoConcluido = false;
$erro = '';

$rua = '';
$numero = '';
$bairro = '';
$complemento = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['finalizar_pedido'])) {
    $formaPagamento = trim($_POST['forma_pagamento'] ?? '');
    $rua            = trim($_POST['rua'] ?? '');
    $numero         = trim($_POST['numero'] ?? '');
    $bairro         = trim($_POST['bairro'] ?? '');
    $complemento    = trim($_POST['complemento'] ?? '');
    $usuarioId      = $_SESSION['usuario_id'];

    if ($rua === '' || $numero === '' || $bairro === '') {
        $erro = "Por favor, preencha o endereço completo (Rua, Número e Bairro) antes de confirmar o pedido.";
    } elseif ($formaPagamento === '') {
        $erro = "Por favor, selecione uma forma de pagamento.";
    } else {
        $enderecoCompleto = "$rua, nº $numero - Bairro: $bairro";
        if ($complemento !== '') {
            $enderecoCompleto .= " ($complemento)";
        }

        try {
            $pdo->beginTransaction();

            $stmtPedido = $pdo->prepare("INSERT INTO pedidos (usuario_id, status, forma_pagamento, endereco_entrega, frete, valor_total_estimado) VALUES (?, 'Recebido', ?, ?, ?, ?)");
            $stmtPedido->execute([$usuarioId, $formaPagamento, $enderecoCompleto, $valorFrete, $valorTotal]);
            $pedidoId = $pdo->lastInsertId();

            $stmtItem = $pdo->prepare("INSERT INTO itens_pedido (pedido_id, produto_id, quantidade_pedida) VALUES (?, ?, ?)");
            foreach ($itensResumo as $item) {
                $stmtItem->execute([$pedidoId, $item['id'], $item['quantidade']]);
            }

            $pdo->commit();
            $_SESSION['carrinho'] = [];
            $pedidoConcluido = true;
        } catch (Exception $e) {
            $pdo->rollBack();
            $erro = "Erro ao salvar pedido: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Pagamento - Mercado São João</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background-color: #f4f6f8; }
        header {
            background-color: #0a192f;
            padding: 20px;
            text-align: center;
        }
        .logo {
            color: #e63946;
            font-size: 2rem;
            font-weight: bold;
            text-decoration: underline;
            text-decoration-color: #ffffff;
            text-underline-offset: 6px;
        }
        .container {
            max-width: 800px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .cliente-info {
            background-color: #f1f5f9;
            padding: 12px 18px;
            border-radius: 12px;
            margin-bottom: 20px;
            color: #1e293b;
            font-size: 15px;
        }
        .alerta-erro {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #f87171;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: bold;
        }
        h2 { color: #0a192f; margin-bottom: 15px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        th { background-color: #f8fafc; color: #334155; }
        
        .controle-qtd { display: flex; align-items: center; gap: 8px; }
        .btn-qtd {
            display: inline-block;
            width: 26px;
            height: 26px;
            line-height: 24px;
            text-align: center;
            background-color: #e2e8f0;
            color: #0a192f;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
        }
        .btn-qtd:hover { background-color: #cbd5e1; }
        .btn-remover { color: #d90429; text-decoration: none; font-weight: bold; font-size: 14px; }
        .btn-remover:hover { text-decoration: underline; }
        
        .resumo-valores {
            text-align: right;
            margin-bottom: 25px;
            padding: 15px 20px;
            background-color: #f8fafc;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
        }
        .linha-valor {
            font-size: 1rem;
            color: #475569;
            margin-bottom: 6px;
        }
        .total-final {
            font-size: 1.4rem;
            font-weight: bold;
            color: #0a192f;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid #cbd5e1;
        }

        .box-endereco {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
        }
        .grid-endereco {
            display: grid;
            grid-template-columns: 3fr 1fr;
            gap: 12px;
            margin-top: 12px;
        }
        .grid-endereco-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 12px;
        }
        .campo-grupo label {
            display: block;
            font-size: 13px;
            font-weight: bold;
            color: #334155;
            margin-bottom: 5px;
        }
        .campo-grupo input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 15px;
        }
        .campo-grupo input:focus {
            outline: none;
            border-color: #0a192f;
        }

        .opcoes-pagamento {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }
        .opcao-card {
            flex: 1;
            border: 2px solid #cbd5e1;
            border-radius: 15px;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            font-weight: bold;
            color: #1e293b;
        }
        .opcao-card input { margin-right: 8px; }
        .opcao-card:hover { border-color: #0a192f; background: #f8fafc; }

        .acoes { display: flex; justify-content: space-between; align-items: center; }
        .btn-voltar { text-decoration: none; color: #475569; font-weight: bold; }
        .btn-confirmar {
            background-color: #d90429;
            color: white;
            border: none;
            padding: 14px 28px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-confirmar:hover { background-color: #b00321; }
        .sucesso { text-align: center; padding: 30px; }
        .sucesso h2 { color: #2b9348; }
        .resumo-endereco-sucesso {
            background-color: #f1f5f9;
            padding: 12px 18px;
            border-radius: 12px;
            display: inline-block;
            margin: 10px 0 20px;
            color: #1e293b;
        }
    </style>
</head>
<body>

<header>
    <div class="logo">Mercado São João</div>
</header>

<div class="container">
    <?php if ($pedidoConcluido): ?>
        <div class="sucesso">
            <h2>✅ Pedido #<?= $pedidoId ?> realizado com sucesso!</h2>
            <p style="margin: 15px 0 5px; color: #475569;">Obrigado pela compra, <strong><?= htmlspecialchars($_SESSION['usuario_nome']) ?></strong>! Seu pedido foi enviado para separação.</p>
            <div class="resumo-endereco-sucesso">
                📍 <strong>Endereço de Entrega:</strong> <?= htmlspecialchars($enderecoCompleto) ?>
            </div>
            <br>
            <a href="index.php" class="btn-confirmar" style="display: inline-block; text-decoration: none; margin-top: 10px;">Voltar para a Loja</a>
        </div>
    <?php else: ?>
        <div class="cliente-info">
            👤 Comprando como: <strong><?= htmlspecialchars($_SESSION['usuario_nome']) ?></strong>
        </div>

        <?php if ($erro !== ''): ?>
            <div class="alerta-erro">⚠️ <?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>

        <h2>Resumo do seu Pedido</h2>
        
        <table>
            <thead>
                <tr>
                    <th>Produto</th>
                    <th>Quantidade</th>
                    <th>Valor Unit.</th>
                    <th>Subtotal</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($itensResumo as $item): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($item['nome']) ?></strong></td>
                    <td>
                        <div class="controle-qtd">
                            <a href="pagamento.php?acao=menos&id=<?= $item['id'] ?>" class="btn-qtd">-</a>
                            <span>
                                <?php 
                                    $qtdFormatada = strtoupper($item['unidade']) === 'KG' 
                                        ? number_format($item['quantidade'], 3, ',', '.') 
                                        : (int)$item['quantidade'];
                                    echo $qtdFormatada . ' ' . htmlspecialchars($item['unidade']);
                                ?>
                            </span>
                            <a href="pagamento.php?acao=mais&id=<?= $item['id'] ?>" class="btn-qtd">+</a>
                        </div>
                    </td>
                    <td>R$ <?= number_format($item['preco'], 2, ',', '.') ?></td>
                    <td><strong>R$ <?= number_format($item['subtotal'], 2, ',', '.') ?></strong></td>
                    <td><a href="pagamento.php?remover=<?= $item['id'] ?>" class="btn-remover">🗑️ Remover</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="resumo-valores">
            <div class="linha-valor">Subtotal dos Produtos: R$ <?= number_format($valorProdutos, 2, ',', '.') ?></div>
            <div class="linha-valor">Taxa de Entrega (Frete): R$ <?= number_format($valorFrete, 2, ',', '.') ?></div>
            <div class="total-final">Total a Pagar: R$ <?= number_format($valorTotal, 2, ',', '.') ?></div>
        </div>

        <form method="POST" action="pagamento.php">
            <div class="box-endereco">
                <h3 style="color: #0a192f;">📍 Endereço de Entrega (Obrigatório)</h3>
                
                <div class="grid-endereco">
                    <div class="campo-grupo">
                        <label for="rua">Rua / Avenida *</label>
                        <input type="text" id="rua" name="rua" placeholder="Ex: Rua XV de Novembro" value="<?= htmlspecialchars($rua) ?>" required>
                    </div>
                    <div class="campo-grupo">
                        <label for="numero">Número *</label>
                        <input type="text" id="numero" name="numero" placeholder="Ex: 123" value="<?= htmlspecialchars($numero) ?>" required>
                    </div>
                </div>

                <div class="grid-endereco-2">
                    <div class="campo-grupo">
                        <label for="bairro">Bairro *</label>
                        <input type="text" id="bairro" name="bairro" placeholder="Ex: Centro" value="<?= htmlspecialchars($bairro) ?>" required>
                    </div>
                    <div class="campo-grupo">
                        <label for="complemento">Complemento / Referência (Opcional)</label>
                        <input type="text" id="complemento" name="complemento" placeholder="Ex: Apto 202, Casa azul..." value="<?= htmlspecialchars($complemento) ?>">
                    </div>
                </div>
            </div>

            <h3 style="margin-bottom: 12px; color: #1e293b;">Escolha a forma de pagamento:</h3>
            <div class="opcoes-pagamento">
                <label class="opcao-card">
                    <input type="radio" name="forma_pagamento" value="Pix" required> 📱 Pix
                </label>
                <label class="opcao-card">
                    <input type="radio" name="forma_pagamento" value="Cartão" required> 💳 Cartão
                </label>
                <label class="opcao-card">
                    <input type="radio" name="forma_pagamento" value="Dinheiro" required> 💵 Dinheiro
                </label>
            </div>

            <div class="acoes">
                <a href="index.php" class="btn-voltar">⬅ Continuar Comprando</a>
                <button type="submit" name="finalizar_pedido" class="btn-confirmar">Confirmar Pedido</button>
            </div>
        </form>
    <?php endif; ?>
</div>

</body>
</html>
