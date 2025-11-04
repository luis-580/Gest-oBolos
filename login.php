<?php
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $senha = $_POST['senha'];

    if (empty($email) || empty($senha)) {
        $erro = "Email e senha são obrigatórios!";
    } else {
        // Buscar usuário
        $sql = "SELECT * FROM usuarios WHERE email = ?";
        $result = executeQuery($pdo, $sql, [$email]);
        
        if (count($result) > 0) {
            $usuario = $result[0];
            
            if (password_verify($senha, $usuario['senha'])) {
                // Login bem-sucedido
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['nome_usuario'] = $usuario['nome'];
                $_SESSION['tipo_usuario'] = $usuario['tipo'];
                
                header('Location: dashboard.php');
                exit();
            } else {
                $erro = "Senha incorreta!";
            }
        } else {
            $erro = "Usuário não encontrado!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
</head>
<body>
    <div class="mobile-header">
        <div class="logo">🍰 Bolos Deliciosos</div>
        <a href="index.php" class="btn btn-secondary btn-small">Voltar</a>
    </div>

    <div class="main-content">
        <div class="container">
            <div class="card">
                <h2 class="text-center">🔐 Login</h2>
                
                <?php if(isset($erro)): ?>
                    <div class="alert alert-danger"><?php echo $erro; ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="senha">Senha:</label>
                        <input type="password" id="senha" name="senha" required>
                    </div>

                    <button type="submit" class="btn btn-success">Entrar</button>
                </form>

                <div class="text-center mt-2">
                    <p>Não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
                </div>

                <!-- Login de teste -->
                <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: var(--border-radius);">
                    <h4 style="margin-bottom: 10px;">👨‍💻 Login de Teste</h4>
                    <div style="font-size: 12px;">
                        <strong>Admin:</strong> admin@bolos.com / password<br>
                        <strong>Vendedor:</strong> Cadastre um usuário e altere o tipo<br>
                        <strong>Usuário:</strong> Faça seu cadastro
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>