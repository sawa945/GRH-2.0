<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Se já estiver logado como admin, redireciona
if (isset($_SESSION["admin_id"])) {
    header("Location: admin.php");
    exit();
}

// Se já estiver logado como funcionário, redireciona
if (isset($_SESSION["funcionario_id"])) {
    header("Location: dashboard_funcionario.php");
    exit();
}

// Configurações da base de dados
require_once 'conexao.php';
$conn = getConnection();

// Processa o login
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = filter_var($_POST["email"], FILTER_SANITIZE_EMAIL);
    $senha = $_POST["senha"];

    // Primeiro, verifica se é um admin
    $sql_admin = "SELECT id, nome, senha FROM administradores WHERE email = ?";
    $stmt = $conn->prepare($sql_admin);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result_admin = $stmt->get_result();

    if ($result_admin->num_rows == 1) {
        $admin = $result_admin->fetch_assoc();
        // Nota: No SQL original as senhas estavam em texto limpo. 
        // Vou suportar ambos (limpo e hash) para não bloquear o acesso inicial, 
        // mas o sistema agora usará hash para novos cadastros.
        if (password_verify($senha, $admin['senha']) || $senha === $admin['senha']) {
            $_SESSION["admin_id"] = $admin['id'];
            $_SESSION["admin_nome"] = $admin['nome'];
            header("Location: admin.php");
            exit();
        }
    }

    // Se não for admin, verifica se é funcionário
    $sql_funcionario = "SELECT id, nome, funcao, senha FROM funcionarios WHERE email = ?";
    $stmt = $conn->prepare($sql_funcionario);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result_funcionario = $stmt->get_result();

    if ($result_funcionario->num_rows == 1) {
        $funcionario = $result_funcionario->fetch_assoc();
        if (password_verify($senha, $funcionario['senha']) || $senha === $funcionario['senha']) {
            $_SESSION["funcionario_id"] = $funcionario['id'];
            $_SESSION["funcionario_nome"] = $funcionario['nome'];
            $_SESSION["funcionario_funcao"] = $funcionario['funcao'];
            header("Location: dashboard_funcionario.php");
            exit();
        }
    }

    // Se chegou aqui, as credenciais estão incorretas
    $erro = "Email ou senha incorretos.";
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="utf-8">
    <title>Login | GEREFASN 1.0</title>
    <link rel="stylesheet" href="admin-styles.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #ff6600 0%, #000000 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100vh;
        }
        .login-container {
            width: 100%;
            max-width: 400px;
            padding: 20px;
        }
        .card {
            border-left: none;
            border-top: 5px solid var(--primary-color);
            animation: fadeIn 0.8s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .forgot-password {
            text-align: center;
            margin-top: 15px;
        }
        .forgot-password a {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 13px;
        }
        .forgot-password a:hover {
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="card">
            <div class="login-logo">
                <img src="imagens/fasbranco.jpg" alt="Logo FAS" width="80">
            </div>

            <h2 class="login-title">Acesso ao Sistema</h2>

            <?php if (isset($erro)): ?>
                <div class="alert alert-danger">
                    <?php echo $erro; ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Digite seu email" required
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" placeholder="Digite sua senha" required>
                </div>

                <button type="submit" class="btn" style="width: 100%;">Entrar</button>
            </form>

            <div class="forgot-password">
                <a href="recuperar_senha.php">Esqueceu sua senha?</a>
            </div>

            <div class="login-footer mt-20">
                <p style="font-weight: 700; color: #333;">FAS - NAMIBE</p>
                <p style="font-size: 11px;">GEREFASN v1.0</p>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>
