<?php
session_start();
require_once('../config/config.php');
require_once('../config/log.php');

$erro = '';
$sucesso = '';

// Verifica se foi passado token via GET
$token = filter_input(INPUT_GET, 'token', FILTER_SANITIZE_STRING);

if (empty($token)) {
    $erro = "Token de recuperação inválido.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token_post = filter_input(INPUT_POST, 'token', FILTER_SANITIZE_STRING);
    $nova_senha = $_POST['nova_senha'];
    $confirmar_senha = $_POST['confirmar_senha'];

    // Validações
    if (empty($token_post)) {
        $erro = "Token de recuperação inválido.";
    } elseif ($nova_senha !== $confirmar_senha) {
        $erro = "As senhas não coincidem.";
    } elseif (strlen($nova_senha) < 8) {
        $erro = "A senha deve ter no mínimo 8 caracteres.";
    } else {
        try {
            // Preparar statement para verificar token
            $stmt = mysqli_prepare($conexao, 
                "SELECT id, email 
                 FROM usuarios 
                 WHERE token_recuperacao = ? 
                 AND token_expiracao > NOW()"
            );

            mysqli_stmt_bind_param($stmt, "s", $token_post);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $usuario = mysqli_fetch_assoc($result);

            if (!$usuario) {
                throw new Exception("Token inválido ou expirado.");
            }

            // Hash da nova senha
            $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);

            // Atualizar senha e limpar token
            $stmt_update = mysqli_prepare($conexao, 
                "UPDATE usuarios 
                 SET senha_hash = ?, 
                     token_recuperacao = NULL, 
                     token_expiracao = NULL 
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param($stmt_update, "si", $senha_hash, $usuario['id']);
            
            if (mysqli_stmt_execute($stmt_update)) {
                // Registrar log de recuperação de senha
                registrarLog(
                    $conexao, 
                    $usuario['id'], 
                    'RECUPERACAO_SENHA', 
                    "Senha redefinida com sucesso para {$usuario['email']}"
                );

                $sucesso = "Senha redefinida com sucesso. Faça login com a nova senha.";
            } else {
                throw new Exception("Erro ao atualizar senha.");
            }

        } catch (Exception $e) {
            $erro = $e->getMessage();
            
            // Registrar erro
            registrarLog(
                $conexao, 
                0, 
                'ERRO_RECUPERACAO_SENHA', 
                $e->getMessage()
            );
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Senha</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/painel.css">
</head>
<body class="bg-dark">
    <div class="auth-container">
        <div class="auth-card">
            <div class="card-header">Redefinir Senha</div>
            
            <?php 
            if ($erro) {
                echo "<div class='alert alert-danger'>$erro</div>";
            }
            if ($sucesso) {
                echo "<div class='alert alert-success'>$sucesso</div>";
            }
            ?>
            
            <?php if (empty($sucesso)): ?>
            <form method="POST">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                
                <div class="form-group mb-3">
                    <label for="nova_senha">Nova Senha</label>
                    <input type="password" id="nova_senha" name="nova_senha" class="form-control" required>
                </div>
                
                <div class="form-group mb-4">
                    <label for="confirmar_senha">Confirmar Nova Senha</label>
                    <input type="password" id="confirmar_senha" name="confirmar_senha" class="form-control" required>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">Redefinir Senha</button>
                </div>
            </form>
            <?php else: ?>
                <div class="d-grid gap-2">
                    <a href="login.php" class="btn btn-primary">Fazer Login</a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../assets/js/bootstrap.min.js"></script>
</body>
</html>