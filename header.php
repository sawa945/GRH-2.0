<?php
function mostrarHeader($tipo_usuario = 'funcionario') {
    // Buscar informações do usuário logado
    if ($tipo_usuario === 'funcionario' && isset($_SESSION["funcionario_id"])) {
        $nome = $_SESSION["funcionario_nome"];
        $funcao = $_SESSION["funcionario_funcao"];
        
        // Extrair primeiro e último nome
        $nomes = explode(' ', $nome);
        if (count($nomes) > 1) {
            $nome = $nomes[0] . ' ' . end($nomes);
        }
    } elseif ($tipo_usuario === 'admin' && isset($_SESSION["admin_id"])) {
        $nome = $_SESSION["admin_nome"];
        
        // Extrair primeiro e último nome
        $nomes = explode(' ', $nome);
        if (count($nomes) > 1) {
            $nome = $nomes[0] . ' ' . end($nomes);
        }
    } else {
        header("Location: login.php");
        exit();
    }
?>
    <header class="header">
        <div class="header-content">
            <div class="flex align-center">
                <a href="<?php echo $tipo_usuario === 'funcionario' ? 'dashboard_funcionario.php' : 'admin.php'; ?>" class="logo">
                    GEREFASN <span style="color: var(--white);">1.0</span>
                </a>
            </div>
            <nav>
                <ul style="display: flex; list-style: none; gap: 15px; align-items: center;">
                    <li style="color: var(--primary-color); font-weight: 600; font-size: 14px; margin-right: 10px;">
                        Olá, <?php echo htmlspecialchars($nome); ?>
                    </li>
                    <?php if ($tipo_usuario === 'funcionario'): ?>
                        <li><a href="dashboard_funcionario.php" class="btn btn-secondary" style="padding: 8px 15px; font-size: 12px;">Início</a></li>
                        <li><a href="livro_ponto.php" class="btn btn-secondary" style="padding: 8px 15px; font-size: 12px;">Ponto</a></li>
                        <li><a href="perfil.php" class="btn btn-secondary" style="padding: 8px 15px; font-size: 12px;">Perfil</a></li>
                    <?php else: ?>
                        <li><a href="admin.php" class="btn btn-secondary" style="padding: 8px 15px; font-size: 12px;">Painel</a></li>
                        <li><a href="cadastrar_funcionario.php" class="btn btn-secondary" style="padding: 8px 15px; font-size: 12px;">Novo Funcionário</a></li>
                        <li><a href="aniversarios.php" class="btn btn-secondary" style="padding: 8px 15px; font-size: 12px;">Aniversários</a></li>
                    <?php endif; ?>
                    <li><a href="logout.php" class="btn" style="padding: 8px 15px; font-size: 12px;">Sair</a></li>
                </ul>
            </nav>
        </div>
    </header>
<?php
}
?>
