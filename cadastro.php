<?php
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = $_POST['nome'];
    $email = $_POST['email'];
    $senha = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];

    // Validações
    if (empty($nome) || empty($email) || empty($senha)) {
        $erro = "Todos os campos são obrigatórios!";
    } elseif ($senha !== $confirmar_senha) {
        $erro = "As senhas não coincidem!";
    } elseif (strlen($senha) < 6) {
        $erro = "A senha deve ter pelo menos 6 caracteres!";
    } else {
        // Verificar se email já existe
        $sql = "SELECT id FROM usuarios WHERE email = ?";
        $result = executeQuery($pdo, $sql, [$email]);
        
        if (count($result) > 0) {
            $erro = "Este email já está cadastrado!";
        } else {
            // Inserir novo usuário
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
            $sql = "INSERT INTO usuarios (nome, email, senha, tipo) VALUES (?, ?, ?, 'comum')";
            $result = executeCommand($pdo, $sql, [$nome, $email, $senha_hash]);
            
            if (!isset($result['error'])) {
                $sucesso = "Cadastro realizado com sucesso! Faça login para continuar.";
                // Limpar formulário
                $nome = $email = '';
            } else {
                $erro = "Erro ao cadastrar usuário: " . $result['error'];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro - Bolos Deliciosos</title>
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
                <h2 class="text-center">📝 Criar Conta</h2>
                
                <?php if(isset($erro)): ?>
                    <div class="alert alert-danger"><?php echo $erro; ?></div>
                <?php endif; ?>

                <?php if(isset($sucesso)): ?>
                    <div class="alert alert-success"><?php echo $sucesso; ?></div>
                <?php endif; ?>

                <?php if(!isset($sucesso)): ?>
                <form method="POST">
                    <div class="form-group">
                        <label for="nome">Nome Completo:</label>
                        <input type="text" id="nome" name="nome" value="<?php echo isset($nome) ? htmlspecialchars($nome) : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="senha">Senha:</label>
                        <input type="password" id="senha" name="senha" required minlength="6">
                    </div>

                    <div class="form-group">
                        <label for="confirmar_senha">Confirmar Senha:</label>
                        <input type="password" id="confirmar_senha" name="confirmar_senha" required minlength="6">
                    </div>

                    <button type="submit" class="btn btn-success">Criar Conta</button>
                </form>
                <?php endif; ?>

                <div class="text-center mt-2">
                    <p>Já tem uma conta? <a href="login.php">Faça login</a></p>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Validação de senha em tempo real
        document.getElementById('confirmar_senha').addEventListener('input', function() {
            const senha = document.getElementById('senha').value;
            const confirmar = this.value;
            
            if (senha !== confirmar && confirmar !== '') {
                this.style.borderColor = 'var(--danger-color)';
            } else {
                this.style.borderColor = '#ddd';
            }
        });
    </script>
</body>
</html>