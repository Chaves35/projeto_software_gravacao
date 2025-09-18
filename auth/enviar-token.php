<?php
session_start();
require_once('../config/config.php');
require_once('../config/log.php');

// Verifica se há e-mail de recuperação na sessão
if (!isset($_SESSION['email_recuperacao'])) {
    header("Location: login.php");
    exit();
}

$email = $_SESSION['email_recuperacao'];

try {
    // Gerar token único e seguro
    $token = bin2hex(random_bytes(32)); // 64 caracteres
    $expiracao = date('Y-m-d H:i:s', strtotime('+1 hour'));

    // Preparar statement para atualizar token
    $stmt = mysqli_prepare($conexao, 
        "UPDATE usuarios 
         SET token_recuperacao = ?, 
             token_expiracao = ? 
         WHERE email = ?"
    );

    mysqli_stmt_bind_param(
        $stmt, 
        "sss", 
        $token, 
        $expiracao, 
        $email
    );

    // Executar atualização
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Erro ao salvar token de recuperação");
    }

    // Log simulando envio de e-mail (para localhost)
   $link_recuperacao = gerarLinkRecuperacaoSenha($token);
registrarLog(
    $conexao, 
    0, 
    'RECUPERACAO_SENHA', 
    "Token de recuperação gerado para {$email}. 
     Link de recuperação: {$link_recuperacao}"
);

    // Destruir dados anteriores da sessão de recuperação
    unset($_SESSION['email_recuperacao']);

} catch (Exception $e) {
    // Registrar erro
    registrarLog(
        $conexao, 
        0, 
        'ERRO_RECUPERACAO_SENHA', 
        $e->getMessage()
    );
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperação de Senha</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/painel.css">
</head>
<body class="bg-dark">
    <div class="auth-container">
        <div class="auth-card">
            <div class="card-header">Recuperação de Senha</div>
            
            <div class="alert alert-success mb-4">
                <p>Foi gerado um link para recuperação de senha.</p>
                <p>Por estar em ambiente local, o token foi registrado no log do sistema.</p>
                <p>Verifique os logs para obter o token de recuperação.</p>
            </div>
            
            <div class="d-grid gap-2">
                <a href="login.php" class="btn btn-primary">Voltar ao Login</a>
            </div>
        </div>
    </div>

    <script src="../assets/js/bootstrap.min.js"></script>
</body>
</html>