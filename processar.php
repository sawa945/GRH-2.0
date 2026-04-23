<?php
// Habilitar todos os erros para debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configurações de resposta
header('Content-Type: application/json');

session_start();

require_once 'conexao.php';

try {
    $conn = getConnection();

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Obter dados do POST ou da Sessão
        $funcionario_id = $_SESSION["funcionario_id"] ?? null;
        $situacao = htmlspecialchars(trim($_POST["situacao"] ?? ''));
        $latitude = filter_var($_POST["latitude"] ?? null, FILTER_VALIDATE_FLOAT);
        $longitude = filter_var($_POST["longitude"] ?? null, FILTER_VALIDATE_FLOAT);
        $datahora = date('Y-m-d H:i:s');
        $hoje = date('Y-m-d');

        if (!$funcionario_id) {
            throw new Exception("Sessão expirada. Por favor, faça login novamente.");
        }

        if (empty($situacao)) {
            throw new Exception("Situação não informada.");
        }

        // Verificar registros existentes para o funcionário na data atual
        $stmt_check = $conn->prepare("SELECT id FROM registros_ponto WHERE funcionario_id = ? AND DATE(datahora) = ? AND situacao = ?");
        $stmt_check->bind_param("iss", $funcionario_id, $hoje, $situacao);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            throw new Exception("Você já registrou uma " . $situacao . " hoje.");
        }

        // Se for saída, verificar se existe entrada
        if ($situacao === 'Saída') {
            $stmt_entrada = $conn->prepare("SELECT id FROM registros_ponto WHERE funcionario_id = ? AND DATE(datahora) = ? AND situacao = 'Entrada'");
            $stmt_entrada->bind_param("is", $funcionario_id, $hoje);
            $stmt_entrada->execute();
            if ($stmt_entrada->get_result()->num_rows === 0) {
                throw new Exception("Você precisa registrar a entrada antes da saída.");
            }
        }

        // Inserir registro
        $stmt_insert = $conn->prepare("INSERT INTO registros_ponto (funcionario_id, datahora, situacao, latitude, longitude) VALUES (?, ?, ?, ?, ?)");
        $stmt_insert->bind_param("issdd", $funcionario_id, $datahora, $situacao, $latitude, $longitude);

        if ($stmt_insert->execute()) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Registro de ' . $situacao . ' efetuado com sucesso!'
            ]);
        } else {
            throw new Exception("Erro ao salvar no banco de dados.");
        }

    } else {
        throw new Exception("Método não permitido.");
    }

} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($conn)) $conn->close();
}
?>
