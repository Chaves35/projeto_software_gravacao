<?php
session_start();
require_once('../config/config.php');

$erro = '';
$sucesso = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

    if (!$email) {
        $erro = "E-mail inválido";
    } else {
        // Verificar se e-mail existe
        $stmt = mysqli_prepare($conexao, "SELECT id FROM usuarios WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($resultado) > 0) {
            // Redirecionar para envio de token
            $_SESSION['email_recuperacao'] = $email;
            header("Location: enviar-token.php");
            exit();
        } else {
            $erro = "E-mail não encontrado";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Senha</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/painel.css">
</head>
<body class="bg-dark">
    <div class="auth-container">
        <div class="auth-card">
            <div class="card-header">Recuperar Senha</div>
            
            <?php 
            if ($erro) {
                echo "<div class='alert alert-danger'>$erro</div>";
            }
            if ($sucesso) {
                echo "<div class='alert alert-success'>$sucesso</div>";
            }
            ?>
            
            <form method="POST">
                <div class="form-group mb-4">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" id="email" name="email" class="form-control" required>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary">Recuperar Senha</button>
                </div>
                
                <div class="text-center mt-3">
                    <a href="../auth/login.php" class="btn-link">Voltar ao Login</a>
                </div>
            </form>
        </div>
    </div>

    <script src="../assets/js/bootstrap.min.js"></script>
</body>
</html>