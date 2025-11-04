<?php
include 'config.php';
verificarLogin();

// Processar nova venda
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['registrar_venda'])) {
    $produto_id = $_POST['produto_id'];
    $quantidade = $_POST['quantidade'];
    $cidade = $_POST['cidade'];
    
    // Buscar produto
    $sql = "SELECT * FROM produtos WHERE id = ? AND ativo = 1";
    $produto = executeQuery($pdo, $sql, [$produto_id]);
    
    if ($produto && count($produto) > 0) {
        $produto = $produto[0];
        
        // Verificar estoque
        if ($produto['estoque'] >= $quantidade) {
            $total = $produto['preco'] * $quantidade;
            
            // Registrar venda
            $sql = "INSERT INTO vendas (usuario_id, produto_id, quantidade, total, cidade) VALUES (?, ?, ?, ?, ?)";
            $result = executeCommand($pdo, $sql, [$_SESSION['usuario_id'], $produto_id, $quantidade, $total, $cidade]);
            
            if (!isset($result['error'])) {
                // Atualizar estoque
                $sql = "UPDATE produtos SET estoque = estoque - ? WHERE id = ?";
                executeCommand($pdo, $sql, [$quantidade, $produto_id]);
                
                $mensagem = "Venda registrada com sucesso! Cidade: " . $cidade;
            } else {
                $erro = "Erro ao registrar venda: " . $result['error'];
            }
        } else {
            $erro = "Estoque insuficiente! Disponível: " . $produto['estoque'];
        }
    } else {
        $erro = "Produto não encontrado!";
    }
}

// Processar devolução
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['devolver_venda'])) {
    $venda_id = $_POST['venda_id'];
    
    // Buscar venda
    $sql = "SELECT * FROM vendas WHERE id = ?";
    $venda = executeQuery($pdo, $sql, [$venda_id]);
    
    if ($venda && count($venda) > 0) {
        $venda = $venda[0];
        
        // Restaurar estoque
        $sql = "UPDATE produtos SET estoque = estoque + ? WHERE id = ?";
        executeCommand($pdo, $sql, [$venda['quantidade'], $venda['produto_id']]);
        
        // Excluir venda
        $sql = "DELETE FROM vendas WHERE id = ?";
        $result = executeCommand($pdo, $sql, [$venda_id]);
        
        if (!isset($result['error'])) {
            $mensagem = "Venda devolvida com sucesso!";
        } else {
            $erro = "Erro ao devolver venda: " . $result['error'];
        }
    } else {
        $erro = "Venda não encontrada!";
    }
}

// Buscar produtos disponíveis
$sql = "SELECT * FROM produtos WHERE ativo = 1 AND estoque > 0 ORDER BY nome";
$produtos = executeQuery($pdo, $sql);

// Buscar vendas de hoje
$sql = "SELECT v.*, p.nome as produto_nome 
        FROM vendas v 
        INNER JOIN produtos p ON v.produto_id = p.id 
        WHERE DATE(v.data_venda) = CURDATE() 
        ORDER BY v.data_venda DESC";
$vendas_hoje = executeQuery($pdo, $sql);

// Estatísticas
$sql = "SELECT COUNT(*) as total, COALESCE(SUM(total), 0) as faturamento 
        FROM vendas WHERE DATE(data_venda) = CURDATE()";
$stats = executeQuery($pdo, $sql);
$stats = $stats[0] ?? ['total' => 0, 'faturamento' => 0];

// Estatísticas por cidade
$sql_cidades = "SELECT cidade, COUNT(*) as total_vendas, COALESCE(SUM(total), 0) as faturamento 
                FROM vendas 
                WHERE DATE(data_venda) = CURDATE() 
                GROUP BY cidade 
                ORDER BY faturamento DESC";
$stats_cidades = executeQuery($pdo, $sql_cidades);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendas - Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
    <style>
        .cidade-badge {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: bold;
            background: #e7f3ff;
            color: #0c5460;
        }
        
        .stats-cidades {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .cidade-stat {
            background: white;
            padding: 10px;
            border-radius: var(--border-radius);
            text-align: center;
            box-shadow: var(--box-shadow);
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="logo">💰 Vendas</div>
        <button class="mobile-menu-btn" onclick="toggleMenu()">☰</button>
    </div>

    <div class="mobile-menu" id="mobileMenu">
        <a href="dashboard.php"><span>📊</span> Dashboard</a>
        <a href="vendas.php" class="active"><span>💰</span> Vendas</a>
        <a href="estoque.php"><span>📦</span> Estoque</a>
        <a href="fabricacao.php"><span>👩‍🍳</span> Fabricação</a>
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

            <!-- Stats Reais -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Vendas Hoje</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">R$ <?php echo number_format($stats['faturamento'], 2, ',', '.'); ?></div>
                    <div class="stat-label">Faturamento</div>
                </div>
            </div>

            <!-- Stats por Cidade -->
            <?php if(!empty($stats_cidades)): ?>
            <div class="card">
                <h3>🏙️ Vendas por Cidade - Hoje</h3>
                <div class="stats-cidades">
                    <?php foreach($stats_cidades as $cidade_stat): ?>
                        <div class="cidade-stat">
                            <div style="font-weight: bold; font-size: 12px;"><?php echo $cidade_stat['cidade']; ?></div>
                            <div style="font-size: 14px; color: var(--success-color);">
                                <?php echo $cidade_stat['total_vendas']; ?> vendas
                            </div>
                            <div style="font-size: 12px; color: #666;">
                                R$ <?php echo number_format($cidade_stat['faturamento'], 2, ',', '.'); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Formulário de Venda -->
            <div class="card">
                <h2>➕ Nova Venda</h2>
                <form method="POST">
                    <div class="form-group">
                        <label for="cidade">Cidade:</label>
                        <select id="cidade" name="cidade" required>
                            <option value="Garanhuns">Garanhuns</option>
                            <option value="Arapiraca">Arapiraca</option>
                            <option value="Arcoverde">Arcoverde</option>
                            <option value="Pesqueira">Pesqueira</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="produto_id">Produto:</label>
                        <select id="produto_id" name="produto_id" required onchange="atualizarPreco()">
                            <option value="">Selecione um produto</option>
                            <?php foreach($produtos as $produto): ?>
                                <option value="<?php echo $produto['id']; ?>" data-preco="<?php echo $produto['preco']; ?>" data-estoque="<?php echo $produto['estoque']; ?>">
                                    <?php echo htmlspecialchars($produto['nome']); ?> - 
                                    R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?> 
                                    (Estoque: <?php echo $produto['estoque']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="quantidade">Quantidade:</label>
                        <input type="number" id="quantidade" name="quantidade" value="1" min="1" required onchange="calcularTotal()">
                    </div>

                    <div class="form-group">
                        <label>Total: R$ <span id="total">0,00</span></label>
                    </div>

                    <button type="submit" name="registrar_venda" class="btn btn-success">💰 Registrar Venda</button>
                </form>
            </div>

            <!-- Vendas de Hoje Reais -->
            <div class="card">
                <h2>📋 Vendas de Hoje</h2>
                <?php if(empty($vendas_hoje)): ?>
                    <p class="text-center">Nenhuma venda hoje</p>
                <?php else: ?>
                    <?php foreach($vendas_hoje as $venda): ?>
                        <div class="producao-item">
                            <div style="display: flex; justify-content: between; align-items: start;">
                                <div style="flex: 1;">
                                    <strong><?php echo htmlspecialchars($venda['produto_nome']); ?></strong><br>
                                    <small><?php echo $venda['quantidade']; ?>x - R$ <?php echo number_format($venda['total'], 2, ',', '.'); ?></small>
                                </div>
                                <div style="text-align: right;">
                                    <span class="cidade-badge"><?php echo $venda['cidade']; ?></span><br>
                                    <small><?php echo date('H:i', strtotime($venda['data_venda'])); ?></small>
                                </div>
                            </div>
                            <form method="POST" style="margin-top: 10px;">
                                <input type="hidden" name="venda_id" value="<?php echo $venda['id']; ?>">
                                <button type="submit" name="devolver_venda" class="btn btn-danger btn-small" 
                                        onclick="return confirm('Devolver esta venda?')">
                                    ↶ Devolver
                                </button>
                            </form>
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
        <a href="vendas.php" class="nav-item active">
            <span class="nav-icon">💰</span>
            <span>Vendas</span>
        </a>
        <a href="produtos.php" class="nav-item">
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

        function atualizarPreco() {
            calcularTotal();
            
            // Atualizar quantidade máxima baseada no estoque
            const select = document.getElementById('produto_id');
            const selectedOption = select.options[select.selectedIndex];
            const estoque = selectedOption ? parseInt(selectedOption.getAttribute('data-estoque')) : 0;
            const quantidadeInput = document.getElementById('quantidade');
            
            quantidadeInput.setAttribute('max', estoque);
            
            if (parseInt(quantidadeInput.value) > estoque) {
                quantidadeInput.value = estoque;
                calcularTotal();
            }
        }

        function calcularTotal() {
            const select = document.getElementById('produto_id');
            const selectedOption = select.options[select.selectedIndex];
            const preco = selectedOption ? parseFloat(selectedOption.getAttribute('data-preco')) : 0;
            const quantidade = parseInt(document.getElementById('quantidade').value) || 0;
            const total = (preco * quantidade).toFixed(2);
            
            document.getElementById('total').textContent = total;
        }

        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            calcularTotal();
        });
    </script>
</body>
</html>