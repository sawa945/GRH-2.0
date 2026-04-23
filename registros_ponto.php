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

// Buscar todos os funcionários para o filtro
$sql_funcionarios = "SELECT id, nome FROM funcionarios ORDER BY nome";
$result_funcionarios = $conn->query($sql_funcionarios);

// Filtros
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-d');
$funcionario_id = isset($_GET['funcionario_id']) ? $_GET['funcionario_id'] : null;

// Query de registros
$sql = "SELECT r.*, f.nome as nome_funcionario, f.funcao 
        FROM registros_ponto r 
        JOIN funcionarios f ON r.funcionario_id = f.id 
        WHERE DATE(r.datahora) BETWEEN ? AND ?";
$params = [$data_inicio, $data_fim];
$types = "ss";

if ($funcionario_id) {
    $sql .= " AND r.funcionario_id = ?";
    $params[] = $funcionario_id;
    $types .= "i";
}

$sql .= " ORDER BY r.datahora DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registros de Ponto | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
</head>
<body>
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <div class="container">
        <h2 class="page-title">Registros de Efectividade</h2>

        <div class="card">
            <h3 class="section-title">Filtros de Pesquisa</h3>
            <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Data Início</label>
                    <input type="date" name="data_inicio" value="<?php echo $data_inicio; ?>">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Data Fim</label>
                    <input type="date" name="data_fim" value="<?php echo $data_fim; ?>">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label>Funcionário</label>
                    <select name="funcionario_id">
                        <option value="">Todos os funcionários</option>
                        <?php 
                        $result_funcionarios->data_seek(0);
                        while($f = $result_funcionarios->fetch_assoc()): ?>
                            <option value="<?php echo $f['id']; ?>" <?php echo $funcionario_id == $f['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($f['nome']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="btn">Filtrar</button>
            </form>
        </div>

        <div class="card">
            <h3 class="section-title">Histórico de Pontos</h3>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Funcionário</th>
                            <th>Data</th>
                            <th>Hora</th>
                            <th>Situação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row['nome_funcionario']); ?></strong></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['datahora'])); ?></td>
                                    <td><?php echo date('H:i:s', strtotime($row['datahora'])); ?></td>
                                    <td>
                                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; 
                                            background: <?php echo $row['situacao'] == 'Entrada' ? '#e8f5e9' : '#ffebee'; ?>; 
                                            color: <?php echo $row['situacao'] == 'Entrada' ? '#2e7d32' : '#c62828'; ?>;">
                                            <?php echo htmlspecialchars($row['situacao']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center">Nenhum registro encontrado para este período.</td>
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
<?php $conn->close(); ?>
