<?php include 'config.php'; ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bolos Deliciosos</title>
    <?php echo getMobileCSS(); ?>
</head>
<body>
    <!-- Header Mobile -->
    <div class="mobile-header">
        <div class="logo">🍰 Bolos Deliciosos</div>
        <button class="mobile-menu-btn" onclick="toggleMenu()">☰</button>
    </div>

    <!-- Menu Mobile -->
    <div class="mobile-menu" id="mobileMenu">
        <?php if(isset($_SESSION['usuario_id'])): ?>
            <a href="dashboard.php"><span>📊</span> Dashboard</a>
            <?php if(isVendedor()): ?>
                <a href="vendas.php"><span>💰</span> Vendas</a>
                <a href="estoque.php"><span>📦</span> Estoque</a>
                <a href="fabricacao.php"><span>👩‍🍳</span> Fabricação</a>
                <a href="despesas.php"><span>💸</span> Despesas</a>
            <?php endif; ?>
            <?php if(isAdm()): ?>
                <a href="relatorios.php"><span>📈</span> Relatórios</a>
                <a href="gerenciar_usuarios.php"><span>👥</span> Usuários</a>
            <?php endif; ?>
            <a href="produtos.php"><span>🎂</span> Produtos</a>
            <a href="logout.php"><span>🚪</span> Sair</a>
        <?php else: ?>
            <a href="index.php"><span>🏠</span> Início</a>
            <a href="login.php"><span>🔐</span> Login</a>
            <a href="cadastro.php"><span>📝</span> Cadastrar</a>
        <?php endif; ?>
    </div>

    <div class="main-content">
        <div class="container">
            <!-- Hero Section -->
            <div class="card text-center">
                <h1>Os Melhores Bolos da Cidade</h1>
                <p class="mb-2">Descubra nossa variedade de bolos artesanais feitos com amor</p>
                
                <?php if(!isset($_SESSION['usuario_id'])): ?>
                    <a href="cadastro.php" class="btn btn-success">Comece a Comprar</a>
                <?php else: ?>
                    <a href="produtos.php" class="btn btn-success">Ver Produtos</a>
                <?php endif; ?>
            </div>

            <!-- Features -->
            <div class="grid-3">
                <div class="card text-center">
                    <h3>🎂 Variedade</h3>
                    <p>Mais de 20 tipos de bolos diferentes</p>
                </div>
                <div class="card text-center">
                    <h3>🚚 Entrega</h3>
                    <p>Entregamos em até 2 horas</p>
                </div>
                <div class="card text-center">
                    <h3>⭐ Qualidade</h3>
                    <p>Ingredientes frescos selecionados</p>
                </div>
            </div>

            <!-- User Info -->
            <?php if(isset($_SESSION['usuario_id'])): ?>
                <div class="card">
                    <h3>👋 Olá, <?php echo $_SESSION['nome_usuario']; ?></h3>
                    <p>Você está logado como <strong><?php echo $_SESSION['tipo_usuario']; ?></strong></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <?php if(isset($_SESSION['usuario_id'])): ?>
    <div class="bottom-nav">
        <a href="dashboard.php" class="nav-item">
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
    <?php endif; ?>

    <script>
        function toggleMenu() {
            document.getElementById('mobileMenu').classList.toggle('active');
        }

        // Fechar menu ao clicar fora
        document.addEventListener('click', function(event) {
            const menu = document.getElementById('mobileMenu');
            const btn = document.querySelector('.mobile-menu-btn');
            if (!menu.contains(event.target) && !btn.contains(event.target)) {
                menu.classList.remove('active');
            }
        });

        // Prevenir zoom em inputs no iOS
        document.addEventListener('touchstart', function() {}, {passive: true});
    </script>
</body>
</html>