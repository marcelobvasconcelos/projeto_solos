<?php
session_start();

// Verifica se o usuário está logado e se é um administrador
if (!isset($_SESSION['id_usuario']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header("Location: index?erro=acessonegado_admin");
    exit();
}

$servidor = "localhost";
$db_usuario = "frequencia";
$db_senha = "frequencia@PONTO25";
$nome_banco = "projeto_solos";
$conexao = new mysqli($servidor, $db_usuario, $db_senha, $nome_banco);
if ($conexao->connect_error) {
    die("Falha na conexão com o banco de dados: " . $conexao->connect_error);
}
$mensagem_usuario = '';
$tipo_mensagem = '';
$estagiarios = [];

// Buscar lista de estagiários para o dropdown
$sql_estagiarios = "SELECT id_usuario, nome_completo, usuario FROM usuarios WHERE tipo_usuario = 'estagiario' ORDER BY nome_completo ASC";
$resultado_estagiarios = $conexao->query($sql_estagiarios);
if ($resultado_estagiarios && $resultado_estagiarios->num_rows > 0) {
    while ($estagiario = $resultado_estagiarios->fetch_assoc()) {
        $estagiarios[] = $estagiario;
    }
}

// Processar o formulário quando enviado
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['adicionar_horas'])) {
    $id_estagiario_selecionado = $_POST['id_estagiario'] ?? null;
    $data_ponto = $_POST['data_ponto'] ?? '';
    $hora_entrada = $_POST['hora_entrada'] ?? '';
    $hora_saida = $_POST['hora_saida'] ?? '';
    $ip_entrada_manual = trim($_POST['ip_entrada']) ?: 'MANUAL'; // Usa 'MANUAL' se vazio
    $ip_saida_manual = trim($_POST['ip_saida']) ?: $ip_entrada_manual;   // Usa ip_entrada se vazio, ou pode ser 'MANUAL'
    $observacoes_ponto = trim($_POST['observacoes']) ?? null;

    // Validações
    if (empty($id_estagiario_selecionado) || empty($data_ponto) || empty($hora_entrada) || empty($hora_saida)) {
        $mensagem_usuario = "Por favor, preencha todos os campos obrigatórios (Estagiário, Data, Hora Entrada, Hora Saída).";
        $tipo_mensagem = 'erro';
    } elseif (strtotime($hora_entrada) >= strtotime($hora_saida)) {
        $mensagem_usuario = "A hora de entrada deve ser anterior à hora de saída.";
        $tipo_mensagem = 'erro';
    } else {
        // Formatar data e hora para o formato DATETIME do MySQL
        $momento_entrada_str = $data_ponto . ' ' . $hora_entrada . ':00'; // Adiciona segundos
        $momento_saida_str = $data_ponto . ' ' . $hora_saida . ':00';   // Adiciona segundos

        // Verificar se a conversão de data/hora é válida (opcional, mas bom)
        $dt_entrada_obj = date_create_from_format('Y-m-d H:i:s', $momento_entrada_str);
        $dt_saida_obj = date_create_from_format('Y-m-d H:i:s', $momento_saida_str);

        if (!$dt_entrada_obj || !$dt_saida_obj || 
            $dt_entrada_obj->format('Y-m-d H:i:s') !== $momento_entrada_str ||
            $dt_saida_obj->format('Y-m-d H:i:s') !== $momento_saida_str) {
            
            $mensagem_usuario = "Formato de data ou hora inválido.";
            $tipo_mensagem = 'erro';
        } else {
            // Inserir o registro de ponto
            $sql_insert = "INSERT INTO registros_ponto (id_usuario, momento_entrada, ip_entrada, momento_saida, ip_saida, observacoes) 
                           VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insert = $conexao->prepare($sql_insert);
            if ($stmt_insert) {
                $stmt_insert->bind_param("isssss", 
                    $id_estagiario_selecionado, 
                    $momento_entrada_str, 
                    $ip_entrada_manual, 
                    $momento_saida_str, 
                    $ip_saida_manual,
                    $observacoes_ponto
                );

                if ($stmt_insert->execute()) {
                    $mensagem_usuario = "Horas manuais adicionadas com sucesso para o estagiário!";
                    $tipo_mensagem = 'sucesso';
                } else {
                    $mensagem_usuario = "Erro ao adicionar horas: " . $stmt_insert->error;
                    $tipo_mensagem = 'erro';
                }
                $stmt_insert->close();
            } else {
                $mensagem_usuario = "Erro ao preparar a inserção: " . $conexao->error;
                $tipo_mensagem = 'erro';
            }
        }
    }
}
$conexao->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Adicionar Horas Manuais - Painel Administrativo</title>
        <link rel="stylesheet" type="text/css" href="estilo.css">
        <style>
            html, body {
                height: 100%;
            }
            body {
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                background: linear-gradient(120deg, #e0eafc 0%, #cfdef3 100%);
                font-family: 'Segoe UI', Arial, sans-serif;
                color: #222;
                margin: 0;
            }
            .container {
                max-width: 480px;
                width: 100%;
                margin: 0 auto;
                background: #fff;
                border-radius: 18px;
                box-shadow: 0 8px 32px rgba(60, 120, 200, 0.16), 0 1.5px 8px rgba(60, 120, 200, 0.08);
                padding: 44px 32px 36px 32px;
                display: flex;
                flex-direction: column;
                align-items: center;
            }
            h1 {
                text-align: center;
                font-size: 2.1em;
                font-weight: 700;
                color: #2563eb;
                margin-bottom: 10px;
                letter-spacing: 1px;
            }
            h2 {
                text-align: center;
                font-size: 1.1em;
                color: #64748b;
                margin-bottom: 24px;
                font-weight: 500;
            }
            .mensagem {
                padding: 12px 15px;
                border-radius: 6px;
                text-align: center;
                font-weight: 500;
                margin-bottom: 18px;
                font-size: 1em;
            }
            .mensagem.sucesso {
                background: #d1fae5;
                color: #065f46;
                border: 1px solid #10b981;
            }
            .mensagem.erro {
                background: #fee2e2;
                color: #991b1b;
                border: 1px solid #ef4444;
            }
            form {
                width: 100%;
                margin-top: 10px;
                display: flex;
                flex-direction: column;
                gap: 16px;
            }
            .form-group {
                display: flex;
                flex-direction: column;
                gap: 6px;
            }
            label {
                font-weight: 600;
                color: #222;
                margin-bottom: 0;
            }
            input[type="text"],
            input[type="date"],
            input[type="time"],
            select,
            textarea {
                width: 100%;
                padding: 10px 12px;
                border: 1.5px solid #cbd5e1;
                border-radius: 7px;
                font-size: 1em;
                background: #f1f5f9;
                margin-top: 0;
                transition: border 0.2s, box-shadow 0.2s;
                box-shadow: 0 1px 2px rgba(60,120,200,0.04);
            }
            input:focus, select:focus, textarea:focus {
                border: 1.5px solid #2563eb;
                outline: none;
                box-shadow: 0 0 0 2px #2563eb22;
            }
            button[type="submit"] {
                width: 100%;
                padding: 13px 0;
                background: linear-gradient(90deg, #2563eb 0%, #38bdf8 100%);
                color: #fff;
                border: none;
                border-radius: 7px;
                font-size: 1.1em;
                font-weight: 600;
                cursor: pointer;
                margin-top: 8px;
                box-shadow: 0 2px 8px rgba(37,99,235,0.08);
                transition: background 0.2s, transform 0.1s;
                letter-spacing: 0.5px;
            }
            button[type="submit"]:hover {
                background: linear-gradient(90deg, #1e40af 0%, #0ea5e9 100%);
                transform: translateY(-2px) scale(1.03);
            }
            .voltar-link {
                display: block;
                text-align: center;
                margin-top: 32px;
            }
            .voltar-link a {
                display: inline-block;
                padding: 10px 28px;
                background: linear-gradient(90deg, #6366f1 0%, #38bdf8 100%);
                color: #fff;
                border-radius: 7px;
                font-size: 1em;
                font-weight: 600;
                text-decoration: none;
                box-shadow: 0 2px 8px rgba(37,99,235,0.08);
                transition: background 0.2s, transform 0.1s;
            }
            .voltar-link a:hover {
                background: linear-gradient(90deg, #1e40af 0%, #0ea5e9 100%);
                transform: translateY(-2px) scale(1.03);
            }
            @media (max-width: 600px) {
                .container {
                    max-width: 98vw;
                    padding: 18px 4vw 18px 4vw;
                }
                h1 {
                    font-size: 1.3em;
                }
                h2 {
                    font-size: 1em;
                }
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>Painel Administrativo</h1>
            <h2>Adicionar Horas Manuais Não Registradas</h2>
            <?php if (!empty($mensagem_usuario)): ?>
                <p class="mensagem <?php echo $tipo_mensagem; ?>"><?php echo htmlspecialchars($mensagem_usuario); ?></p>
            <?php endif; ?>
            <form action="admin_adicionar_horas.php" method="POST">
                <div class="form-group">
                    <label for="id_estagiario">Selecione o Estagiário:</label>
                    <select id="id_estagiario" name="id_estagiario" required>
                        <option value="">-- Escolha um estagiário --</option>
                        <?php foreach ($estagiarios as $estagiario): ?>
                            <option value="<?php echo $estagiario['id_usuario']; ?>">
                                <?php echo htmlspecialchars($estagiario['nome_completo']) . " (" . htmlspecialchars($estagiario['usuario']) . ")"; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="data_ponto">Data do Ponto:</label>
                    <input type="date" id="data_ponto" name="data_ponto" required>
                </div>
                <div class="form-group">
                    <label for="hora_entrada">Hora da Entrada:</label>
                    <input type="time" id="hora_entrada" name="hora_entrada" required>
                </div>
                <div class="form-group">
                    <label for="hora_saida">Hora da Saída:</label>
                    <input type="time" id="hora_saida" name="hora_saida" required>
                </div>
                <div class="form-group">
                    <label for="ip_entrada">IP de Entrada (ex: MANUAL ou IP específico):</label>
                    <input type="text" id="ip_entrada" name="ip_entrada" value="MANUAL">
                </div>
                <div class="form-group">
                    <label for="ip_saida">IP de Saída (deixe em branco para usar o mesmo da entrada ou MANUAL):</label>
                    <input type="text" id="ip_saida" name="ip_saida" value="MANUAL">
                </div>
                <div class="form-group">
                    <label for="observacoes">Observações (opcional):</label>
                    <textarea id="observacoes" name="observacoes" rows="3"></textarea>
                </div>
                <button type="submit" name="adicionar_horas">Adicionar Registro de Ponto</button>
            </form>
            <div class="voltar-link">
                <a href="admin.php">Voltar ao Painel Administrativo</a>
            </div>
        </div>
    </body>
</html>