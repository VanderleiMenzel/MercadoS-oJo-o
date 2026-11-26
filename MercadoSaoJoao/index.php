<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['carrinho'])) {
    $_SESSION['carrinho'] = [];
}
// Codigo Do carrinho para adiocinar os itens nele
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar'])) {
    $id = (int)$_POST['produto_id'];
    $qtd = (float)$_POST['quantidade'];

    if ($qtd > 0) {
        if (isset($_SESSION['carrinho'][$id])) {
            $_SESSION['carrinho'][$id] += $qtd;
        } else {
            $_SESSION['carrinho'][$id] = $qtd;
        }
    }
    
    $redirect = "index.php";
    if (!empty($_POST['setor_atual'])) {
        $redirect .= "?setor=" . urlencode($_POST['setor_atual']);
    }
    header("Location: $redirect");
    exit;
}
// Codigo que permite que voce tire os itens que voce nao quiser no carrinho
if (isset($_GET['remover_carrinho'])) {
    $idRemover = (int)$_GET['remover_carrinho'];
    unset($_SESSION['carrinho'][$idRemover]);
    header("Location: index.php");
    exit;
}
// Permite voce limpar o carrinho inteiro, um botao para ser mais rapido em caso de arrenpendimento
if (isset($_GET['limpar_carrinho'])) {
    $_SESSION['carrinho'] = [];
    header("Location: index.php");
    exit;
}
// botão de busca para facilitar caso queira um item em expecifico
function gerarLinkPagina($numPagina, $setor, $busca) {
    $query = ['pagina' => $numPagina];
    if ($setor !== '') $query['setor'] = $setor;
    if ($busca !== '') $query['busca'] = $busca;
    return 'index.php?' . http_build_query($query);
}

$busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';
$setor = isset($_GET['setor']) ? trim($_GET['setor']) : '';
$pagina_atual = isset($_GET['pagina']) ? max(1, (int)$_GET['pagina']) : 1;
// As setas que permite você ver a proxima pagina de alimentos do mercado, evitando que sobrecarregue o site e fique muito extenso
$itens_por_pagina = 12;
$offset = ($pagina_atual - 1) * $itens_por_pagina;
// Codigo dos setores que foi usado para acelerar o processo de busca caso alguem queira apenas um setor em vez de procurar
$setores_disponiveis = [
    ''             => 'Todos os Setores',
    'acougue'     => 'Açougue',
    'refrigerados' => 'Refrigerados',
    'enlatados'    => 'Enlatados',
    'hortifruti'   => 'Hortifrúti',
    'mercearia'    => 'Mercearia'
];
// Codigo exige que o produtor tenha o estoque maior que 0 para aparecer, para evitar que o item seja pedido sem ter um
$condicoes = "WHERE estoque > 0";
$params = [];

// Em vez do cliente ter que pesquisar pelo nome inteiro certo, esse codigo permite com que ele possa colocar as inicias e aparecer opções
if ($busca !== '') {
    $condicoes .= " AND nome LIKE :busca";
    $params['busca'] = "%$busca%";
}
// ele verifica se o usuario esta em algum setor para evitar de quando ele buscar na barra de busca aparecer itens de outros setores 
if ($setor !== '' && array_key_exists($setor, $setores_disponiveis)) {
    $condicoes .= " AND setor = :setor";
    $params['setor'] = $setor;
}
// Codigo que limite a quantidade de itens que aparece na pagina, com ajudas das setas para evitar que o site fique travado
$stmtTotal = $pdo->prepare("SELECT COUNT(*) FROM produtos $condicoes");
$stmtTotal->execute($params);
$total_produtos = (int)$stmtTotal->fetchColumn();
$total_paginas = max(1, (int)ceil($total_produtos / $itens_por_pagina));
// Organiza os produtos em ordem alfabetica e limita a pagina para 12 items
$sql = "SELECT * FROM produtos $condicoes ORDER BY nome ASC LIMIT :limite OFFSET :offset";
$stmt = $pdo->prepare($sql);
foreach ($params as $chave => $valor) {
    $stmt->bindValue(":$chave", $valor);
}
$stmt->bindValue(':limite', $itens_por_pagina, PDO::PARAM_INT);

// Diz quantos produtos o banco deve pular antes de começar a pegar os 12
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();

// Executa e busca o resultado pronto em formato de lista
$produtos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Quantidade toal de itens no carrinho
$total_itens = count($_SESSION['carrinho']);
$valor_estimado = 0;
$itens_carrinho_detalhes = [];

//codigo inteiro que calcula o valor de todos os itens que estão no carrinho
if ($total_itens > 0) {
$ids = implode(',', array_keys($_SESSION['carrinho']));
$stmtCart = $pdo->query("SELECT id, nome, preco, tipo_unidade FROM produtos WHERE id IN ($ids)");
while ($row = $stmtCart->fetch(PDO::FETCH_ASSOC)) {

//Valor total da compra
$qtd = $_SESSION['carrinho'][$row['id']]; 
$subtotal = $row['preco'] * $qtd;
$valor_estimado += $subtotal;

//Todos os itens que estão no carrinhp incluindo o valor
$itens_carrinho_detalhes[] = [
            'id' => $row['id'],
            'nome' => $row['nome'],
            'unidade' => $row['tipo_unidade'],
            'qtd' => $qtd,
            'subtotal' => $subtotal
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mercado São João</title> 
    <style>  /* Em geral seria tudo sobre a estetica do site junto com a localização que cada um esta, tudo para deixar o site bem mas bonito e muito menos confuso, ajudando clientes a se localizar melhor */
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Arial, sans-serif; }
        body { background-color: #f4f6f8; padding-bottom: 90px; }
        header { background-color: #0a192f; padding: 20px; text-align: center; box-shadow: 0 4px 10px rgba(0,0,0,0.2); position: relative; }
        .user-bar { display: flex; justify-content: flex-end; max-width: 1100px; margin: 0 auto 10px; color: white; font-size: 14px; }
        .user-bar a { color: #ffffff; background-color: #d90429; padding: 6px 14px; border-radius: 20px; text-decoration: none; font-weight: bold; margin-left: 10px; }
        .user-bar a.sair { background-color: #334155; }
        .logo { color: #e63946; font-size: 2.5rem; font-weight: bold; text-decoration: underline; text-decoration-color: #ffffff; text-underline-offset: 8px; display: inline-block; margin-bottom: 20px; }
        .search-container { max-width: 600px; margin: 0 auto; }
        .search-form { display: flex; background: #ffffff; border-radius: 50px; padding: 6px 15px; box-shadow: 0 2px 6px rgba(0,0,0,0.2); }
        .search-form input { flex: 1; border: none; outline: none; font-size: 16px; padding: 8px 12px; border-radius: 50px; }
        .search-form button { background: transparent; border: none; cursor: pointer; font-size: 18px; padding: 0 10px; color: #555; }
        .setores-bar { background-color: #ffffff; padding: 14px 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); display: flex; justify-content: center; flex-wrap: wrap; gap: 10px; }
        .btn-setor { text-decoration: none; color: #1e293b; background-color: #e2e8f0; padding: 8px 18px; border-radius: 20px; font-size: 14px; font-weight: bold; transition: all 0.2s; }
        .btn-setor:hover { background-color: #cbd5e1; }
        .btn-setor.ativo { background-color: #d90429; color: #ffffff; box-shadow: 0 2px 6px rgba(217, 4, 41, 0.3); }
        
        .container { max-width: 1100px; margin: 20px auto 30px; padding: 0 20px; display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 20px; }
        .card { background: #ffffff; border-radius: 20px; padding: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); display: flex; flex-direction: column; justify-content: space-between; transition: transform 0.2s; }
        .card:hover { transform: translateY(-4px); }
        .badges-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; gap: 5px; flex-wrap: wrap; }
        .badge-unidade { background: #e2e8f0; color: #1e293b; font-size: 11px; font-weight: bold; padding: 4px 10px; border-radius: 12px; }
        .badge-setor { background: #dbeafe; color: #1e40af; font-size: 11px; font-weight: bold; padding: 4px 10px; border-radius: 12px; }
        .card h3 { font-size: 1.15rem; color: #1e293b; margin-bottom: 8px; }
        .preco { font-size: 1.4rem; font-weight: bold; color: #0a192f; margin-bottom: 15px; }
        .preco span { font-size: 0.9rem; color: #64748b; font-weight: normal; }
        
        .form-add { display: flex; flex-direction: column; gap: 8px; width: 100%; }
        .btn-add { width: 100%; background-color: #d90429; color: white; border: none; padding: 11px; border-radius: 12px; font-weight: bold; font-size: 15px; cursor: pointer; transition: background 0.2s; }
        .btn-add:hover { background-color: #b00321; }
        .input-qtd { width: 100%; padding: 9px; border: 1px solid #cbd5e1; border-radius: 12px; font-size: 15px; text-align: center; background-color: #f8fafc; font-weight: bold; color: #1e293b; }
        .input-qtd:focus { outline: none; border-color: #d90429; background-color: #ffffff; }

        .barra-carrinho { position: fixed; bottom: 0; left: 0; width: 100%; background-color: #0a192f; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 -4px 12px rgba(0,0,0,0.2); z-index: 900; }
        .acoes-barra { display: flex; gap: 10px; align-items: center; }
        .btn-ver-carrinho { background-color: #334155; color: white; border: none; padding: 12px 18px; border-radius: 12px; font-weight: bold; font-size: 15px; cursor: pointer; }
        .btn-ver-carrinho:hover { background-color: #475569; }
        .btn-pagamento { background-color: #2b9348; color: white; text-decoration: none; padding: 12px 24px; border-radius: 12px; font-weight: bold; font-size: 16px; }
        .btn-pagamento:hover { background-color: #237a3b; }
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 1000; justify-content: center; align-items: center; padding: 20px; }
        .modal-carrinho { background: white; width: 100%; max-width: 500px; border-radius: 20px; padding: 25px; max-height: 80vh; overflow-y: auto; box-shadow: 0 10px 25px rgba(0,0,0,0.3); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #e2e8f0; }
        .btn-fechar { background: none; border: none; font-size: 22px; cursor: pointer; color: #64748b; }
        .item-lista-carrinho { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #f1f5f9; }
        .btn-remover-item { background-color: #fee2e2; color: #d90429; padding: 6px 12px; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: bold; }
        .btn-remover-item:hover { background-color: #fecaca; }

        .paginacao { max-width: 1100px; display: flex; justify-content: center; align-items: center; gap: 10px; margin: 25px auto; padding: 0 20px; flex-wrap: wrap; }
        .btn-pag { background-color: #ffffff; color: #0a192f; border: 1px solid #cbd5e1; padding: 10px 16px; border-radius: 12px; text-decoration: none; font-weight: bold; font-size: 15px; transition: all 0.2s; }
        .btn-pag:hover { background-color: #0a192f; color: #ffffff; border-color: #0a192f; }
        .btn-pag.ativo { background-color: #d90429; color: #ffffff; border-color: #d90429; }
        .btn-pag.desativado { background-color: #e2e8f0; color: #94a3b8; pointer-events: none; border-color: #e2e8f0; }
    </style>
</head>

<body>  
<header> 
    <div class="user-bar"> <!-- Mensagem para usuario e o botão de pedido junto com logout e login -->
        <?php if (isset($_SESSION['usuario_id'])): ?>
            <span style="padding-top: 6px;">Olá, <strong><?php echo htmlspecialchars($_SESSION['usuario_nome']); ?></strong>!</span>
            <a href="pedidos.php" style="background-color: #1e293b;">Meus Pedidos</a>
            <a href="logout.php" class="sair">Sair</a>
        <?php else: ?>
            <a href="login.php">Entrar / Cadastrar</a>
        <?php endif; ?>
    </div>
    <!-- Logo e barra de pesquisa do mercado -->
    <div class="logo">Mercado São João</div>
    <div class="search-container">
        <form class="search-form" method="GET" action="index.php">
            <?php if ($setor !== ''): ?>
                <input type="hidden" name="setor" value="<?php echo htmlspecialchars($setor); ?>">
            <?php endif; ?>
            <input type="text" name="busca" placeholder="Pesquisar no Mercado São João (ex: Arroz, Banana...)" value="<?php echo htmlspecialchars($busca); ?>">
            <button type="submit">Buscar</button>
        </form>
    </div>
</header>
<!-- Barra de botões para filtrar os setores do mercado -->
<nav class="setores-bar">
    <?php foreach ($setores_disponiveis as $chave => $nomeSetor): ?>
        <?php 
            $classeAtiva = ($setor === $chave) ? 'ativo' : '';
            $link = ($chave === '') ? 'index.php' : 'index.php?setor=' . urlencode($chave);
        ?>
        <a href="<?php echo $link; ?>" class="btn-setor <?php echo $classeAtiva; ?>">
            <?php echo htmlspecialchars($nomeSetor); ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($total_paginas > 1): ?>
    <div class="paginacao">
        <a href="<?php echo gerarLinkPagina($pagina_atual - 1, $setor, $busca); ?>" 
           class="btn-pag <?php echo ($pagina_atual <= 1) ? 'desativado' : ''; ?>">
            &larr; Anterior
        </a>

        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
            <a href="<?php echo gerarLinkPagina($i, $setor, $busca); ?>" 
               class="btn-pag <?php echo ($i === $pagina_atual) ? 'ativo' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>

        <a href="<?php echo gerarLinkPagina($pagina_atual + 1, $setor, $busca); ?>" 
           class="btn-pag <?php echo ($pagina_atual >= $total_paginas) ? 'desativado' : ''; ?>">
            Próxima &rarr;
        </a>
    </div>
<?php endif; ?>

<div class="container">
    <?php if (count($produtos) > 0): ?>
        <?php foreach ($produtos as $p): ?>
            <?php 
                $isKg = strtoupper($p['tipo_unidade']) === 'KG';
                $step = $isKg ? '0.1' : '1';
                $min  = $isKg ? '0.1' : '1';
                $valPadrao = $isKg ? '0.5' : '1';
                $textoUnidade = $isKg ? 'Por Quilo (KG)' : 'Unidade (UN)';
                
                $chaveSetor = $p['setor'] ?? 'mercearia';
                $nomeSetorCard = $setores_disponiveis[$chaveSetor] ?? ucfirst($chaveSetor);
            ?>
            <div class="card">
                <div>
                    <div class="badges-row">
                        <span class="badge-unidade"><?php echo $textoUnidade; ?></span>
                        <span class="badge-setor"><?php echo htmlspecialchars($nomeSetorCard); ?></span>
                    </div>
                    <h3><?php echo htmlspecialchars($p['nome']); ?></h3>
                    <div class="preco">
                        R$ <?php echo number_format($p['preco'], 2, ',', '.'); ?> 
                        <span>/ <?php echo htmlspecialchars($p['tipo_unidade']); ?></span>
                    </div>
                </div>

                <form class="form-add" method="POST" action="index.php">
                    <input type="hidden" name="produto_id" value="<?php echo $p['id']; ?>">
                    <input type="hidden" name="setor_atual" value="<?php echo htmlspecialchars($setor); ?>">
                    <button type="submit" name="adicionar" class="btn-add">Adicionar</button>
                    <input type="number" name="quantidade" class="input-qtd" step="<?php echo $step; ?>" min="<?php echo $min; ?>" value="<?php echo $valPadrao; ?>" required>
                </form>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="grid-column: 1/-1; text-align: center; color: #555; font-size: 18px; padding: 40px 0;">Nenhum produto encontrado.</p>
    <?php endif; ?>
</div>

<?php if ($total_paginas > 1): ?>
    <div class="paginacao">
        <a href="<?php echo gerarLinkPagina($pagina_atual - 1, $setor, $busca); ?>" 
           class="btn-pag <?php echo ($pagina_atual <= 1) ? 'desativado' : ''; ?>">
            &larr; Anterior
        </a>

        <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
            <a href="<?php echo gerarLinkPagina($i, $setor, $busca); ?>" 
               class="btn-pag <?php echo ($i === $pagina_atual) ? 'ativo' : ''; ?>">
                <?php echo $i; ?>
            </a>
        <?php endfor; ?>

        <a href="<?php echo gerarLinkPagina($pagina_atual + 1, $setor, $busca); ?>" 
           class="btn-pag <?php echo ($pagina_atual >= $total_paginas) ? 'desativado' : ''; ?>">
            Próxima &rarr;
        </a>
    </div>
<?php endif; ?>

<?php if ($total_itens > 0): ?>
<div class="barra-carrinho">
    <div>
        <strong><?php echo $total_itens; ?> item(ns) no carrinho</strong> | 
        Total Estimado: <strong>R$ <?php echo number_format($valor_estimado, 2, ',', '.'); ?></strong>
    </div>
    <div class="acoes-barra">
        <button type="button" class="btn-ver-carrinho" onclick="document.getElementById('modalCarrinho').style.display='flex'">
            Ver / Remover Itens
        </button>
        <a href="pagamento.php" class="btn-pagamento">Ir para o Pagamento</a>
    </div>
</div>

<div id="modalCarrinho" class="modal-overlay" onclick="if(event.target === this) this.style.display='none'">
    <div class="modal-carrinho">
        <div class="modal-header">
            <h3 style="color: #0a192f;">Seu Carrinho</h3>
            <button type="button" class="btn-fechar" onclick="document.getElementById('modalCarrinho').style.display='none'">&times;</button>
        </div>

        <?php foreach ($itens_carrinho_detalhes as $item): ?>
            <?php 
                $qtdTexto = strtoupper($item['unidade']) === 'KG' 
                    ? number_format($item['qtd'], 3, ',', '.') . ' kg' 
                    : (int)$item['qtd'] . ' un';
            ?>
            <div class="item-lista-carrinho">
                <div>
                    <strong style="color: #1e293b;"><?php echo htmlspecialchars($item['nome']); ?></strong>
                    <div style="font-size: 13px; color: #64748b;">
                        <?php echo $qtdTexto; ?> - R$ <?php echo number_format($item['subtotal'], 2, ',', '.'); ?>
                    </div>
                </div>
                <a href="index.php?remover_carrinho=<?php echo $item['id']; ?>" class="btn-remover-item">Remover</a>
            </div>
        <?php endforeach; ?>

        <div style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center;">
            <a href="index.php?limpar_carrinho=1" style="color: #64748b; font-size: 13px; text-decoration: underline;">Esvaziar carrinho</a>
            <strong style="font-size: 1.1rem; color: #0a192f;">Total: R$ <?php echo number_format($valor_estimado, 2, ',', '.'); ?></strong>
        </div>
    </div>
</div>
<?php endif; ?>

</body>
</html>
