<?php
session_start();

$servidor = "localhost";
$db_usuario = "frequencia";
$db_senha = "frequencia@PONTO25";
$nome_banco = "projeto_solos";
$conexao = new mysqli($servidor, $db_usuario, $db_senha, $nome_banco);
if ($conexao->connect_error) {
    die("Falha na conexão com o banco de dados: " . $conexao->connect_error);
}

// Verifica se o usuário está logado, senão redireciona para a página de login
if (!isset($_SESSION['id_usuario'])) {
    header("Location: index.php");
    exit();
}

// Pega o ID e nome do usuário logado da sessão
$id_usuario_logado = $_SESSION['id_usuario'];
$nome_usuario_logado = $_SESSION['nome_completo_usuario'] ?? 'Usuário'; // Pega o nome completo, ou 'Usuário' como padrão

// --- CÁLCULO DO TOTAL DE HORAS TRABALHADAS ---
$total_segundos_trabalhados = 0;

$sql_registros = "SELECT momento_entrada, momento_saida 
                  FROM registros_ponto 
                  WHERE id_usuario = ? AND momento_saida IS NOT NULL";

$stmt = $conexao->prepare($sql_registros);

if ($stmt) {
    $stmt->bind_param("i", $id_usuario_logado);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($registro = $resultado->fetch_assoc()) {
        $entrada = strtotime($registro['momento_entrada']);
        $saida = strtotime($registro['momento_saida']);
        if ($saida > $entrada) { // Garante que a saída é depois da entrada
            $total_segundos_trabalhados += ($saida - $entrada);
        }
    }
    $stmt->close();
} else {
    // Tratar erro na preparação da query, se necessário
    // echo "Erro ao preparar a consulta de registros.";
}

$conexao->close();

// Formata o total de segundos para Horas e Minutos
$total_horas = floor($total_segundos_trabalhados / 3600);
$minutos_restantes = floor(($total_segundos_trabalhados % 3600) / 60);
$segundos_restantes = $total_segundos_trabalhados % 60; // Opcional, se quiser mostrar segundos

$horas_formatadas = sprintf("%02d:%02d", $total_horas, $minutos_restantes);
// Se quiser incluir segundos:
// $horas_formatadas_com_segundos = sprintf("%02d:%02d:%02d", $total_horas, $minutos_restantes, $segundos_restantes);

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico de Horas Trabalhadas - <?php echo htmlspecialchars($nome_usuario_logado); ?></title>
    <link rel="stylesheet" type="text/css" href="estilo.css"> <style>
        /* Estilos adicionais específicos para esta página, se necessário */
        .total-horas-container {
            text-align: center;
            margin-top: 30px;
            padding: 20px;
            background-color: #e9f5ff; /* Um azul bem claro */
            border: 1px solid #b3d7ff;
            border-radius: 8px;
        }
        .total-horas-container h3 {
            color: #0056b3; /* Azul escuro */
            margin-bottom: 10px;
        }
        .total-horas-valor {
            font-size: 2.5em; /* Tamanho grande para o total de horas */
            font-weight: bold;
            color: #007bff; /* Azul primário */
        }
        .link-voltar {
            display: block;
            text-align: center;
            margin-top: 30px;
            font-size: 1.1em;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Histórico de Horas</h1>
        <h2>Estagiário: <?php echo htmlspecialchars($nome_usuario_logado); ?></h2>

        <div class="total-horas-container">
            <h3>Total de Horas Complementares Registradas:</h3>
            <p class="total-horas-valor"><?php echo $horas_formatadas; ?> horas</p>
            </div>

        <p class="link-voltar">
            <a href="index.php">Voltar para a Página de Ponto</a>
        </p>
    </div>
</body>
</html>