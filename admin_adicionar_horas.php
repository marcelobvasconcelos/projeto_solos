<?php
session_start();

// Verifica se o utilizador está logado E se é um administrador
if (!isset($_SESSION['id_usuario']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'admin') {
    header("Location: index.php?erro=acesso_negado_admin");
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
    $observacoes_ponto = trim($_POST['observacoes']) ?: null; // Usa null se vazio, para consistência com a base de dados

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

        // Verificar se a conversão de data/hora é válida
        $dt_entrada_obj = date_create_from_format('Y-m-d H:i:s', $momento_entrada_str);
        $dt_saida_obj = date_create_from_format('Y-m-d H:i:s', $momento_saida_str);

        if (!$dt_entrada_obj || !$dt_saida_obj || 
            $dt_entrada_obj->format('Y-m-d H:i:s') !== $momento_entrada_str ||
            $dt_saida_obj->format('Y-m-d H:i:s') !== $momento_saida_str) {
            
            $mensagem_usuario = "Formato de data ou hora inválido. Use YYYY-MM-DD para data e HH:MM para hora.";
            $tipo_mensagem = 'erro';
        } else {
            // Inserir o registo de ponto
            $sql_insert = "INSERT INTO registros_ponto (id_usuario, momento_entrada, ip_entrada, momento_saida, ip_saida, observacoes) 
                           VALUES (?, ?, ?, ?, ?, ?)";
            $stmt_insert = $conexao->prepare($sql_insert);
            if ($stmt_insert) {
                // O tipo para observacoes é 's' se for string, ou 'b' para blob se for nulo (mas como é TEXT, 's' é mais apropriado, e o PHP trata null corretamente)
                // Se observacoes_ponto for null, o bind_param com 's' funciona bem.
                $stmt_insert->bind_param("isssss", 
                    $id_estagiario_selecionado, 
                    $momento_entrada_str, 
                    $ip_entrada_manual, 
                    $momento_saida_str, 
                    $ip_saida_manual,
                    $observacoes_ponto 
                );

                if ($stmt_insert->execute()) {
                    $_SESSION['feedback_mensagem'] = "Horas manuais adicionadas com sucesso para o estagiário!";
                    $_SESSION['feedback_tipo'] = "sucesso";
                    header("Location: admin_gerenciar_usuarios.php"); // Redireciona para a lista de utilizadores ou para onde for mais apropriado
                    exit();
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
        /* Estilos específicos para a página admin_adicionar_horas.php,
   para complementar ou sobrepor o estilo.css */

select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ced4da; /* Cor da borda consistente com inputs */
    border-radius: 5px;     /* Mesmo border-radius dos inputs */
    font-size: 1em;         /* Mesmo tamanho de fonte dos inputs */
    margin-bottom: 5px;     /* Pequena margem inferior */
    box-sizing: border-box; /* Para que padding e border não aumentem a largura total */
    transition: border-color 0.2s ease, box-shadow 0.2s ease; /* Transições suaves */
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; /* Garante consistência de fonte com outros inputs */
}

select:focus, textarea:focus {
    border-color: #007bff; /* Cor da borda ao focar, igual aos inputs */
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25); /* Sombra ao focar, igual aos inputs */
    outline: none; /* Remove o outline padrão do navegador */
}

select {
    /* Remove a aparência padrão do select em alguns navegadores para permitir personalização */
    appearance: none;
    -webkit-appearance: none;
    -moz-appearance: none;
    
    /* Adiciona uma seta personalizada usando SVG inline como background-image */
    background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%23007bff%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E');
    background-repeat: no-repeat;
    background-position: right 12px center; /* Posição da seta */
    background-size: 10px; /* Tamanho da seta */
    padding-right: 30px; /* Espaço extra à direita para a seta não sobrepor o texto */
}

/* Se precisar de mais estilos específicos para outros elementos desta página,
   pode adicioná-los aqui ou, preferencialmente, no seu ficheiro estilo.css principal
   usando classes mais específicas se necessário. */

    </style>
</head>
<body>
    <div class="container">
        <h1>Painel Administrativo</h1>
        <h2>Adicionar Horas Manuais Não Registadas</h2>

        <?php if (!empty($mensagem_usuario)): ?>
            <p class="mensagem <?php echo htmlspecialchars($tipo_mensagem); ?>"><?php echo htmlspecialchars($mensagem_usuario); ?></p>
        <?php endif; ?>

        <form action="admin_adicionar_horas.php" method="POST">
            <div class="form-group">
                <label for="id_estagiario">Selecione o Estagiário:</label>
                <select id="id_estagiario" name="id_estagiario" required>
                    <option value="">-- Escolha um estagiário --</option>
                    <?php foreach ($estagiarios as $estagiario): ?>
                        <option value="<?php echo $estagiario['id_usuario']; ?>" <?php echo (isset($_POST['id_estagiario']) && $_POST['id_estagiario'] == $estagiario['id_usuario']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($estagiario['nome_completo']) . " (" . htmlspecialchars($estagiario['usuario']) . ")"; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="data_ponto">Data do Ponto:</label>
                <input type="date" id="data_ponto" name="data_ponto" value="<?php echo isset($_POST['data_ponto']) ? htmlspecialchars($_POST['data_ponto']) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="hora_entrada">Hora da Entrada:</label>
                <input type="time" id="hora_entrada" name="hora_entrada" value="<?php echo isset($_POST['hora_entrada']) ? htmlspecialchars($_POST['hora_entrada']) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="hora_saida">Hora da Saída:</label>
                <input type="time" id="hora_saida" name="hora_saida" value="<?php echo isset($_POST['hora_saida']) ? htmlspecialchars($_POST['hora_saida']) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="ip_entrada">IP de Entrada (ex: MANUAL ou IP específico):</label>
                <input type="text" id="ip_entrada" name="ip_entrada" value="<?php echo isset($_POST['ip_entrada']) ? htmlspecialchars($_POST['ip_entrada']) : 'MANUAL'; ?>">
            </div>

            <div class="form-group">
                <label for="ip_saida">IP de Saída (deixe em branco para usar o mesmo da entrada ou MANUAL):</label>
                <input type="text" id="ip_saida" name="ip_saida" value="<?php echo isset($_POST['ip_saida']) ? htmlspecialchars($_POST['ip_saida']) : 'MANUAL'; ?>">
            </div>
            
            <div class="form-group">
                <label for="observacoes">Observações (opcional):</label>
                <textarea id="observacoes" name="observacoes" rows="3"><?php echo isset($_POST['observacoes']) ? htmlspecialchars($_POST['observacoes']) : ''; ?></textarea>
            </div>

            <button type="submit" name="adicionar_horas">Adicionar Registo de Ponto</button>
        </form>

        <p style="text-align:center; margin-top:30px;">
            <a href="admin.php" class="button-ponto" style="background-color: #6c757d; display:inline-block; width:auto;">Voltar ao Painel Administrativo</a>
        </p>
    </div>
</body>
</html>
