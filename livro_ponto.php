<?php
session_start();

// Verifica se o utilizador está logado
if (!isset($_SESSION["funcionario_id"])) {
    header("Location: login.php");
    exit();
}

// Configurações da base de dados
require_once 'conexao.php';
$conn = getConnection();

// Buscar informações do funcionário
$funcionario_id = $_SESSION["funcionario_id"];
$sql_funcionario = "SELECT nome, funcao FROM funcionarios WHERE id = ?";
$stmt = $conn->prepare($sql_funcionario);
$stmt->bind_param("i", $funcionario_id);
$stmt->execute();
$result_funcionario = $stmt->get_result();
$funcionario = $result_funcionario->fetch_assoc();

// Processar registro de ponto
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $situacao = $_POST["situacao"]; // entrada ou saída
    $data_hora = date('Y-m-d H:i:s');
    $hoje = date('Y-m-d');
    
    // Registrar ponto
    $sql = "INSERT INTO registros_ponto (funcionario_id, situacao, datahora) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iss", $funcionario_id, $situacao, $data_hora);
    
    if ($stmt->execute()) {
        $mensagem = "Registro de " . $situacao . " realizado com sucesso!";
        $tipo_mensagem = "success";
    } else {
        $mensagem = "Erro ao registrar ponto: " . $stmt->error;
        $tipo_mensagem = "danger";
    }
}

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
    <title>Livro de Ponto | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <style>
        .ponto-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }
        .btn-ponto {
            padding: 20px;
            font-size: 18px;
            font-weight: 700;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            border: none;
            color: white;
        }
        .btn-entrada {
            background-color: var(--success);
        }
        .btn-entrada:hover {
            background-color: #1b5e20;
            transform: scale(1.02);
        }
        .btn-saida {
            background-color: var(--danger);
        }
        .btn-saida:hover {
            background-color: #b71c1c;
            transform: scale(1.02);
        }
        .clock {
            font-size: 48px;
            font-weight: 700;
            text-align: center;
            margin: 20px 0;
            color: var(--secondary-color);
        }
    </style>
</head>
<body>
    <?php require_once 'header.php'; mostrarHeader('funcionario'); ?>

    <div class="container">
        <h2 class="page-title">Registrar Ponto</h2>

        <?php if (isset($mensagem)): ?>
            <div class="alert alert-<?php echo $tipo_mensagem; ?>">
                <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
            <div class="card">
                <h3 class="section-title">Relógio em Tempo Real</h3>
                <div id="clock" class="clock">00:00:00</div>
                <p class="text-center" style="color: var(--text-muted);"><?php echo date('d/m/Y'); ?></p>
                
                <form method="POST" class="ponto-buttons">
                    <button type="submit" name="situacao" value="Entrada" class="btn-ponto btn-entrada">Entrada</button>
                    <button type="submit" name="situacao" value="Saída" class="btn-ponto btn-saida">Saída</button>
                </form>
            </div>

            <div class="card">
                <h3 class="section-title">Registros de Hoje</h3>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Tipo</th>
                                <th>Horário</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($registros->num_rows > 0): ?>
                                <?php while($reg = $registros->fetch_assoc()): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($reg['situacao']); ?></strong></td>
                                        <td><?php echo date('H:i:s', strtotime($reg['datahora'])); ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2" class="text-center">Nenhum registro hoje.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            document.getElementById('clock').textContent = `${hours}:${minutes}:${seconds}`;
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>

    <footer style="text-align: center; padding: 40px; color: var(--text-muted); font-size: 14px;">
        <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
<?php
$conn->close();
?>
