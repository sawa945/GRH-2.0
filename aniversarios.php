<?php
session_start();

// Verifica se o utilizador está logado
if (!isset($_SESSION["funcionario_id"]) && !isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

// Configurações da base de dados
require_once 'conexao.php';
$conn = getConnection();

// Buscar aniversariantes do mês
$mes_atual = date('m');
$sql_aniversariantes = "SELECT id, nome, funcao, foto, data_nascimento
                       FROM funcionarios 
                       WHERE MONTH(data_nascimento) = ? 
                       ORDER BY DAY(data_nascimento)";
$stmt = $conn->prepare($sql_aniversariantes);
$stmt->bind_param("s", $mes_atual);
$stmt->execute();
$result_aniversariantes = $stmt->get_result();

// Buscar próximos aniversários (próximos 7 dias)
$sql_proximos = "SELECT id, nome, funcao, foto, data_nascimento,
                DATEDIFF(
                    DATE_ADD(data_nascimento, 
                    INTERVAL TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) + (IF(DAYOFYEAR(data_nascimento) < DAYOFYEAR(CURDATE()), 1, 0)) YEAR),
                    CURDATE()
                ) as dias_restantes
                FROM funcionarios 
                WHERE DATEDIFF(
                    DATE_ADD(data_nascimento, 
                    INTERVAL TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) + (IF(DAYOFYEAR(data_nascimento) < DAYOFYEAR(CURDATE()), 1, 0)) YEAR),
                    CURDATE()
                ) BETWEEN 0 AND 7
                ORDER BY dias_restantes";
$result_proximos = $conn->query($sql_proximos);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aniversários | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <style>
        .birthday-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .birthday-card {
            background: white;
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
            border-top: 4px solid var(--primary-color);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .avatar {
            width: 60px;
            height: 60px;
            background: #eee;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            overflow: hidden;
        }
        .avatar img {
            width: 100%;
            height: 100%;
            object-cover: cover;
        }
        .b-info h4 {
            margin: 0;
            font-size: 16px;
            color: var(--secondary-color);
        }
        .b-info p {
            margin: 2px 0;
            font-size: 12px;
            color: var(--text-muted);
        }
        .b-date {
            color: var(--primary-color);
            font-weight: 700;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <?php 
    $tipo = isset($_SESSION["admin_id"]) ? 'admin' : 'funcionario';
    require_once 'header.php'; 
    mostrarHeader($tipo);
    ?>

    <div class="container">
        <h2 class="page-title">Aniversários</h2>

        <section style="margin-bottom: 40px;">
            <h3 class="section-title">Próximos 7 Dias</h3>
            <div class="birthday-grid">
                <?php if ($result_proximos && $result_proximos->num_rows > 0): ?>
                    <?php while($row = $result_proximos->fetch_assoc()): ?>
                        <div class="birthday-card">
                            <div class="avatar">
                                <?php if ($row['foto']): ?>
                                    <img src="<?php echo htmlspecialchars($row['foto']); ?>" alt="Foto">
                                <?php else: ?>
                                    👤
                                <?php endif; ?>
                            </div>
                            <div class="b-info">
                                <h4><?php echo htmlspecialchars($row['nome']); ?></h4>
                                <p><?php echo htmlspecialchars($row['funcao']); ?></p>
                                <div class="b-date">
                                    <?php echo $row['dias_restantes'] == 0 ? "HOJE! 🎉" : "Em " . $row['dias_restantes'] . " dias"; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: var(--text-muted);">Nenhum aniversário nos próximos dias.</p>
                <?php endif; ?>
            </div>
        </section>

        <section>
            <h3 class="section-title">Aniversariantes de <?php echo strftime('%B'); ?></h3>
            <div class="birthday-grid">
                <?php if ($result_aniversariantes && $result_aniversariantes->num_rows > 0): ?>
                    <?php while($row = $result_aniversariantes->fetch_assoc()): ?>
                        <div class="birthday-card">
                            <div class="avatar">
                                <?php if ($row['foto']): ?>
                                    <img src="<?php echo htmlspecialchars($row['foto']); ?>" alt="Foto">
                                <?php else: ?>
                                    👤
                                <?php endif; ?>
                            </div>
                            <div class="b-info">
                                <h4><?php echo htmlspecialchars($row['nome']); ?></h4>
                                <p><?php echo htmlspecialchars($row['funcao']); ?></p>
                                <div class="b-date">
                                    Dia <?php echo date('d/m', strtotime($row['data_nascimento'])); ?> 🎂
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p style="color: var(--text-muted);">Nenhum aniversariante este mês.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <footer style="text-align: center; padding: 40px; color: var(--text-muted); font-size: 14px;">
        <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
<?php $conn->close(); ?>
