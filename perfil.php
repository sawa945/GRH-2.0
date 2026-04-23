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
$sql_funcionario = "SELECT * FROM funcionarios WHERE id = ?";
$stmt = $conn->prepare($sql_funcionario);
$stmt->bind_param("i", $funcionario_id);
$stmt->execute();
$result_funcionario = $stmt->get_result();
$funcionario = $result_funcionario->fetch_assoc();

// Processar atualização de informações
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["atualizar_perfil"])) {
    $nome = $_POST["nome"];
    $email = $_POST["email"];
    $funcao = $_POST["funcao"];
    
    $sql = "UPDATE funcionarios SET nome = ?, email = ?, funcao = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssi", $nome, $email, $funcao, $funcionario_id);
    
    if ($stmt->execute()) {
        $mensagem = "Perfil atualizado com sucesso!";
        $tipo_mensagem = "success";
        // Atualizar dados locais
        $funcionario['nome'] = $nome;
        $funcionario['email'] = $email;
        $funcionario['funcao'] = $funcao;
        $_SESSION["funcionario_nome"] = $nome;
    } else {
        $mensagem = "Erro ao atualizar perfil.";
        $tipo_mensagem = "danger";
    }
}

// Processar alteração de senha
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["alterar_senha"])) {
    $nova_senha = $_POST["nova_senha"];
    $confirmar = $_POST["confirmar_senha"];
    
    if ($nova_senha === $confirmar) {
        $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $sql = "UPDATE funcionarios SET senha = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $hash, $funcionario_id);
        if ($stmt->execute()) {
            $mensagem = "Senha alterada com sucesso!";
            $tipo_mensagem = "success";
        } else {
            $mensagem = "Erro ao alterar senha.";
            $tipo_mensagem = "danger";
        }
    } else {
        $mensagem = "As senhas não coincidem.";
        $tipo_mensagem = "danger";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <style>
        .profile-header {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 40px;
            background: white;
            padding: 30px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            border: 4px solid var(--primary-color);
            overflow: hidden;
        }
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <?php require_once 'header.php'; mostrarHeader('funcionario'); ?>

    <div class="container">
        <h2 class="page-title">Meu Perfil</h2>

        <?php if (isset($mensagem)): ?>
            <div class="alert alert-<?php echo $tipo_mensagem; ?>">
                <?php echo $mensagem; ?>
            </div>
        <?php endif; ?>

        <div class="profile-header">
            <div class="profile-avatar">
                <?php if ($funcionario['foto']): ?>
                    <img src="<?php echo htmlspecialchars($funcionario['foto']); ?>" alt="Foto">
                <?php else: ?>
                    👤
                <?php endif; ?>
            </div>
            <div>
                <h2 style="margin: 0; color: var(--secondary-color);"><?php echo htmlspecialchars($funcionario['nome']); ?></h2>
                <p style="margin: 5px 0; color: var(--primary-color); font-weight: 600;"><?php echo htmlspecialchars($funcionario['funcao']); ?></p>
                <p style="margin: 0; font-size: 14px; color: var(--text-muted);"><?php echo htmlspecialchars($funcionario['email']); ?></p>
            </div>
        </div>

        <div class="grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px;">
            <div class="card">
                <h3 class="section-title">Informações Pessoais</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Nome Completo</label>
                        <input type="text" name="nome" value="<?php echo htmlspecialchars($funcionario['nome']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Institucional</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($funcionario['email']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Função / Cargo</label>
                        <input type="text" name="funcao" value="<?php echo htmlspecialchars($funcionario['funcao']); ?>" required>
                    </div>
                    <button type="submit" name="atualizar_perfil" class="btn">Salvar Alterações</button>
                </form>
            </div>

            <div class="card">
                <h3 class="section-title">Segurança</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Nova Senha</label>
                        <input type="password" name="nova_senha" placeholder="Digite a nova senha" required>
                    </div>
                    <div class="form-group">
                        <label>Confirmar Nova Senha</label>
                        <input type="password" name="confirmar_senha" placeholder="Repita a nova senha" required>
                    </div>
                    <button type="submit" name="alterar_senha" class="btn btn-secondary">Alterar Senha</button>
                </form>
            </div>
        </div>
    </div>

    <footer style="text-align: center; padding: 40px; color: var(--text-muted); font-size: 14px;">
        <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
<?php $conn->close(); ?>
