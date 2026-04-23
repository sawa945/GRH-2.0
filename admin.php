<?php
session_start();

// Verifica se o utilizador está logado como admin
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

// Configurações da base de dados
require_once 'conexao.php';
$conn = getConnection();

// Processa a remoção de funcionário
if (isset($_POST['remover_funcionario'])) {
    $funcionario_id = $_POST['funcionario_id'];
    
    // Primeiro, remove os registros relacionados
    $sql_delete_registros = "DELETE FROM registros_ponto WHERE funcionario_id = ?";
    $stmt = $conn->prepare($sql_delete_registros);
    $stmt->bind_param("i", $funcionario_id);
    $stmt->execute();
    
    // Depois, remove o funcionário
    $sql_delete = "DELETE FROM funcionarios WHERE id = ?";
    $stmt = $conn->prepare($sql_delete);
    $stmt->bind_param("i", $funcionario_id);
    
    if ($stmt->execute()) {
        $mensagem = "Funcionário removido com sucesso!";
        $tipo_mensagem = "success";
    } else {
        $mensagem = "Erro ao remover funcionário: " . $stmt->error;
        $tipo_mensagem = "danger";
    }
}

// Buscar todos os funcionários
$sql_funcionarios = "SELECT id, nome, email, funcao FROM funcionarios ORDER BY nome";
$result_funcionarios = $conn->query($sql_funcionarios);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <style>
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .action-card {
            background: var(--white);
            padding: 20px;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow);
            transition: transform 0.3s;
            border-bottom: 4px solid var(--primary-color);
            text-decoration: none;
            color: var(--secondary-color);
        }
        .action-card:hover {
            transform: translateY(-5px);
            background: #fff9f5;
        }
        .action-card i {
            font-size: 24px;
            display: block;
            margin-bottom: 10px;
            color: var(--primary-color);
        }
        .delete-btn {
            background: var(--danger);
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }
        .delete-btn:hover {
            background: #b71c1c;
        }
    </style>
</head>
<body>
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <div class="container">
        <h2 class="page-title">Painel de Controle</h2>

        <?php if (isset($mensagem)): ?>
            <div class="alert alert-<?php echo $tipo_mensagem; ?>">
                <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <div class="action-grid">
            <a href="cadastrar_funcionario.php" class="action-card">
                <strong>Novo Funcionário</strong>
                <p style="font-size: 12px; color: var(--text-muted);">Cadastrar novo membro</p>
            </a>
            <a href="aniversarios.php" class="action-card">
                <strong>Aniversariantes</strong>
                <p style="font-size: 12px; color: var(--text-muted);">Ver quem faz anos</p>
            </a>
            <a href="gerir_ausencias.php" class="action-card">
                <strong>Ausências</strong>
                <p style="font-size: 12px; color: var(--text-muted);">Gerir faltas e licenças</p>
            </a>
            <a href="imprimir_lista_de_funcionarios.php" class="action-card">
                <strong>Relatórios</strong>
                <p style="font-size: 12px; color: var(--text-muted);">Imprimir listas</p>
            </a>
        </div>

        <div class="card" style="margin-top: 40px;">
            <h3 class="section-title">Funcionários Cadastrados</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Função</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result_funcionarios && $result_funcionarios->num_rows > 0): ?>
                            <?php while($funcionario = $result_funcionarios->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($funcionario['nome']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($funcionario['email']); ?></td>
                                    <td><?php echo htmlspecialchars($funcionario['funcao']); ?></td>
                                    <td>
                                        <form method="POST" onsubmit="return confirm('Tem certeza que deseja remover este funcionário?');">
                                            <input type="hidden" name="funcionario_id" value="<?php echo $funcionario['id']; ?>">
                                            <button type="submit" name="remover_funcionario" class="delete-btn">Remover</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">Nenhum funcionário encontrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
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
