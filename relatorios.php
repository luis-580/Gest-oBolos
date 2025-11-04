<?php
include 'config.php';
verificarLogin();

if (!isAdm()) {
    header('Location: index.php');
    exit();
}

// Definir período padrão
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-t');

// Validar datas
if ($data_inicio > $data_fim) {
    $data_inicio = $data_fim;
}

// Estatísticas de Vendas
$sql_vendas = "SELECT 
               COUNT(*) as total_vendas,
               COALESCE(SUM(total), 0) as faturamento_total,
               COALESCE(AVG(total), 0) as ticket_medio,
               COALESCE(SUM(quantidade), 0) as total_itens_vendidos
               FROM vendas 
               WHERE DATE(data_venda) BETWEEN ? AND ?";
$estatisticas_vendas = executeQuery($pdo, $sql_vendas, [$data_inicio, $data_fim]);
$estatisticas_vendas = $estatisticas_vendas[0] ?? ['total_vendas' => 0, 'faturamento_total' => 0, 'ticket_medio' => 0, 'total_itens_vendidos' => 0];

// Estatísticas de Despesas
$sql_despesas = "SELECT 
                 COUNT(*) as total_despesas,
                 COALESCE(SUM(valor), 0) as total_despesas_valor,
                 COALESCE(AVG(valor), 0) as media_despesas
                 FROM despesas 
                 WHERE data_despesa BETWEEN ? AND ?";
$estatisticas_despesas = executeQuery($pdo, $sql_despesas, [$data_inicio, $data_fim]);
$estatisticas_despesas = $estatisticas_despesas[0] ?? ['total_despesas' => 0, 'total_despesas_valor' => 0, 'media_despesas' => 0];

// Calcular lucro/prejuízo
$lucro_bruto = $estatisticas_vendas['faturamento_total'] - $estatisticas_despesas['total_despesas_valor'];
$margem_lucro = $estatisticas_vendas['faturamento_total'] > 0 ? 
    ($lucro_bruto / $estatisticas_vendas['faturamento_total']) * 100 : 0;

// Vendas por dia (para gráfico)
$sql_vendas_dia = "SELECT 
                   DATE(data_venda) as data,
                   COUNT(*) as quantidade_vendas,
                   COALESCE(SUM(total), 0) as faturamento_dia
                   FROM vendas 
                   WHERE DATE(data_venda) BETWEEN ? AND ?
                   GROUP BY DATE(data_venda)
                   ORDER BY data";
$vendas_por_dia = executeQuery($pdo, $sql_vendas_dia, [$data_inicio, $data_fim]);

// Produtos mais vendidos
$sql_produtos_vendidos = "SELECT 
                          p.nome,
                          p.preco,
                          SUM(v.quantidade) as total_vendido,
                          SUM(v.total) as faturamento_produto
                          FROM vendas v
                          INNER JOIN produtos p ON v.produto_id = p.id
                          WHERE DATE(v.data_venda) BETWEEN ? AND ?
                          GROUP BY p.id, p.nome, p.preco
                          ORDER BY total_vendido DESC
                          LIMIT 10";
$produtos_mais_vendidos = executeQuery($pdo, $sql_produtos_vendidos, [$data_inicio, $data_fim]);

// Despesas por categoria
$sql_despesas_categoria = "SELECT 
                           categoria,
                           SUM(valor) as total_categoria
                           FROM despesas 
                           WHERE data_despesa BETWEEN ? AND ?
                           GROUP BY categoria
                           ORDER BY total_categoria DESC
                           LIMIT 8";
$despesas_por_categoria = executeQuery($pdo, $sql_despesas_categoria, [$data_inicio, $data_fim]);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatórios - Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .filtros {
            background: white;
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 15px;
            box-shadow: var(--box-shadow);
        }
        
        .resumo-financeiro {
            background: white;
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 15px;
            box-shadow: var(--box-shadow);
        }
        
        .resumo-item {
            display: flex;
            justify-content: space-between;
            padding: 10px;
            border-bottom: 1px solid #eee;
        }
        
        .resumo-total {
            font-weight: bold;
            font-size: 16px;
            background: #e7f3ff;
            border-radius: 5px;
        }
        
        .chart-container {
            background: white;
            padding: 15px;
            border-radius: var(--border-radius);
            margin-bottom: 15px;
            box-shadow: var(--box-shadow);
            height: 300px;
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="logo">📈 Relatórios</div>
        <button class="mobile-menu-btn" onclick="toggleMenu()">☰</button>
    </div>

    <div class="mobile-menu" id="mobileMenu">
        <a href="dashboard.php"><span>📊</span> Dashboard</a>
        <a href="vendas.php"><span>💰</span> Vendas</a>
        <a href="estoque.php"><span>📦</span> Estoque</a>
        <a href="fabricacao.php"><span>👩‍🍳</span> Fabricação</a>
        <a href="despesas.php"><span>💸</span> Despesas</a>
        <a href="relatorios.php" class="active"><span>📈</span> Relatórios</a>
        <a href="gerenciar_usuarios.php"><span>👥</span> Usuários</a>
        <a href="logout.php"><span>🚪</span> Sair</a>
    </div>

    <div class="main-content">
        <div class="container">
            <!-- Filtros -->
            <div class="filtros">
                <h3>📅 Filtrar Período</h3>
                <form method="GET">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="data_inicio">Data Início:</label>
                            <input type="date" id="data_inicio" name="data_inicio" value="<?php echo $data_inicio; ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="data_fim">Data Fim:</label>
                            <input type="date" id="data_fim" name="data_fim" value="<?php echo $data_fim; ?>" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success">Aplicar Filtro</button>
                    <a href="relatorios.php" class="btn btn-secondary">Período Atual</a>
                </form>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $estatisticas_vendas['total_vendas']; ?></div>
                    <div class="stat-label">Vendas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: var(--success-color);">
                        R$ <?php echo number_format($estatisticas_vendas['faturamento_total'], 2, ',', '.'); ?>
                    </div>
                    <div class="stat-label">Faturamento</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: var(--danger-color);">
                        R$ <?php echo number_format($estatisticas_despesas['total_despesas_valor'], 2, ',', '.'); ?>
                    </div>
                    <div class="stat-label">Despesas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: <?php echo $lucro_bruto >= 0 ? 'var(--success-color)' : 'var(--danger-color)'; ?>;">
                        R$ <?php echo number_format($lucro_bruto, 2, ',', '.'); ?>
                    </div>
                    <div class="stat-label"><?php echo $lucro_bruto >= 0 ? 'Lucro' : 'Prejuízo'; ?></div>
                </div>
            </div>

            <!-- Resumo Financeiro -->
            <div class="resumo-financeiro">
                <h3>💰 Resumo Financeiro</h3>
                <div class="resumo-item">
                    <span>Faturamento com Vendas:</span>
                    <strong style="color: var(--success-color);">
                        R$ <?php echo number_format($estatisticas_vendas['faturamento_total'], 2, ',', '.'); ?>
                    </strong>
                </div>
                <div class="resumo-item">
                    <span>Total de Despesas:</span>
                    <strong style="color: var(--danger-color);">
                        R$ <?php echo number_format($estatisticas_despesas['total_despesas_valor'], 2, ',', '.'); ?>
                    </strong>
                </div>
                <div class="resumo-item resumo-total">
                    <span><?php echo $lucro_bruto >= 0 ? 'Lucro Líquido:' : 'Prejuízo:'; ?></span>
                    <strong style="color: <?php echo $lucro_bruto >= 0 ? 'var(--success-color)' : 'var(--danger-color)'; ?>;">
                        R$ <?php echo number_format($lucro_bruto, 2, ',', '.'); ?>
                    </strong>
                </div>
                <div class="resumo-item">
                    <span>Margem de <?php echo $lucro_bruto >= 0 ? 'Lucro' : 'Prejuízo'; ?>:</span>
                    <strong style="color: <?php echo $lucro_bruto >= 0 ? 'var(--success-color)' : 'var(--danger-color)'; ?>;">
                        <?php echo number_format($margem_lucro, 2, ',', '.'); ?>%
                    </strong>
                </div>
            </div>

            <!-- Gráfico de Vendas -->
            <div class="chart-container">
                <h3>📈 Vendas por Dia</h3>
                <canvas id="graficoVendas"></canvas>
            </div>

            <div class="grid-2">
                <!-- Produtos Mais Vendidos -->
                <div class="card">
                    <h3>🏆 Produtos Mais Vendidos</h3>
                    <?php if(empty($produtos_mais_vendidos)): ?>
                        <p class="text-center">Nenhuma venda no período</p>
                    <?php else: ?>
                        <?php foreach($produtos_mais_vendidos as $produto): ?>
                            <div style="display: flex; justify-content: between; align-items: center; padding: 10px; border-bottom: 1px solid #eee;">
                                <div style="flex: 1;">
                                    <strong><?php echo htmlspecialchars($produto['nome']); ?></strong><br>
                                    <small><?php echo $produto['total_vendido']; ?> unidades</small>
                                </div>
                                <div style="text-align: right;">
                                    <strong style="color: var(--success-color);">
                                        R$ <?php echo number_format($produto['faturamento_produto'], 2, ',', '.'); ?>
                                    </strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Vendas por Cidade -->
                <div class="card">
                    <h3>🏙️ Vendas por Cidade</h3>
                    <?php
                    $sql_vendas_cidade = "SELECT cidade, COUNT(*) as total_vendas, COALESCE(SUM(total), 0) as faturamento 
                                        FROM vendas 
                                        WHERE DATE(data_venda) BETWEEN ? AND ?
                                        GROUP BY cidade 
                                        ORDER BY faturamento DESC";
                    $vendas_por_cidade = executeQuery($pdo, $sql_vendas_cidade, [$data_inicio, $data_fim]);
                    ?>
                    
                    <?php if(empty($vendas_por_cidade)): ?>
                        <p class="text-center">Nenhuma venda no período</p>
                    <?php else: ?>
                        <?php foreach($vendas_por_cidade as $cidade): ?>
                            <div style="display: flex; justify-content: between; align-items: center; padding: 10px; border-bottom: 1px solid #eee;">
                                <div style="flex: 1;">
                                    <strong><?php echo $cidade['cidade']; ?></strong><br>
                                    <small><?php echo $cidade['total_vendas']; ?> vendas</small>
                                </div>
                                <div style="text-align: right;">
                                    <strong style="color: var(--success-color);">
                                        R$ <?php echo number_format($cidade['faturamento'], 2, ',', '.'); ?>
                                    </strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Despesas por Categoria -->
                <div class="card">
                    <h3>💸 Despesas por Categoria</h3>
                    <?php if(empty($despesas_por_categoria)): ?>
                        <p class="text-center">Nenhuma despesa no período</p>
                    <?php else: ?>
                        <?php foreach($despesas_por_categoria as $categoria): ?>
                            <div style="display: flex; justify-content: between; align-items: center; padding: 10px; border-bottom: 1px solid #eee;">
                                <div>
                                    <span class="badge badge-secondary"><?php echo $categoria['categoria']; ?></span>
                                </div>
                                <div style="text-align: right;">
                                    <strong style="color: var(--danger-color);">
                                        R$ <?php echo number_format($categoria['total_categoria'], 2, ',', '.'); ?>
                                    </strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item">
            <span class="nav-icon">📊</span>
            <span>Dashboard</span>
        </a>
        <a href="relatorios.php" class="nav-item active">
            <span class="nav-icon">📈</span>
            <span>Relatórios</span>
        </a>
        <a href="gerenciar_usuarios.php" class="nav-item">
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

        // Gráfico de Vendas
        <?php if(!empty($vendas_por_dia)): ?>
        const ctxVendas = document.getElementById('graficoVendas').getContext('2d');
        const graficoVendas = new Chart(ctxVendas, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_map(function($v) { 
                    return date('d/m', strtotime($v['data'])); 
                }, $vendas_por_dia)); ?>,
                datasets: [{
                    label: 'Faturamento (R$)',
                    data: <?php echo json_encode(array_column($vendas_por_dia, 'faturamento_dia')); ?>,
                    backgroundColor: '#28a745',
                    borderColor: '#218838',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'R$ ' + value.toFixed(2);
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return 'Faturamento: R$ ' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                }
            }
        });
        <?php endif; ?>

        // Validação de datas
        document.getElementById('data_fim').addEventListener('change', function() {
            const dataInicio = document.getElementById('data_inicio');
            if (this.value < dataInicio.value) {
                dataInicio.value = this.value;
            }
        });

        document.getElementById('data_inicio').addEventListener('change', function() {
            const dataFim = document.getElementById('data_fim');
            if (this.value > dataFim.value) {
                dataFim.value = this.value;
            }
        });
    </script>
</body>
</html>