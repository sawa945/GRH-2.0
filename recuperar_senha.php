<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Inclui o autoload do Composer
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Configurações da base de dados
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "efectividade";

// Cria a conexão
$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica a conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = filter_var($_POST["email"], FILTER_SANITIZE_EMAIL);
    
    // Verifica se o email existe no banco de dados
    $sql = "SELECT id, nome FROM funcionarios WHERE email = ? UNION SELECT id, nome FROM administradores WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        // Gera um token único
        $token = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Salva o token no banco de dados
        $sql_token = "INSERT INTO recuperacao_senha (email, token, expira) VALUES (?, ?, ?)";
        $stmt_token = $conn->prepare($sql_token);
        $stmt_token->bind_param("sss", $email, $token, $expira);
        
        if ($stmt_token->execute()) {
            // Configura o email usando PHPMailer
            $PHPMailer = new PHPMailer(true);
            
            try {
                // Configurações do servidor Mailtrap
                $PHPMailer->isSMTP();
                $PHPMailer->Host = 'live.smtp.mailtrap.io';
                $PHPMailer->SMTPAuth = true;
                $PHPMailer->Username = 'smtp@mailtrap.io'; // Substitua pelo seu username do Mailtrap
                $PHPMailer->Password = '8056749f99e7381e7fbbc96769b2e975'; // Substitua pela sua senha do Mailtrap
                $PHPMailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $PHPMailer->Port = 587;
                $PHPMailer->CharSet = 'UTF-8';

                // Configurações do remetente e destinatário
                $PHPMailer->setFrom('noreply@demomailtrap.co', 'Sistema de Controle de Efectividade');
                $PHPMailer->addAddress($email); // Email do usuário que solicitou a recuperação
                $PHPMailer->addBCC($email); // Usando o email do funcionário que tentou fazer login

                // Conteúdo
                $PHPMailer->isHTML(true);
                $PHPMailer->Subject = 'Recuperação de Senha - Sistema de Controle de Efectividade';
                
                $link = "http://" . $_SERVER['HTTP_HOST'] . "/forms/redefinir_senha.php?token=" . $token;
                
                $PHPMailer->Body = "
                <html>
                <head>
                    <title>Recuperação de Senha</title>
                </head>
                <body>
                    <h2>Recuperação de Senha</h2>
                    <p>Olá,</p>
                    <p>Recebemos uma solicitação para redefinir sua senha.</p>
                    <p>Clique no link abaixo para criar uma nova senha:</p>
                    <p><a href='$link'>Redefinir Senha</a></p>
                    <p>Este link expirará em 1 hora.</p>
                    <p>Se você não solicitou esta recuperação de senha, por favor ignore este email.</p>
                    <br>
                    <p>Atenciosamente,<br>GEREFASN 1.0</p>
                </body>
                </html>
                ";

                $PHPMailer->send();
                $mensagem = "Um email foi enviado com instruções para recuperar sua senha.";
                $tipo_mensagem = "success";
            } catch (Exception $e) {
                $mensagem = "Erro ao enviar o email. Por favor, tente novamente. Erro: {$PHPMailer->ErrorInfo}";
                $tipo_mensagem = "error";
            }
        } else {
            $mensagem = "Erro ao processar sua solicitação. Por favor, tente novamente.";
            $tipo_mensagem = "error";
        }
    } else {
        $mensagem = "Email não encontrado no sistema.";
        $tipo_mensagem = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="utf-8">
    <title>Recuperar Senha | Sistema de Controle de Efectividade</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <img src="imagens/fasbranco.jpg" alt="Logotipo" style="max-width: 100px; height: auto;">
            </div>

            <div class="form-header">
                <h1>Recuperar Senha</h1>
                <p>Digite seu email para receber as instruções de recuperação</p>
            </div>

            <?php if ($mensagem): ?>
                <div class="alert alert-<?php echo $tipo_mensagem === 'success' ? 'success' : 'danger'; ?>">
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>

            <form action="recuperar_senha.php" method="POST">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="Digite seu email" required>
                </div>

                <button type="submit" class="submit-btn">Enviar Link de Recuperação</button>
            </form>

            <div style="text-align: center; margin-top: 1rem;">
                <a href="login.php" style="color: var(--primary-color); text-decoration: none;">Voltar para o Login</a>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?> 