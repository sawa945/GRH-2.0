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

// Buscar todos os funcionários
$sql = "SELECT id, nome, email, funcao FROM funcionarios ORDER BY nome";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Imprimir Efectividade | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin-styles.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
</head>
<body>
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
            <h2 class="page-title" style="margin-bottom: 0;">Lista de Funcionários</h2>
            <button onclick="gerarPDF()" class="btn">Exportar para PDF</button>
        </div>

        <div class="card">
            <div class="table-container">
                <table id="tabelaFuncionarios">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Função</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($row["nome"]); ?></strong></td>
                                    <td><?php echo htmlspecialchars($row["email"]); ?></td>
                                    <td><?php echo htmlspecialchars($row["funcao"]); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center">Nenhum funcionário cadastrado.</td>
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

    <script>
        function gerarPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            
            doc.setFontSize(18);
            doc.setTextColor(255, 102, 0); // Laranja
            doc.text("GEREFASN 1.0 - Lista de Funcionários", 105, 20, { align: "center" });
            
            doc.setFontSize(10);
            doc.setTextColor(100);
            const dataAtual = new Date().toLocaleString('pt-PT');
            doc.text(`Gerado em: ${dataAtual}`, 105, 30, { align: "center" });
            
            const table = document.getElementById('tabelaFuncionarios');
            const rows = Array.from(table.querySelectorAll('tbody tr'));
            const dados = rows.map(row => {
                const cells = Array.from(row.querySelectorAll('td'));
                return cells.map(cell => cell.textContent);
            });
            
            doc.autoTable({
                head: [['Nome', 'Email', 'Função']],
                body: dados,
                startY: 40,
                theme: 'grid',
                headStyles: {
                    fillColor: [0, 0, 0], // Preto
                    textColor: 255,
                    fontSize: 11,
                },
                styles: {
                    fontSize: 9,
                },
                alternateRowStyles: {
                    fillColor: [255, 245, 235], // Laranja muito claro
                }
            });
            
            doc.save('Lista_Funcionarios_FAS.pdf');
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
