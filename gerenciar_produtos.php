<?php
include 'config.php';
verificarLogin();

if (!isVendedor()) {
    header('Location: index.php');
    exit();
}

// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['adicionar_produto'])) {
        $nome = $_POST['nome'];
        $descricao = $_POST['descricao'];
        $preco = $_POST['preco'];
        $estoque = $_POST['estoque'];
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        
        $sql = "INSERT INTO produtos (nome, descricao, preco, estoque, ativo) VALUES (?, ?, ?, ?, ?)";
        $result = executeCommand($pdo, $sql, [$nome, $descricao, $preco, $estoque, $ativo]);
        
        if (!isset($result['error'])) {
            $mensagem = "Produto adicionado com sucesso!";
        } else {
            $erro = "Erro ao adicionar produto: " . $result['error'];
        }
    }
    
    if (isset($_POST['editar_produto'])) {
        $produto_id = $_POST['produto_id'];
        $nome = $_POST['nome'];
        $descricao = $_POST['descricao'];
        $preco = $_POST['preco'];
        $estoque = $_POST['estoque'];
        $ativo = isset($_POST['ativo']) ? 1 : 0;
        
        $sql = "UPDATE produtos SET nome = ?, descricao = ?, preco = ?, estoque = ?, ativo = ? WHERE id = ?";
        $result = executeCommand($pdo, $sql, [$nome, $descricao, $preco, $estoque, $ativo, $produto_id]);
        
        if (!isset($result['error'])) {
            $mensagem = "Produto atualizado com sucesso!";
        } else {
            $erro = "Erro ao atualizar produto: " . $result['error'];
        }
    }
    
    if (isset($_POST['excluir_produto'])) {
        $produto_id = $_POST['produto_id'];
        
        $sql = "DELETE FROM produtos WHERE id = ?";
        $result = executeCommand($pdo, $sql, [$produto_id]);
        
        if (!isset($result['error'])) {
            $mensagem = "Produto excluído com sucesso!";
        } else {
            $erro = "Erro ao excluir produto: " . $result['error'];
        }
    }
}

// Buscar produtos
$sql = "SELECT * FROM produtos ORDER BY nome";
$produtos = executeQuery($pdo, $sql);

// Buscar produto para edição
$produto_edicao = null;
if (isset($_GET['editar'])) {
    $sql = "SELECT * FROM produtos WHERE id = ?";
    $result = executeQuery($pdo, $sql, [$_GET['editar']]);
    if (count($result) > 0) {
        $produto_edicao = $result[0];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Produtos - Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
</head>
<body>
    <div class="mobile-header">
        <div class="logo">🎂 Gerenciar Produtos</div>
        <button class="mobile-menu-btn" onclick="toggleMenu()">☰</button>
    </div>

    <div class="mobile-menu" id="mobileMenu">
        <a href="dashboard.php"><span>📊</span> Dashboard</a>
        <a href="vendas.php"><span>💰</span> Vendas</a>
        <a href="estoque.php"><span>📦</span> Estoque</a>
        <a href="fabricacao.php"><span>👩‍🍳</span> Fabricação</a>
        <a href="despesas.php"><span>💸</span> Despesas</a>
        <a href="produtos.php"><span>🎂</span> Ver Produtos</a>
        <a href="gerenciar_produtos.php" class="active"><span>⚙️</span> Gerenciar</a>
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

            <!-- Formulário Produto -->
            <div class="card">
                <h2><?php echo $produto_edicao ? '✏️ Editar Produto' : '➕ Novo Produto'; ?></h2>
                <form method="POST">
                    <?php if($produto_edicao): ?>
                        <input type="hidden" name="produto_id" value="<?php echo $produto_edicao['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <input type="text" name="nome" placeholder="Nome do produto" 
                               value="<?php echo $produto_edicao ? htmlspecialchars($produto_edicao['nome']) : ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <textarea name="descricao" placeholder="Descrição do produto" required><?php echo $produto_edicao ? htmlspecialchars($produto_edicao['descricao']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <input type="number" name="preco" placeholder="Preço" step="0.01" min="0"
                                   value="<?php echo $produto_edicao ? $produto_edicao['preco'] : ''; ?>" required>
                        </div>
                        <div class="form-group">
                            <input type="number" name="estoque" placeholder="Estoque" min="0"
                                   value="<?php echo $produto_edicao ? $produto_edicao['estoque'] : '0'; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="ativo" id="ativo" value="1" 
                                   <?php echo ($produto_edicao && $produto_edicao['ativo']) || !$produto_edicao ? 'checked' : ''; ?>>
                            <label for="ativo">Produto ativo para venda</label>
                        </div>
                    </div>
                    
                    <div class="form-buttons">
                        <?php if($produto_edicao): ?>
                            <button type="submit" name="editar_produto" class="btn btn-success">Atualizar</button>
                            <a href="gerenciar_produtos.php" class="btn btn-secondary">Cancelar</a>
                        <?php else: ?>
                            <button type="submit" name="adicionar_produto" class="btn btn-success">Adicionar</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Lista de Produtos -->
            <div class="card">
                <h2>📋 Todos os Produtos</h2>
                <?php if(empty($produtos)): ?>
                    <p class="text-center">Nenhum produto cadastrado</p>
                <?php else: ?>
                    <?php foreach($produtos as $produto): ?>
                        <div class="producao-item" style="<?php echo !$produto['ativo'] ? 'opacity: 0.6;' : ''; ?>">
                            <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 10px;">
                                <div style="flex: 1;">
                                    <div style="font-weight: bold; font-size: 16px;">
                                        <?php echo htmlspecialchars($produto['nome']); ?>
                                        <?php if(!$produto['ativo']): ?>
                                            <span class="badge badge-secondary">Inativo</span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="font-size: 12px; color: #666; margin-bottom: 5px;">
                                        <?php echo htmlspecialchars($produto['descricao']); ?>
                                    </div>
                                    <div style="font-size: 12px;">
                                        <strong>Preço:</strong> R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?> • 
                                        <strong>Estoque:</strong> <?php echo $produto['estoque']; ?> unidades
                                    </div>
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 5px;">
                                <a href="?editar=<?php echo $produto['id']; ?>" class="btn btn-warning btn-small">
                                    ✏️ Editar
                                </a>
                                
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="produto_id" value="<?php echo $produto['id']; ?>">
                                    <button type="submit" name="excluir_produto" class="btn btn-danger btn-small"
                                            onclick="return confirm('Excluir este produto?')">
                                        🗑️ Excluir
                                    </button>
                                </form>
                            </div>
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
        <a href="produtos.php" class="nav-item">
            <span class="nav-icon">🎂</span>
            <span>Produtos</span>
        </a>
        <a href="gerenciar_produtos.php" class="nav-item active">
            <span class="nav-icon">⚙️</span>
            <span>Gerenciar</span>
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