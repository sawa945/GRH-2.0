<?php
session_start();

// Verifica se o usuário está logado como admin
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

// Configurações da base de dados
require_once 'conexao.php';
$conn = getConnection();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = $_POST["nome"];
    $email = $_POST["email"];
    $funcao = $_POST["funcao"];
    
    // Define a senha padrão como "123456" e faz o hash
    $senha_padrao = "123456";
    $senha_hash = password_hash($senha_padrao, PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO funcionarios (nome, email, funcao, senha) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $nome, $email, $funcao, $senha_hash);
    
    if ($stmt->execute()) {
        $mensagem = "Funcionário cadastrado com sucesso! Senha padrão: 123456";
        $tipo_mensagem = "success";
    } else {
        $mensagem = "Erro ao cadastrar funcionário: " . $stmt->error;
        $tipo_mensagem = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Funcionário | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
</head>
<body>
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <div class="container">
        <h2 class="page-title">Cadastrar Novo Funcionário</h2>

        <?php if (isset($mensagem)): ?>
            <div class="alert alert-<?php echo $tipo_mensagem; ?>">
                <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <div class="form-group">
                    <label for="nome">Nome Completo</label>
                    <input type="text" id="nome" name="nome" placeholder="Digite o nome completo" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Institucional</label>
                    <input type="email" id="email" name="email" placeholder="exemplo@fas.gov.ao" required>
                </div>

                <div class="form-group">
                    <label for="funcao">Função / Cargo</label>
                    <select id="funcao" name="funcao" required>
                        <option value="">Selecione a função...</option>
                        <option value="Directora Provincial">Directora Provincial</option>
                        <option value="Assistente de Desenvolvimento Local">Assistente de Desenvolvimento Local</option>
                        <option value="Assistente de Dados">Assistente de Dados</option>
                        <option value="Motorista">Motorista</option>
                        <option value="Assistente de Finanças">Assistente de Finanças</option>
                        <option value="Recepcionista">Recepcionista</option>
                        <option value="Estagiário(a)">Estagiário(a)</option>
                    </select>
                </div>

                <button type="submit" class="btn">Cadastrar Funcionário</button>
                <a href="admin.php" class="btn btn-secondary" style="margin-left: 10px;">Voltar ao Painel</a>
            </form>
        </div>
    </div>

    <footer style="text-align: center; padding: 20px; color: var(--text-muted); font-size: 14px;">
        <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
<?php
$conn->close();
?>
