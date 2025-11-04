<?php
include 'config.php';

// Buscar produtos do banco
$sql = "SELECT * FROM produtos WHERE ativo = 1 ORDER BY nome";
$produtos = executeQuery($pdo, $sql);

// Processar compra se usuário logado
if (isset($_SESSION['usuario_id']) && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comprar'])) {
    $produto_id = $_POST['produto_id'];
    $quantidade = $_POST['quantidade'];
    
    // Buscar produto
    $sql = "SELECT * FROM produtos WHERE id = ? AND ativo = 1";
    $produto = executeQuery($pdo, $sql, [$produto_id]);
    
    if ($produto && count($produto) > 0) {
        $produto = $produto[0];
        
        // Verificar estoque
        if ($produto['estoque'] >= $quantidade) {
            $total = $produto['preco'] * $quantidade;
            
            // Registrar venda
            $sql = "INSERT INTO vendas (usuario_id, produto_id, quantidade, total) VALUES (?, ?, ?, ?)";
            $result = executeCommand($pdo, $sql, [$_SESSION['usuario_id'], $produto_id, $quantidade, $total]);
            
            if (!isset($result['error'])) {
                // Atualizar estoque
                $sql = "UPDATE produtos SET estoque = estoque - ? WHERE id = ?";
                executeCommand($pdo, $sql, [$quantidade, $produto_id]);
                
                $mensagem = "Compra realizada com sucesso!";
                // Recarregar produtos para atualizar estoque
                $produtos = executeQuery($pdo, "SELECT * FROM produtos WHERE ativo = 1 ORDER BY nome");
            } else {
                $erro = "Erro ao realizar compra: " . $result['error'];
            }
        } else {
            $erro = "Estoque insuficiente! Disponível: " . $produto['estoque'];
        }
    } else {
        $erro = "Produto não encontrado!";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Produtos - Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
    <style>
        .produto-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 15px;
            margin-bottom: 15px;
            box-shadow: var(--box-shadow);
        }
        
        .produto-imagem {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: var(--border-radius);
            margin-bottom: 10px;
        }
        
        .produto-nome {
            font-weight: bold;
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .produto-preco {
            font-size: 18px;
            font-weight: bold;
            color: var(--success-color);
            margin-bottom: 10px;
        }
        
        .search-box {
            position: sticky;
            top: 70px;
            background: white;
            padding: 15px;
            z-index: 100;
        }
        
        @media (min-width: 768px) {
            .produtos-grid {
                display: grid;
                grid-template-columns: 1fr 1fr;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="logo">🎂 Produtos</div>
        <button class="mobile-menu-btn" onclick="toggleMenu()">☰</button>
    </div>

    <div class="mobile-menu" id="mobileMenu">
        <a href="dashboard.php"><span>📊</span> Dashboard</a>
        <a href="vendas.php"><span>💰</span> Vendas</a>
        <a href="estoque.php"><span>📦</span> Estoque</a>
        <a href="fabricacao.php" class="active"><span>👩‍🍳</span> Fabricação</a>
        <a href="despesas.php"><span>💸</span> Despesas</a>
        <a href="produtos.php"><span>🎂</span> Produtos</a>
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

            <!-- Search Box -->
            <div class="search-box">
                <div class="form-group">
                    <input type="text" id="searchInput" placeholder="🔍 Buscar bolos..." oninput="filtrarProdutos()">
                </div>
            </div>

            <!-- Products Grid com dados reais -->
            <div class="produtos-grid" id="produtosGrid">
                <?php if(empty($produtos)): ?>
                    <div class="card text-center">
                        <p>Nenhum produto disponível</p>
                    </div>
                <?php else: ?>
                    <?php foreach($produtos as $produto): ?>
                        <div class="produto-card" data-nome="<?php echo strtolower(htmlspecialchars($produto['nome'])); ?>" 
                             data-descricao="<?php echo strtolower(htmlspecialchars($produto['descricao'])); ?>">
                            
                            <?php if($produto['imagem']): ?>
                                <img src="<?php echo $produto['imagem']; ?>" alt="<?php echo htmlspecialchars($produto['nome']); ?>" class="produto-imagem">
                            <?php else: ?>
                                <div style="width: 100%; height: 150px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: var(--border-radius); display: flex; align-items: center; justify-content: center; color: white; font-size: 20px;">
                                    🎂
                                </div>
                            <?php endif; ?>
                            
                            <div class="produto-nome"><?php echo htmlspecialchars($produto['nome']); ?></div>
                            <div class="produto-preco">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></div>
                            <div class="produto-estoque">
                                <?php if($produto['estoque'] > 0): ?>
                                    <span class="badge <?php echo $produto['estoque'] <= 5 ? 'badge-warning' : 'badge-success'; ?>">
                                        <?php echo $produto['estoque']; ?> disponíveis
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Esgotado</span>
                                <?php endif; ?>
                            </div>
                            <p style="font-size: 12px; color: #666; margin-bottom: 10px;"><?php echo htmlspecialchars($produto['descricao']); ?></p>
                            
                            <?php if(isset($_SESSION['usuario_id'])): ?>
                                <form method="POST">
                                    <input type="hidden" name="produto_id" value="<?php echo $produto['id']; ?>">
                                    <div class="form-group">
                                        <input type="number" name="quantidade" value="1" min="1" max="<?php echo $produto['estoque']; ?>" 
                                               <?php echo $produto['estoque'] == 0 ? 'disabled' : ''; ?> 
                                               style="width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                                    </div>
                                    <button type="submit" name="comprar" class="btn btn-success" 
                                            <?php echo $produto['estoque'] == 0 ? 'disabled' : ''; ?>>
                                        <?php echo $produto['estoque'] == 0 ? 'Esgotado' : 'Comprar'; ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="login.php" class="btn btn-secondary">Login para Comprar</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Login Required -->
            <?php if(!isset($_SESSION['usuario_id'])): ?>
            <div class="card text-center">
                <h3>🔐 Login Necessário</h3>
                <p>Faça login para realizar compras</p>
                <a href="login.php" class="btn btn-success">Fazer Login</a>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>
        <a href="vendas.php" class="nav-item">
            <span class="nav-icon">💰</span>
            <span>Vendas</span>
        </a>
        <a href="produtos.php" class="nav-item active">
            <span class="nav-icon">🎂</span>
            <span>Produtos</span>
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

        function filtrarProdutos() {
            const termo = document.getElementById('searchInput').value.toLowerCase();
            const produtos = document.querySelectorAll('.produto-card');
            
            produtos.forEach(produto => {
                const nome = produto.getAttribute('data-nome');
                const descricao = produto.getAttribute('data-descricao');
                
                if (nome.includes(termo) || descricao.includes(termo)) {
                    produto.style.display = 'block';
                } else {
                    produto.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>