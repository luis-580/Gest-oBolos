<?php
include 'config.php';
verificarLogin();

if (!isAdm()) {
    header('Location: index.php');
    exit();
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['alterar_tipo'])) {
        $usuario_id = $_POST['usuario_id'];
        $novo_tipo = $_POST['tipo_usuario'];
        
        $sql = "UPDATE usuarios SET tipo = ? WHERE id = ?";
        $result = executeCommand($pdo, $sql, [$novo_tipo, $usuario_id]);
        
        if (!isset($result['error'])) {
            $mensagem = "Tipo de usuário alterado com sucesso!";
        } else {
            $erro = "Erro ao alterar tipo: " . $result['error'];
        }
    }
    
    if (isset($_POST['excluir_usuario'])) {
        $usuario_id = $_POST['usuario_id'];
        
        // Não permitir excluir a si mesmo
        if ($usuario_id != $_SESSION['usuario_id']) {
            $sql = "DELETE FROM usuarios WHERE id = ?";
            $result = executeCommand($pdo, $sql, [$usuario_id]);
            
            if (!isset($result['error'])) {
                $mensagem = "Usuário excluído com sucesso!";
            } else {
                $erro = "Erro ao excluir usuário: " . $result['error'];
            }
        } else {
            $erro = "Você não pode excluir sua própria conta!";
        }
    }
}

// Buscar todos os usuários
$sql = "SELECT * FROM usuarios ORDER BY data_criacao DESC";
$usuarios = executeQuery($pdo, $sql);

// Estatísticas
$total_usuarios = count($usuarios);
$total_adms = count(array_filter($usuarios, function($u) { return $u['tipo'] == 'adm'; }));
$total_vendedores = count(array_filter($usuarios, function($u) { return $u['tipo'] == 'vendedor'; }));
$total_comuns = count(array_filter($usuarios, function($u) { return $u['tipo'] == 'comum'; }));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários - Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
</head>
<body>
    <div class="mobile-header">
        <div class="logo">👥 Usuários</div>
        <button class="mobile-menu-btn" onclick="toggleMenu()">☰</button>
    </div>

    <div class="mobile-menu" id="mobileMenu">
        <a href="dashboard.php"><span>📊</span> Dashboard</a>
        <a href="vendas.php"><span>💰</span> Vendas</a>
        <a href="estoque.php"><span>📦</span> Estoque</a>
        <a href="fabricacao.php"><span>👩‍🍳</span> Fabricação</a>
        <a href="despesas.php"><span>💸</span> Despesas</a>
        <a href="relatorios.php"><span>📈</span> Relatórios</a>
        <a href="gerenciar_usuarios.php" class="active"><span>👥</span> Usuários</a>
        <a href="logout.php"><span>🚪</span> Sair</a>
    </div>

    <div class="main-content">
        <div class="container">
            <?php if(isset($mensagem)): ?>
                <div class="alert alert-success"><?php echo $mensagem; ?></div>
            <?php endif; ?>
            
            <?php if(isset($erro)): ?>
                <div class="alert alert-danger"><?php echo $erro; ?></div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_usuarios; ?></div>
                    <div class="stat-label">Total Usuários</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_adms; ?></div>
                    <div class="stat-label">Administradores</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_vendedores; ?></div>
                    <div class="stat-label">Vendedores</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_comuns; ?></div>
                    <div class="stat-label">Usuários Comuns</div>
                </div>
            </div>

            <!-- Lista de Usuários -->
            <div class="card">
                <h2>👥 Gerenciar Usuários</h2>
                <?php if(empty($usuarios)): ?>
                    <p class="text-center">Nenhum usuário cadastrado</p>
                <?php else: ?>
                    <?php foreach($usuarios as $usuario): ?>
                        <div class="producao-item" style="<?php echo $usuario['id'] == $_SESSION['usuario_id'] ? 'background: #e7f3ff;' : ''; ?>">
                            <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 10px;">
                                <div style="flex: 1;">
                                    <div style="font-weight: bold; font-size: 16px;">
                                        <?php echo htmlspecialchars($usuario['nome']); ?>
                                        <?php if($usuario['id'] == $_SESSION['usuario_id']): ?>
                                            <span class="badge badge-info">Você</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 12px; color: #666;">
                                        📧 <?php echo $usuario['email']; ?>
                                    </div>
                                    <div style="font-size: 12px; margin-top: 5px;">
                                        📅 Cadastrado em: <?php echo date('d/m/Y', strtotime($usuario['data_criacao'])); ?>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <span class="badge 
                                        <?php 
                                        switch($usuario['tipo']) {
                                            case 'adm': echo 'badge-danger'; break;
                                            case 'vendedor': echo 'badge-warning'; break;
                                            default: echo 'badge-success';
                                        }
                                        ?>">
                                        <?php 
                                        $tipos = [
                                            'adm' => 'Administrador',
                                            'vendedor' => 'Vendedor', 
                                            'comum' => 'Usuário Comum'
                                        ];
                                        echo $tipos[$usuario['tipo']]; 
                                        ?>
                                    </span>
                                </div>
                            </div>
                            
                            <?php if($usuario['id'] != $_SESSION['usuario_id']): ?>
                                <div style="display: flex; gap: 5px; flex-wrap: wrap;">
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                        <select name="tipo_usuario" style="padding: 5px; border: 1px solid #ddd; border-radius: 5px;">
                                            <option value="comum" <?php echo $usuario['tipo'] == 'comum' ? 'selected' : ''; ?>>Comum</option>
                                            <option value="vendedor" <?php echo $usuario['tipo'] == 'vendedor' ? 'selected' : ''; ?>>Vendedor</option>
                                            <option value="adm" <?php echo $usuario['tipo'] == 'adm' ? 'selected' : ''; ?>>Administrador</option>
                                        </select>
                                        <button type="submit" name="alterar_tipo" class="btn btn-success btn-small">
                                            Alterar
                                        </button>
                                    </form>
                                    
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="usuario_id" value="<?php echo $usuario['id']; ?>">
                                        <button type="submit" name="excluir_usuario" class="btn btn-danger btn-small"
                                                onclick="return confirm('Tem certeza que deseja excluir este usuário?')">
                                            Excluir
                                        </button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <div style="font-size: 12px; color: #666; text-align: center;">
                                    Você não pode alterar seu próprio tipo
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>
        <a href="relatorios.php" class="nav-item">
            <span class="nav-icon">📈</span>
            <span>Relatórios</span>
        </a>
        <a href="gerenciar_usuarios.php" class="nav-item active">
            <span class="nav-icon">👥</span>
            <span>Usuários</span>
        </a>
        <a href="logout.php" class="nav-item">
            <span class="nav-icon">🚪</span>
            <span>Sair</span>
        </a>
    </div>

    <script>
        function toggleMenu() {
            document.getElementById('mobileMenu').classList.toggle('active');
        }
    </script>
</body>
</html>