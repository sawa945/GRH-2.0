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

// Processar formulário de adição
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['acao']) && $_POST['acao'] == 'adicionar') {
        $data_inicio = $_POST['data_inicio'];
        $data_fim = $_POST['data_fim'];
        $tipo = $_POST['tipo'];
        $descricao = $_POST['descricao'];
        $funcionario_id = !empty($_POST['funcionario_id']) ? $_POST['funcionario_id'] : null;

        $sql = "INSERT INTO feriados_ausencias (data_inicio, data_fim, tipo, descricao, funcionario_id) 
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssi", $data_inicio, $data_fim, $tipo, $descricao, $funcionario_id);

        if ($stmt->execute()) {
            $mensagem = "Registro adicionado com sucesso!";
            $tipo_mensagem = "success";
        } else {
            $mensagem = "Erro ao processar o registro.";
            $tipo_mensagem = "danger";
        }
    } elseif (isset($_POST['excluir'])) {
        $id = $_POST['id'];
        $sql = "DELETE FROM feriados_ausencias WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $mensagem = "Registro excluído com sucesso!";
            $tipo_mensagem = "success";
        }
    }
}

// Buscar todos os funcionários para o select
$sql_funcionarios = "SELECT id, nome FROM funcionarios ORDER BY nome";
$result_funcionarios = $conn->query($sql_funcionarios);

// Buscar ausências
$sql_ausencias = "SELECT fa.*, f.nome as nome_funcionario 
                 FROM feriados_ausencias fa 
                 LEFT JOIN funcionarios f ON fa.funcionario_id = f.id 
                 ORDER BY fa.data_inicio DESC LIMIT 50";
$result_ausencias = $conn->query($sql_ausencias);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Ausências | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
</head>
<body>
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <div class="container">
        <h2 class="page-title">Gerir Ausências e Feriados</h2>

        <?php if (isset($mensagem)): ?>
            <div class="alert alert-<?php echo $tipo_mensagem; ?>">
                <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <div class="grid" style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px;">
            <div class="card">
                <h3 class="section-title">Novo Registro</h3>
                <form method="POST">
                    <input type="hidden" name="acao" value="adicionar">
                    <div class="form-group">
                        <label>Tipo</label>
                        <select name="tipo" required>
                            <option value="feriado">Feriado</option>
                            <option value="ferias">Férias</option>
                            <option value="licenca">Licença</option>
                            <option value="ausencia_justificada">Ausência Justificada</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Funcionário (Opcional)</label>
                        <select name="funcionario_id">
                            <option value="">Geral (Feriado)</option>
                            <?php 
                            $result_funcionarios->data_seek(0);
                            while($func = $result_funcionarios->fetch_assoc()): ?>
                                <option value="<?php echo $func['id']; ?>"><?php echo htmlspecialchars($func['nome']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Data Início</label>
                        <input type="date" name="data_inicio" required>
                    </div>
                    <div class="form-group">
                        <label>Data Fim</label>
                        <input type="date" name="data_fim" required>
                    </div>
                    <div class="form-group">
                        <label>Descrição</label>
                        <textarea name="descricao" rows="2" style="width:100%; border:2px solid var(--border-color); border-radius:8px; padding:10px;"></textarea>
                    </div>
                    <button type="submit" class="btn">Adicionar</button>
                </form>
            </div>

            <div class="card">
                <h3 class="section-title">Registros Recentes</h3>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Quem</th>
                                <th>Período</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result_ausencias && $result_ausencias->num_rows > 0): ?>
                                <?php while($row = $result_ausencias->fetch_assoc()): ?>
                                    <tr>
                                        <td><span style="font-size: 11px; text-transform: uppercase; background: #eee; padding: 2px 6px; border-radius: 4px;"><?php echo $row['tipo']; ?></span></td>
                                        <td><?php echo $row['nome_funcionario'] ? htmlspecialchars($row['nome_funcionario']) : '<em>Geral</em>'; ?></td>
                                        <td style="font-size: 12px;">
                                            <?php echo date('d/m/y', strtotime($row['data_inicio'])); ?> - 
                                            <?php echo date('d/m/y', strtotime($row['data_fim'])); ?>
                                        </td>
                                        <td>
                                            <form method="POST" onsubmit="return confirm('Excluir este registro?');">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" name="excluir" style="color: var(--danger); background: none; border: none; cursor: pointer; font-size: 12px;">Excluir</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="4" class="text-center">Nenhum registro encontrado.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <footer style="text-align: center; padding: 40px; color: var(--text-muted); font-size: 14px;">
        <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
<?php $conn->close(); ?>
