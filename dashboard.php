<?php
include 'config.php';
verificarLogin();

// Buscar estatísticas reais do banco
$stats = [];

// Vendas hoje
$sql = "SELECT COUNT(*) as total, COALESCE(SUM(total), 0) as faturamento 
        FROM vendas WHERE DATE(data_venda) = CURDATE()";
$result = executeQuery($pdo, $sql);
$stats['vendas_hoje'] = $result[0]['total'] ?? 0;
$stats['faturamento_hoje'] = $result[0]['faturamento'] ?? 0;

// Total produtos
$sql = "SELECT COUNT(*) as total FROM produtos WHERE ativo = 1";
$result = executeQuery($pdo, $sql);
$stats['total_produtos'] = $result[0]['total'] ?? 0;

// Estoque baixo
$sql = "SELECT COUNT(*) as total FROM produtos WHERE estoque <= 5 AND estoque > 0";
$result = executeQuery($pdo, $sql);
$stats['estoque_baixo'] = $result[0]['total'] ?? 0;

// Despesas do mês
$sql = "SELECT COALESCE(SUM(valor), 0) as total FROM despesas 
        WHERE MONTH(data_despesa) = MONTH(CURDATE()) 
        AND YEAR(data_despesa) = YEAR(CURDATE())";
$result = executeQuery($pdo, $sql);
$stats['despesas_mes'] = $result[0]['total'] ?? 0;

// Atividade recente (últimas 5 vendas)
$sql = "SELECT p.nome as produto_nome, v.quantidade, v.total, v.data_venda 
        FROM vendas v 
        INNER JOIN produtos p ON v.produto_id = p.id 
        ORDER BY v.data_venda DESC 
        LIMIT 5";
$vendas_recentes = executeQuery($pdo, $sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
</head>
<body>
    <!-- Header e Menu (mesmo código anterior) -->
    <div class="mobile-header">
        <div class="logo">🍰 Dashboard</div>
        <button class="mobile-menu-btn" onclick="toggleMenu()">☰</button>
    </div>

    <div class="mobile-menu" id="mobileMenu">
        <a href="dashboard.php"><span>📊</span> Dashboard</a>
        <a href="vendas.php"><span>💰</span> Vendas</a>
        <a href="estoque.php"><span>📦</span> Estoque</a>
        <a href="fabricacao.php" class="active"><span>👩‍🍳</span> Fabricação</a>
        <a href="despesas.php"><span>💸</span> Despesas</a>
        <a href="produtos.php"><span>🎂</span> Produtos</a>
        <a href="relatorios.php"><span>📊</span> Relatórios</a>
        <a href="logout.php"><span>🚪</span> Sair</a>
    </div>

   

    <div class="main-content">
        <div class="container">
            <!-- User Info -->
            <div class="card">
                <h3>👋 Olá, <?php echo $_SESSION['nome_usuario']; ?></h3>
                <p>Você está logado como <strong><?php echo $_SESSION['tipo_usuario']; ?></strong></p>
            </div>

            <!-- Quick Stats com dados reais -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['vendas_hoje']; ?></div>
                    <div class="stat-label">Vendas Hoje</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number">R$ <?php echo number_format($stats['faturamento_hoje'], 2, ',', '.'); ?></div>
                    <div class="stat-label">Faturamento</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_produtos']; ?></div>
                    <div class="stat-label">Produtos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['estoque_baixo']; ?></div>
                    <div class="stat-label">Estoque Baixo</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card">
                <h2>🚀 Ações Rápidas</h2>
                <div class="grid-2">
                    <a href="produtos.php" class="btn btn-secondary">🎂 Ver Produtos</a>
                    <?php if(isVendedor()): ?>
                        <a href="vendas.php" class="btn btn-success">💰 Nova Venda</a>
                        <a href="estoque.php" class="btn btn-warning">📦 Estoque</a>
                        <a href="fabricacao.php" class="btn btn-info">👩‍🍳 Produção</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Atividade Recente Real -->
            <div class="card">
                <h2>📋 Atividade Recente</h2>
                <?php if(empty($vendas_recentes)): ?>
                    <p class="text-center">Nenhuma venda recente</p>
                <?php else: ?>
                    <?php foreach($vendas_recentes as $venda): ?>
                        <div style="padding: 10px; border-bottom: 1px solid #eee;">
                            <strong>✅ Venda - <?php echo $venda['produto_nome']; ?></strong><br>
                            <small><?php echo $venda['quantidade']; ?>x - R$ <?php echo number_format($venda['total'], 2, ',', '.'); ?></small><br>
                            <small><?php echo date('d/m H:i', strtotime($venda['data_venda'])); ?></small>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Vendas por Cidade Hoje -->
            <div class="card">
                <h3>🏙️ Vendas por Cidade - Hoje</h3>
                <?php
                $sql_cidades_hoje = "SELECT cidade, COUNT(*) as total, COALESCE(SUM(total), 0) as faturamento 
                                    FROM vendas 
                                    WHERE DATE(data_venda) = CURDATE() 
                                    GROUP BY cidade 
                                    ORDER BY faturamento DESC 
                                    LIMIT 4";
                $cidades_hoje = executeQuery($pdo, $sql_cidades_hoje);
                ?>
                
                <?php if(empty($cidades_hoje)): ?>
                    <p class="text-center">Nenhuma venda hoje</p>
                <?php else: ?>
                    <div class="stats-grid">
                        <?php foreach($cidades_hoje as $cidade): ?>
                            <div class="stat-card">
                                <div class="stat-number"><?php echo $cidade['total']; ?></div>
                                <div class="stat-label"><?php echo $cidade['cidade']; ?></div>
                                <div style="font-size: 11px; color: #666;">
                                    R$ <?php echo number_format($cidade['faturamento'], 0, ',', '.'); ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item active">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>
        <?php if(isVendedor()): ?>
            <a href="vendas.php" class="nav-item">
                <span class="nav-icon">💰</span>
                <span>Vendas</span>
            </a>
        <?php endif; ?>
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

        // Carregar estatísticas
        async function loadStats() {
            try {
                const response = await fetch('api/stats.php');
                const data = await response.json();
                
                document.getElementById('statVendas').textContent = data.vendas_hoje || '0';
                document.getElementById('statProdutos').textContent = data.total_produtos || '0';
                document.getElementById('statEstoque').textContent = data.estoque_baixo || '0';
                document.getElementById('statDespesas').textContent = data.total_despesas || '0';
                
                // Atualizar atividade recente
                if (data.atividade_recente) {
                    document.getElementById('recentActivity').innerHTML = data.atividade_recente;
                }
            } catch (error) {
                console.error('Erro ao carregar estatísticas:', error);
            }
        }

        // Carregar stats quando a página carregar
        document.addEventListener('DOMContentLoaded', loadStats);
    </script>
</body>
</html>