<?php
include 'config.php';
verificarLogin();

// Processar nova produção
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['registrar_producao'])) {
        $funcionaria_id = $_POST['funcionaria_id'];
        $produto_id = $_POST['produto_id'];
        $quantidade = $_POST['quantidade'];
        $turno = $_POST['turno'];
        $observacoes = $_POST['observacoes'] ?? '';
        
        // Registrar produção
        $sql = "INSERT INTO producao (funcionaria_id, produto_id, quantidade, turno, observacoes, data_producao) 
                VALUES (?, ?, ?, ?, ?, CURDATE())";
        $result = executeCommand($pdo, $sql, [$funcionaria_id, $produto_id, $quantidade, $turno, $observacoes]);
        
        if (!isset($result['error'])) {
            // Atualizar estoque do produto
            $sql = "UPDATE produtos SET estoque = estoque + ? WHERE id = ?";
            executeCommand($pdo, $sql, [$quantidade, $produto_id]);
            
            $mensagem = "Produção registrada com sucesso! Estoque atualizado.";
        } else {
            $erro = "Erro ao registrar produção: " . $result['error'];
        }
    }
    
    if (isset($_POST['adicionar_funcionaria'])) {
        $nome = $_POST['nome'];
        $email = $_POST['email'] ?? '';
        $telefone = $_POST['telefone'] ?? '';
        $cargo = $_POST['cargo'];
        $data_admissao = $_POST['data_admissao'];
        
        $sql = "INSERT INTO funcionarias (nome, email, telefone, cargo, data_admissao) 
                VALUES (?, ?, ?, ?, ?)";
        $result = executeCommand($pdo, $sql, [$nome, $email, $telefone, $cargo, $data_admissao]);
        
        if (!isset($result['error'])) {
            $mensagem = "Funcionária adicionada com sucesso!";
        } else {
            $erro = "Erro ao adicionar funcionária: " . $result['error'];
        }
    }
    
    if (isset($_POST['excluir_producao'])) {
        $producao_id = $_POST['producao_id'];
        
        // Buscar produção para remover do estoque
        $sql = "SELECT produto_id, quantidade FROM producao WHERE id = ?";
        $producao = executeQuery($pdo, $sql, [$producao_id]);
        
        if ($producao && count($producao) > 0) {
            $producao = $producao[0];
            
            // Remover do estoque
            $sql = "UPDATE produtos SET estoque = estoque - ? WHERE id = ?";
            executeCommand($pdo, $sql, [$producao['quantidade'], $producao['produto_id']]);
            
            // Excluir produção
            $sql = "DELETE FROM producao WHERE id = ?";
            $result = executeCommand($pdo, $sql, [$producao_id]);
            
            if (!isset($result['error'])) {
                $mensagem = "Produção excluída com sucesso! Estoque ajustado.";
            } else {
                $erro = "Erro ao excluir produção: " . $result['error'];
            }
        }
    }
}

// Buscar dados do banco
$sql_funcionarias = "SELECT * FROM funcionarias WHERE ativa = 1 ORDER BY nome";
$funcionarias = executeQuery($pdo, $sql_funcionarias);

$sql_produtos = "SELECT * FROM produtos WHERE ativo = 1 ORDER BY nome";
$produtos = executeQuery($pdo, $sql_produtos);

// Produção de hoje
$sql_producao = "SELECT p.*, f.nome as funcionaria_nome, f.cargo, pr.nome as produto_nome 
                 FROM producao p 
                 INNER JOIN funcionarias f ON p.funcionaria_id = f.id 
                 INNER JOIN produtos pr ON p.produto_id = pr.id 
                 WHERE p.data_producao = CURDATE() 
                 ORDER BY p.data_criacao DESC";
$producao_hoje = executeQuery($pdo, $sql_producao);

// Estatísticas
$sql_stats = "SELECT 
              COUNT(*) as total_producoes,
              SUM(quantidade) as total_bolos,
              COUNT(DISTINCT funcionaria_id) as funcionarias_ativas
              FROM producao 
              WHERE data_producao = CURDATE()";
$stats = executeQuery($pdo, $sql_stats);
$stats = $stats[0] ?? ['total_producoes' => 0, 'total_bolos' => 0, 'funcionarias_ativas' => 0];

// Ranking de produção
$sql_ranking = "SELECT 
                f.nome,
                f.cargo,
                SUM(p.quantidade) as total_bolos,
                COUNT(p.id) as total_producoes
                FROM producao p
                INNER JOIN funcionarias f ON p.funcionaria_id = f.id
                WHERE p.data_producao = CURDATE()
                GROUP BY f.id, f.nome, f.cargo
                ORDER BY total_bolos DESC";
$ranking = executeQuery($pdo, $sql_ranking);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fabricação - Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
    <style>
        .tabs {
            display: flex;
            background: white;
            border-radius: var(--border-radius);
            margin-bottom: 15px;
            overflow-x: auto;
        }
        
        .tab {
            flex: 1;
            padding: 15px;
            text-align: center;
            border: none;
            background: none;
            cursor: pointer;
            white-space: nowrap;
            border-bottom: 2px solid transparent;
        }
        
        .tab.active {
            border-bottom-color: var(--primary-color);
            color: var(--primary-color);
            font-weight: bold;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .producao-item {
            background: white;
            border-radius: var(--border-radius);
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--primary-color);
        }
        
        .funcionaria-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 15px;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .turno-badge {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 11px;
            font-weight: bold;
        }
        
        .turno-manha { background: #fff3cd; color: #856404; }
        .turno-tarde { background: #d1ecf1; color: #0c5460; }
        .turno-noite { background: #e2e3e5; color: #383d41; }
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="logo">👩‍🍳 Fabricação</div>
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
                    <div class="stat-number"><?php echo $stats['total_producoes']; ?></div>
                    <div class="stat-label">Produções Hoje</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total_bolos']; ?></div>
                    <div class="stat-label">Bolos Feitos</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['funcionarias_ativas']; ?></div>
                    <div class="stat-label">Funcionárias</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo count($funcionarias); ?></div>
                    <div class="stat-label">Total na Equipe</div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="abrirTab('registrar')">📝 Registrar</button>
                <button class="tab" onclick="abrirTab('funcionarias')">👥 Equipe</button>
                <button class="tab" onclick="abrirTab('relatorio')">📊 Relatório</button>
            </div>

            <!-- Tab: Registrar Produção -->
            <div id="registrar" class="tab-content active">
                <div class="card">
                    <h2>➕ Nova Produção</h2>
                    <form method="POST">
                        <div class="form-group">
                            <label for="funcionaria_id">Funcionária:</label>
                            <select id="funcionaria_id" name="funcionaria_id" required>
                                <option value="">Selecione a funcionária</option>
                                <?php foreach($funcionarias as $func): ?>
                                    <option value="<?php echo $func['id']; ?>">
                                        <?php echo htmlspecialchars($func['nome']); ?> - <?php echo $func['cargo']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="produto_id">Produto:</label>
                            <select id="produto_id" name="produto_id" required>
                                <option value="">Selecione o produto</option>
                                <?php foreach($produtos as $prod): ?>
                                    <option value="<?php echo $prod['id']; ?>">
                                        <?php echo htmlspecialchars($prod['nome']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="quantidade">Quantidade:</label>
                                <input type="number" id="quantidade" name="quantidade" value="1" min="1" required>
                            </div>
                            <div class="form-group">
                                <label for="turno">Turno:</label>
                                <select id="turno" name="turno" required>
                                    <option value="manha">Manhã</option>
                                    <option value="tarde">Tarde</option>
                                    <option value="noite">Noite</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="observacoes">Observações:</label>
                            <textarea id="observacoes" name="observacoes" placeholder="Observações sobre a produção..."></textarea>
                        </div>

                        <button type="submit" name="registrar_producao" class="btn btn-success">Registrar Produção</button>
                    </form>
                </div>

                <div class="card">
                    <h2>📋 Produção de Hoje</h2>
                    <?php if(empty($producao_hoje)): ?>
                        <p class="text-center">Nenhuma produção hoje</p>
                    <?php else: ?>
                        <?php foreach($producao_hoje as $producao): ?>
                            <div class="producao-item">
                                <div style="display: flex; justify-content: between; align-items: start;">
                                    <div style="flex: 1;">
                                        <strong><?php echo htmlspecialchars($producao['funcionaria_nome']); ?></strong><br>
                                        <small><?php echo $producao['produto_nome']; ?> - <?php echo $producao['quantidade']; ?>x</small>
                                        <?php if($producao['observacoes']): ?>
                                            <br><small>📝 <?php echo htmlspecialchars($producao['observacoes']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                    <div style="text-align: right;">
                                        <span class="turno-badge turno-<?php echo $producao['turno']; ?>">
                                            <?php 
                                            $turnos = ['manha' => 'Manhã', 'tarde' => 'Tarde', 'noite' => 'Noite'];
                                            echo $turnos[$producao['turno']]; 
                                            ?>
                                        </span><br>
                                        <small><?php echo date('H:i', strtotime($producao['data_criacao'])); ?></small>
                                    </div>
                                </div>
                                <form method="POST" style="margin-top: 10px;">
                                    <input type="hidden" name="producao_id" value="<?php echo $producao['id']; ?>">
                                    <button type="submit" name="excluir_producao" class="btn btn-danger btn-small" 
                                            onclick="return confirm('Excluir esta produção? O estoque será ajustado.')">
                                        Excluir
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab: Funcionárias -->
            <div id="funcionarias" class="tab-content">
                <div class="card">
                    <h2>👥 Nossa Equipe</h2>
                    
                    <!-- Formulário Nova Funcionária -->
                    <div style="margin-bottom: 20px; padding: 15px; background: #f8f9fa; border-radius: var(--border-radius);">
                        <h3 style="margin-bottom: 15px;">➕ Nova Funcionária</h3>
                        <form method="POST">
                            <div class="form-group">
                                <input type="text" name="nome" placeholder="Nome completo" required>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <input type="email" name="email" placeholder="Email">
                                </div>
                                <div class="form-group">
                                    <input type="tel" name="telefone" placeholder="Telefone">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <select name="cargo" required>
                                        <option value="">Cargo</option>
                                        <option value="Confeiteira Chefe">Confeiteira Chefe</option>
                                        <option value="Confeiteira">Confeiteira</option>
                                        <option value="Auxiliar de Confeitaria">Auxiliar</option>
                                        <option value="Aprendiz">Aprendiz</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <input type="date" name="data_admissao" value="<?php echo date('Y-m-d'); ?>" required>
                                </div>
                            </div>
                            <button type="submit" name="adicionar_funcionaria" class="btn btn-success">Adicionar</button>
                        </form>
                    </div>

                    <!-- Lista de Funcionárias -->
                    <?php if(empty($funcionarias)): ?>
                        <p class="text-center">Nenhuma funcionária cadastrada</p>
                    <?php else: ?>
                        <div class="grid-2">
                            <?php foreach($funcionarias as $func): ?>
                                <div class="funcionaria-card">
                                    <div style="font-weight: bold; font-size: 16px;"><?php echo htmlspecialchars($func['nome']); ?></div>
                                    <div style="color: #666; margin-bottom: 10px;"><?php echo $func['cargo']; ?></div>
                                    <?php if($func['email']): ?>
                                        <div style="font-size: 12px;">📧 <?php echo $func['email']; ?></div>
                                    <?php endif; ?>
                                    <?php if($func['telefone']): ?>
                                        <div style="font-size: 12px;">📞 <?php echo $func['telefone']; ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: 12px; margin-top: 5px;">
                                        📅 <?php echo date('d/m/Y', strtotime($func['data_admissao'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tab: Relatório -->
            <div id="relatorio" class="tab-content">
                <div class="card">
                    <h2>🏆 Ranking de Produção - Hoje</h2>
                    <?php if(empty($ranking)): ?>
                        <p class="text-center">Nenhuma produção hoje</p>
                    <?php else: ?>
                        <?php foreach($ranking as $index => $func): ?>
                            <div class="producao-item">
                                <div style="display: flex; justify-content: between; align-items: center;">
                                    <div style="font-size: 20px;">
                                        <?php 
                                        if ($index == 0) echo '🥇';
                                        elseif ($index == 1) echo '🥈'; 
                                        elseif ($index == 2) echo '🥉';
                                        else echo '📊';
                                        ?>
                                    </div>
                                    <div style="flex: 1; margin-left: 10px;">
                                        <strong><?php echo htmlspecialchars($func['nome']); ?></strong><br>
                                        <small><?php echo $func['cargo']; ?></small>
                                    </div>
                                    <div style="text-align: right;">
                                        <strong><?php echo $func['total_bolos']; ?> bolos</strong><br>
                                        <small><?php echo $func['total_producoes']; ?> produções</small>
                                    </div>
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
        <a href="vendas.php" class="nav-item">
            <span class="nav-icon">💰</span>
            <span>Vendas</span>
        </a>
        <a href="fabricacao.php" class="nav-item active">
            <span class="nav-icon">👩‍🍳</span>
            <span>Fabricação</span>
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

        function abrirTab(tabName) {
            // Esconder todas as tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Mostrar tab selecionada
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }
    </script>
</body>
</html>