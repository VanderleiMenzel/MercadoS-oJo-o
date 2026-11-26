<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php?aviso=1&redirect=pedidos.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM pedidos WHERE usuario_id = ? ORDER BY id DESC");
$stmt->execute([$_SESSION['usuario_id']]);
$pedidos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Pedidos — Mercado São João</title>
    <link rel="stylesheet" href="estilo.css">
</head>
<body>

<header class="topo-azul">
    <div class="topo-container">
        <a href="index.php" class="logo-mercado">Mercado São João</a>
        <a href="index.php" class="link-meus-pedidos">← Voltar para a loja</a>
    </div>
</header>

<main class="container">
    <h1 class="titulo-pagina">Meus Pedidos Realizados</h1>

    <?php if (isset($_GET['sucesso'])): ?>
        <div style="background:#dcfce7; color:#166534; padding:16px 20px; border-radius:16px; margin-bottom:24px; font-weight:700;">
            Pedido confirmado com sucesso! Já estamos separando suas compras.
        </div>
        <script>
            sessionStorage.removeItem('carrinho_sao_joao');
        </script>
    <?php endif; ?>

    <?php if (empty($pedidos)): ?>
        <div class="painel-curvo" style="text-align:center; color:#6b7280;">
            Você ainda não fez nenhum pedido.
        </div>
    <?php else: ?>
        <div class="grid-itens">
            <?php foreach ($pedidos as $ped): ?>
                <?php
                $stmtItens = $pdo->prepare("
                    SELECT ip.*, p.nome, p.tipo_unidade, p.preco
                    FROM itens_pedido ip
                    JOIN produtos p ON ip.produto_id = p.id
                    WHERE ip.pedido_id = ?
                ");
                $stmtItens->execute([$ped['id']]);
                $itens = $stmtItens->fetchAll();
                ?>
                <div class="card-curvo">
                    <div class="card-topo">
                        <span class="item-nome">Pedido #<?= $ped['id'] ?></span>
                        <span class="badge-tipo badge-un"><?= htmlspecialchars($ped['status']) ?></span>
                    </div>

                    <div style="background:#f8fafc; border:1px solid #e2e8f0; padding:8px 12px; border-radius:10px; margin:8px 0; font-size:0.85rem; color:#334155;">
                        📍 <strong>Entrega:</strong> <?= htmlspecialchars($ped['endereco_entrega'] ?? 'Não informado') ?>
                    </div>

                    <ul class="lista-resumo-pedido" style="margin: 10px 0;">
                        <?php foreach ($itens as $it): ?>
                            <?php $ehKg = ($it['tipo_unidade'] === 'KG'); ?>
                            <li class="linha-item-pedido" style="padding: 8px 0;">
                                <div>
                                    <strong><?= htmlspecialchars($it['nome']) ?></strong>
                                    <div style="font-size:0.8rem; color:#6b7280;">
                                        <?= number_format($it['quantidade_pedida'], $ehKg ? 3 : 0, ',', '.') ?> <?= $ehKg ? 'kg' : 'un' ?>
                                    </div>
                                </div>
                                <span style="font-weight:700;">
                                    R$ <?= number_format($it['preco'] * $it['quantidade_pedida'], 2, ',', '.') ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <div style="margin-top:auto; padding-top:12px; border-top:1px solid #e5e7eb; font-size:0.88rem;">
                        <div style="display:flex; justify-content:space-between; color:#4b5563;">
                            <span>Pagamento: <strong><?= htmlspecialchars($ped['forma_pagamento']) ?></strong></span>
                            <span>Frete: R$ <?= number_format($ped['frete'], 2, ',', '.') ?></span>
                        </div>
                        <div style="display:flex; justify-content:space-between; font-size:1.15rem; font-weight:800; color:#0b1d3a; margin-top:6px;">
                            <span>Total</span>
                            <span>R$ <?= number_format($ped['valor_total_estimado'], 2, ',', '.') ?></span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

</body>
</html>
