<?php include 'config.php'; verificarLogin(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Despesas - Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
    <style>
        .despesa-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 15px;
            margin-bottom: 10px;
            border-left: 4px solid var(--danger-color);
        }
        
        .despesa-paga {
            border-left-color: var(--success-color);
            opacity: 0.7;
        }
        
        .filtro-mes {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 10px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="mobile-header">
        <div class="logo">💸 Despesas</div>
        <button class="mobile-menu-btn" onclick="toggleMenu()">☰</button>
    </div>

    <div class="mobile-menu" id="mobileMenu">
        <a href="dashboard.php"><span>📊</span> Dashboard</a>
        <a href="vendas.php"><span>💰</span> Vendas</a>
        <a href="estoque.php"><span>📦</span> Estoque</a>
        <a href="fabricacao.php"><span>👩‍🍳</span> Fabricação</a>
        <a href="despesas.php" class="active"><span>💸</span> Despesas</a>
        <a href="produtos.php"><span>🎂</span> Produtos</a>
        <a href="logout.php"><span>🚪</span> Sair</a>
    </div>

    <div class="main-content">
        <div class="container">
            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number" id="totalDespesas">-</div>
                    <div class="stat-label">Total Despesas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="despesasPagas">-</div>
                    <div class="stat-label">Pagas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="despesasPendentes">-</div>
                    <div class="stat-label">Pendentes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" id="mediaMensal">-</div>
                    <div class="stat-label">Média Mensal</div>
                </div>
            </div>

            <!-- Filtro do Mês -->
            <div class="filtro-mes">
                <div class="form-group">
                    <select id="filtroMes" onchange="filtrarDespesas()">
                        <option value="2024-01">Janeiro 2024</option>
                        <option value="2024-02">Fevereiro 2024</option>
                        <option value="2024-03" selected>Março 2024</option>
                    </select>
                </div>
                <button class="btn btn-success" onclick="novaDespesa()">➕ Nova</button>
            </div>

            <!-- Lista de Despesas -->
            <div class="card">
                <h2>📋 Despesas do Mês</h2>
                <div id="listaDespesas">
                    <!-- JavaScript vai carregar -->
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
        <a href="despesas.php" class="nav-item active">
            <span class="nav-icon">💸</span>
            <span>Despesas</span>
        </a>
        <a href="logout.php" class="nav-item">
            <span class="nav-icon">🚪</span>
            <span>Sair</span>
        </a>
    </div>

    <!-- Modal Nova Despesa -->
    <div id="modalDespesa" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center; padding: 20px;">
        <div style="background: white; border-radius: var(--border-radius); padding: 20px; width: 100%; max-width: 500px;">
            <h3>➕ Nova Despesa</h3>
            <form id="formDespesa">
                <div class="form-group">
                    <input type="text" id="descricaoDespesa" placeholder="Descrição da despesa" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <select id="categoriaDespesa" required>
                            <option value="">Categoria</option>
                            <option value="Insumos">Insumos</option>
                            <option value="Pessoal">Pessoal</option>
                            <option value="Aluguel">Aluguel</option>
                            <option value="Utilidades">Utilidades</option>
                            <option value="Marketing">Marketing</option>
                            <option value="Outros">Outros</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <input type="number" id="valorDespesa" placeholder="Valor" step="0.01" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <input type="date" id="dataDespesa" required>
                    </div>
                    <div class="form-group">
                        <select id="statusDespesa">
                            <option value="paga">Paga</option>
                            <option value="pendente">Pendente</option>
                        </select>
                    </div>
                </div>
                <div class="form-buttons">
                    <button type="submit" class="btn btn-success">Salvar</button>
                    <button type="button" class="btn btn-secondary" onclick="fecharModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleMenu() {
            document.getElementById('mobileMenu').classList.toggle('active');
        }

        // Dados de exemplo
        let despesas = [
            {
                id: 1,
                descricao: "Compra de farinha",
                categoria: "Insumos",
                valor: 225.00,
                data: "2024-03-15",
                paga: true
            },
            {
                id: 2,
                descricao: "Conta de luz",
                categoria: "Utilidades", 
                valor: 350.80,
                data: "2024-03-10",
                paga: true
            },
            {
                id: 3,
                descricao: "Salários",
                categoria: "Pessoal",
                valor: 2800.00,
                data: "2024-03-05",
                paga: true
            },
            {
                id: 4,
                descricao: "Aluguel",
                categoria: "Aluguel",
                valor: 1200.00,
                data: "2024-03-01",
                paga: true
            },
            {
                id: 5,
                descricao: "Material de limpeza",
                categoria: "Outros",
                valor: 85.50,
                data: "2024-03-18",
                paga: false
            }
        ];

        // Carregar despesas
        function carregarDespesas() {
            const lista = document.getElementById('listaDespesas');
            const mesSelecionado = document.getElementById('filtroMes').value;
            
            const despesasFiltradas = despesas.filter(despesa => 
                despesa.data.startsWith(mesSelecionado)
            );
            
            if (despesasFiltradas.length === 0) {
                lista.innerHTML = '<p class="text-center">Nenhuma despesa este mês</p>';
                return;
            }
            
            lista.innerHTML = '';
            despesasFiltradas.forEach(despesa => {
                const card = document.createElement('div');
                card.className = `despesa-card ${despesa.paga ? 'despesa-paga' : ''}`;
                card.innerHTML = `
                    <div style="display: flex; justify-content: between; align-items: start; margin-bottom: 10px;">
                        <div style="flex: 1;">
                            <div style="font-weight: bold; font-size: 16px;">${despesa.descricao}</div>
                            <div style="font-size: 12px; color: #666;">
                                ${despesa.categoria} • ${new Date(despesa.data).toLocaleDateString('pt-BR')}
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-weight: bold; color: var(--danger-color);">
                                R$ ${despesa.valor.toFixed(2)}
                            </div>
                            <span class="badge ${despesa.paga ? 'badge-success' : 'badge-warning'}">
                                ${despesa.paga ? 'Paga' : 'Pendente'}
                            </span>
                        </div>
                    </div>
                    <div style="display: flex; gap: 5px;">
                        <button onclick="toggleStatus(${despesa.id})" class="btn btn-secondary btn-small">
                            ${despesa.paga ? 'Marcar Pendente' : 'Marcar Paga'}
                        </button>
                        <button onclick="editarDespesa(${despesa.id})" class="btn btn-warning btn-small">
                            ✏️
                        </button>
                        <button onclick="excluirDespesa(${despesa.id})" class="btn btn-danger btn-small">
                            🗑️
                        </button>
                    </div>
                `;
                lista.appendChild(card);
            });
            
            atualizarStats();
        }

        // Filtrar despesas
        function filtrarDespesas() {
            carregarDespesas();
        }

        // Nova despesa
        function novaDespesa() {
            document.getElementById('formDespesa').reset();
            document.getElementById('dataDespesa').value = new Date().toISOString().split('T')[0];
            document.getElementById('modalDespesa').style.display = 'flex';
        }

        // Fechar modal
        function fecharModal() {
            document.getElementById('modalDespesa').style.display = 'none';
        }

        // Salvar despesa
        document.getElementById('formDespesa').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const novaDespesa = {
                id: Date.now(),
                descricao: document.getElementById('descricaoDespesa').value,
                categoria: document.getElementById('categoriaDespesa').value,
                valor: parseFloat(document.getElementById('valorDespesa').value),
                data: document.getElementById('dataDespesa').value,
                paga: document.getElementById('statusDespesa').value === 'paga'
            };
            
            despesas.push(novaDespesa);
            carregarDespesas();
            fecharModal();
        });

        // Toggle status
        function toggleStatus(id) {
            const despesa = despesas.find(d => d.id === id);
            despesa.paga = !despesa.paga;
            carregarDespesas();
        }

        // Editar despesa
        function editarDespesa(id) {
            const despesa = despesas.find(d => d.id === id);
            // Implementação simplificada
            const novoValor = prompt('Novo valor:', despesa.valor);
            if (novoValor && !isNaN(novoValor)) {
                despesa.valor = parseFloat(novoValor);
                carregarDespesas();
            }
        }

        // Excluir despesa
        function excluirDespesa(id) {
            if (confirm('Excluir esta despesa?')) {
                despesas = despesas.filter(d => d.id !== id);
                carregarDespesas();
            }
        }

        // Atualizar estatísticas
        function atualizarStats() {
            const mesSelecionado = document.getElementById('filtroMes').value;
            const despesasMes = despesas.filter(d => d.data.startsWith(mesSelecionado));
            
            const total = despesasMes.reduce((sum, d) => sum + d.valor, 0);
            const pagas = despesasMes.filter(d => d.paga).reduce((sum, d) => sum + d.valor, 0);
            const pendentes = despesasMes.filter(d => !d.paga).reduce((sum, d) => sum + d.valor, 0);
            
            document.getElementById('totalDespesas').textContent = total.toFixed(2);
            document.getElementById('despesasPagas').textContent = pagas.toFixed(2);
            document.getElementById('despesasPendentes').textContent = pendentes.toFixed(2);
            document.getElementById('mediaMensal').textContent = (total / 3).toFixed(2); // Média dos últimos 3 meses
        }

        // Fechar modal ao clicar fora
        document.getElementById('modalDespesa').addEventListener('click', function(e) {
            if (e.target === this) {
                fecharModal();
            }
        });

        // Inicializar
        document.addEventListener('DOMContentLoaded', function() {
            carregarDespesas();
            document.getElementById('dataDespesa').value = new Date().toISOString().split('T')[0];
        });
    </script>
</body>
</html>