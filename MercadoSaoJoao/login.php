<?php
session_start();
require 'conexao.php';

$erro = '';
$sucesso = '';

// Processar Cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar'])) {
    $nome  = trim($_POST['nome']);
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    // Verifica se o e-mail já existe
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        $erro = "Este e-mail já está cadastrado. Faça login.";
    } else {
        $senhaHash = password_hash($senha, PASSWORD_DEFAULT);
        $stmtInsert = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, tipo) VALUES (?, ?, ?, 'cliente')");
        $stmtInsert->execute([$nome, $email, $senhaHash]);
        
        // Já faz o login automático após cadastrar
        $_SESSION['usuario_id'] = $pdo->lastInsertId();
        $_SESSION['usuario_nome'] = $nome;

        $destino = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
        header("Location: $destino");
        exit;
    }
}

// Processar Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['entrar'])) {
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario && password_verify($senha, $usuario['senha'])) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['usuario_nome'] = $usuario['nome'];

        $destino = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';
        header("Location: $destino");
        exit;
    } else {
        $erro = "E-mail ou senha incorretos.";
    }
}

$redirectParam = isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Login - Mercado São João</title>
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
        .alerta {
            max-width: 850px;
            margin: 20px auto 0;
            background-color: #fff3cd;
            color: #856404;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            font-weight: bold;
            border: 1px solid #ffeeba;
        }
        .erro {
            max-width: 850px;
            margin: 20px auto 0;
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            font-weight: bold;
        }
        .auth-container {
            max-width: 850px;
            margin: 25px auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            padding: 0 20px;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        h2 { color: #0a192f; margin-bottom: 20px; }
        .campo { margin-bottom: 15px; }
        .campo label { display: block; margin-bottom: 5px; color: #334155; font-weight: bold; font-size: 14px; }
        .campo input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            font-size: 15px;
        }
        .btn-vermelho {
            width: 100%;
            background-color: #d90429;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-vermelho:hover { background-color: #b00321; }
        .btn-azul {
            width: 100%;
            background-color: #0a192f;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
        }
        .btn-azul:hover { background-color: #172a45; }
        .voltar { display: block; text-align: center; margin-top: 20px; color: #475569; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>

<header>
    <a href="index.php" class="logo">Mercado São João</a>
</header>

<?php if (isset($_GET['aviso'])): ?>
    <div class="alerta">🔒 Você precisa entrar na sua conta ou se cadastrar para finalizar a compra!</div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="erro"><?= htmlspecialchars($erro) ?></div>
<?php endif; ?>

<div class="auth-container">
    <!-- Formulário de Login -->
    <div class="card">
        <h2>Já tenho conta</h2>
        <form method="POST" action="login.php<?= $redirectParam ?>">
            <div class="campo">
                <label>E-mail</label>
                <input type="email" name="email" required placeholder="seu@email.com">
            </div>
            <div class="campo">
                <label>Senha</label>
                <input type="password" name="senha" required placeholder="••••••••">
            </div>
            <button type="submit" name="entrar" class="btn-vermelho">Entrar</button>
        </form>
    </div>

    <!-- Formulário de Cadastro -->
    <div class="card">
        <h2>Criar nova conta</h2>
        <form method="POST" action="login.php<?= $redirectParam ?>">
            <div class="campo">
                <label>Nome completo</label>
                <input type="text" name="nome" required placeholder="Ex: João da Silva">
            </div>
            <div class="campo">
                <label>E-mail</label>
                <input type="email" name="email" required placeholder="seu@email.com">
            </div>
            <div class="campo">
                <label>Senha</label>
                <input type="password" name="senha" required placeholder="Crie uma senha">
            </div>
            <button type="submit" name="cadastrar" class="btn-azul">Cadastrar e Continuar</button>
        </form>
    </div>
</div>

<a href="index.php" class="voltar">⬅ Voltar para a loja</a>

</body>
</html>
