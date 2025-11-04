<?php
include 'config.php';
verificarLogin();

// Processar ações
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['adicionar_insumo'])) {
        $nome = $_POST['nome'];
        $categoria = $_POST['categoria'];
        $quantidade = $_POST['quantidade'];
        $unidade_medida = $_POST['unidade_medida'];
        $estoque_minimo = $_POST['estoque_minimo'];
        $custo_unitario = $_POST['custo_unitario'];
        
        $sql = "INSERT INTO estoque_insumos (nome, categoria, quantidade, unidade_medida, estoque_minimo, custo_unitario) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $result = executeCommand($pdo, $sql, [$nome, $categoria, $quantidade, $unidade_medida, $estoque_minimo, $custo_unitario]);
        
        if (!isset($result['error'])) {
            $mensagem = "Insumo adicionado com sucesso!";
        } else {
            $erro = "Erro ao adicionar insumo: " . $result['error'];
        }
    }
    
    if (isset($_POST['ajustar_estoque'])) {
        $insumo_id = $_POST['insumo_id'];
        $tipo_ajuste = $_POST['tipo_ajuste'];
        $quantidade_ajuste = $_POST['quantidade_ajuste'];
        
        $sql = "SELECT quantidade FROM estoque_insumos WHERE id = ?";
        $insumo = executeQuery($pdo, $sql, [$insumo_id]);
        
        if ($insumo && count($insumo) > 0) {
            $insumo = $insumo[0];
            $nova_quantidade = $tipo_ajuste == 'entrada' ? 
                $insumo['quantidade'] + $quantidade_ajuste : 
                $insumo['quantidade'] - $quantidade_ajuste;
            
            if ($nova_quantidade >= 0) {
                $sql = "UPDATE estoque_insumos SET quantidade = ? WHERE id = ?";
                $result = executeCommand($pdo, $sql, [$nova_quantidade, $insumo_id]);
                
                if (!isset($result['error'])) {
                    $mensagem = "Estoque ajustado com sucesso!";
                } else {
                    $erro = "Erro ao ajustar estoque: " . $result['error'];
                }
            } else {
                $erro = "Quantidade insuficiente em estoque!";
            }
        }
    }
}

// Buscar insumos
$sql = "SELECT * FROM estoque_insumos ORDER BY categoria, nome";
$insumos = executeQuery($pdo, $sql);

// Estatísticas
$sql = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN quantidade <= estoque_minimo THEN 1 ELSE 0 END) as estoque_baixo,
        SUM(CASE WHEN quantidade = 0 THEN 1 ELSE 0 END) as sem_estoque,
        SUM(quantidade * custo_unitario) as valor_total
        FROM estoque_insumos";
$stats = executeQuery($pdo, $sql);
$stats = $stats[0] ?? ['total' => 0, 'estoque_baixo' => 0, 'sem_estoque' => 0, 'valor_total' => 0];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estoque - Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
    <style>
        .insumo-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary-color);
        }
        
        .insumo-estoque-baixo {
            border-left-color: var(--warning-color);
            background: #fff3cd;
        }
        
        .insumo-sem-estoque {
            border-left-color: var(--danger-color);
            background: #f8d7da;
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="logo">📦 Estoque</div>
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

            <!-- Stats Reais -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Itens</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['estoque_baixo']; ?></div>
                    <div class="stat-label">Estoque Baixo</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['sem_estoque']; ?></div>
                    <div class="stat-label">Sem Estoque</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">R$ <?php echo number_format($stats['valor_total'], 2, ',', '.'); ?></div>
                    <div class="stat-label">Valor Total</div>
                </div>
            </div>

            <!-- Novo Insumo -->
            <div class="card">
                <h2>➕ Novo Insumo</h2>
                <form method="POST">
                    <div class="form-group">
                        <input type="text" name="nome" placeholder="Nome do insumo" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <select name="categoria" required>
                                <option value="">Categoria</option>
                                <option value="Secos">Secos</option>
                                <option value="Frescos">Frescos</option>
                                <option value="Laticínios">Laticínios</option>
                                <option value="Outros">Outros</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <select name="unidade_medida" required>
                                <option value="">Unidade</option>
                                <option value="kg">kg</option>
                                <option value="g">g</option>
                                <option value="litros">litros</option>
                                <option value="un">unidades</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <input type="number" name="quantidade" placeholder="Quantidade" step="0.001" required>
                        </div>
                        <div class="form-group">
                            <input type="number" name="estoque_minimo" placeholder="Estoque mínimo" step="0.001" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <input type="number" name="custo_unitario" placeholder="Custo unitário" step="0.01" required>
                    </div>
                    <button type="submit" name="adicionar_insumo" class="btn btn-success">Adicionar</button>
                </form>
            </div>

            <!-- Lista de Insumos Reais -->
            <div class="card">
                <h2>📋 Itens em Estoque</h2>
                <?php if(empty($insumos)): ?>
                    <p class="text-center">Nenhum insumo cadastrado</p>
                <?php else: ?>
                    <?php 
                    $categoria_anterior = '';
                    foreach($insumos as $insumo): 
                        // Determinar status
                        $classe = '';
                        $badge = '';
                        $texto = '';
                        
                        if ($insumo['quantidade'] == 0) {
                            $classe = 'insumo-sem-estoque';
                            $badge = 'badge-danger';
                            $texto = 'Sem Estoque';
                        } elseif ($insumo['quantidade'] <= $insumo['estoque_minimo']) {
                            $classe = 'insumo-estoque-baixo';
                            $badge = 'badge-warning';
                            $texto = 'Estoque Baixo';
                        } else {
                            $badge = 'badge-success';
                            $texto = 'Normal';
                        }
                        
                        // Mostrar cabeçalho de categoria se mudou
                        if ($insumo['categoria'] != $categoria_anterior) {
                            $categoria_anterior = $insumo['categoria'];
                            echo '<div style="font-weight: bold; margin: 15px 0 5px 0;">📁 ' . $insumo['categoria'] . '</div>';
                        }
                    ?>
                        <div class="insumo-card <?php echo $classe; ?>">
                            <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 10px;">
                                <div style="flex: 1;">
                                    <div style="font-weight: bold; font-size: 16px;"><?php echo htmlspecialchars($insumo['nome']); ?></div>
                                </div>
                                <span class="badge <?php echo $badge; ?>"><?php echo $texto; ?></span>
                            </div>
                            
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; font-size: 12px;">
                                <div>
                                    <strong>Estoque:</strong><br>
                                    <?php echo number_format($insumo['quantidade'], 3, ',', '.'); ?> <?php echo $insumo['unidade_medida']; ?>
                                </div>
                                <div>
                                    <strong>Mínimo:</strong><br>
                                    <?php echo number_format($insumo['estoque_minimo'], 3, ',', '.'); ?> <?php echo $insumo['unidade_medida']; ?>
                                </div>
                            </div>
                            
                            <div style="margin-top: 10px; font-size: 12px;">
                                <strong>Custo:</strong> R$ <?php echo number_format($insumo['custo_unitario'], 2, ',', '.'); ?><br>
                                <strong>Total:</strong> R$ <?php echo number_format($insumo['quantidade'] * $insumo['custo_unitario'], 2, ',', '.'); ?>
                            </div>
                            
                            <!-- Formulário para ajustar estoque -->
                            <form method="POST" style="margin-top: 10px; display: flex; gap: 5px;">
                                <input type="hidden" name="insumo_id" value="<?php echo $insumo['id']; ?>">
                                <select name="tipo_ajuste" style="flex: 1; padding: 5px;">
                                    <option value="entrada">Entrada</option>
                                    <option value="saida">Saída</option>
                                </select>
                                <input type="number" name="quantidade_ajuste" placeholder="Qtd" step="0.001" 
                                       style="flex: 1; padding: 5px;" required>
                                <button type="submit" name="ajustar_estoque" class="btn btn-success btn-small">
                                    OK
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
        <a href="vendas.php" class="nav-item">
            <span class="nav-icon">💰</span>
            <span>Vendas</span>
        </a>
        <a href="estoque.php" class="nav-item active">
            <span class="nav-icon">📦</span>
            <span>Estoque</span>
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