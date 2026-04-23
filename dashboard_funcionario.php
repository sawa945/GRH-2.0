<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Verifica se o utilizador está logado como funcionário
if (!isset($_SESSION["funcionario_id"]) || empty($_SESSION["funcionario_id"])) {
    $_SESSION['erro'] = "Você precisa estar logado como funcionário para acessar esta página.";
    header("Location: login.php");
    exit();
}

// Configurações da base de dados
require_once 'conexao.php';
$conn = getConnection();

// Buscar informações do funcionário
$funcionario_id = $_SESSION["funcionario_id"];
$sql_funcionario = "SELECT id, nome, funcao FROM funcionarios WHERE id = ?";
$stmt = $conn->prepare($sql_funcionario);
$stmt->bind_param("i", $funcionario_id);
$stmt->execute();
$result_funcionario = $stmt->get_result();

if ($result_funcionario->num_rows === 0) {
    session_destroy();
    header("Location: login.php");
    exit();
}

$funcionario = $result_funcionario->fetch_assoc();

// Buscar registros do dia
$hoje = date('Y-m-d');
$sql_registros = "SELECT situacao, datahora FROM registros_ponto 
                 WHERE funcionario_id = ? AND DATE(datahora) = ? 
                 ORDER BY datahora ASC";
$stmt = $conn->prepare($sql_registros);
$stmt->bind_param("is", $funcionario_id, $hoje);
$stmt->execute();
$registros = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Início | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
</head>
<body>
    <?php require_once 'header.php'; mostrarHeader('funcionario'); ?>

    <div class="container">
        <h2 class="page-title">Bem-vindo, <?php echo htmlspecialchars($funcionario['nome']); ?></h2>

        <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
            <div class="card">
                <h3 class="section-title">Seus Dados</h3>
                <p><strong>Nome:</strong> <?php echo htmlspecialchars($funcionario['nome']); ?></p>
                <p><strong>Cargo:</strong> <?php echo htmlspecialchars($funcionario['funcao']); ?></p>
                <div style="margin-top: 20px;">
                    <a href="perfil.php" class="btn btn-secondary">Ver Perfil Completo</a>
                </div>
            </div>

            <div class="card">
                <h3 class="section-title">Registros de Hoje</h3>
                <?php if ($registros->num_rows > 0): ?>
                    <div class="table-container">
                        <table style="font-size: 13px;">
                            <thead>
                                <tr>
                                    <th>Tipo</th>
                                    <th>Horário</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($registro = $registros->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($registro['situacao']); ?></strong></td>
                                        <td><?php echo date('H:i:s', strtotime($registro['datahora'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="color: var(--text-muted); font-style: italic;">Nenhum registro realizado hoje.</p>
                <?php endif; ?>
                
                <div style="margin-top: 20px;">
                    <a href="livro_ponto.php" class="btn" style="width: 100%;">Registrar Novo Ponto</a>
                </div>
            </div>
        </div>
    </div>

    <footer style="text-align: center; padding: 40px; color: var(--text-muted); font-size: 14px;">
        <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
<?php
$conn->close();
?>
