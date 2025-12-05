<?php
session_start();

// --- CONFIGURAÇÃO DO BANCO DE DADOS ---
$servidor = "localhost"; // Servidor do banco de dados
$db_usuario = "frequencia";   // Usuário do banco de dados
$db_senha = "frequencia@PONTO25"; // Senha do banco de dados
$nome_banco = "projeto_solos";   // Nome do banco de dados

// Cria a conexão
$conexao = new mysqli($servidor, $db_usuario, $db_senha, $nome_banco);

// Verifica a conexão
if ($conexao->connect_error) {
    die("Falha na conexão com o banco de dados: " . $conexao->connect_error);
}

// --- FUNÇÕES AUXILIARES ---
function estaLogado() {
    return isset($_SESSION['id_usuario']);
}

// Variáveis para mensagens
$mensagem = '';
$erro = '';

// --- BUSCAR STATUS ATUAL DO PONTO (SE ESTIVER LOGADO) ---
$registroAberto = null;
$ultimoRegistroFechado = null;
$horas_historico_formatadas = "00:00"; // Inicializa para evitar erro se não logado

if (estaLogado()) {
    $id_usuario_logado = $_SESSION['id_usuario'];

    // Verifica se há um registro de entrada aberto (sem saída)
    $sql_status = "SELECT * FROM registros_ponto WHERE id_usuario = ? AND momento_saida IS NULL ORDER BY momento_entrada DESC LIMIT 1";
    $stmt_status = $conexao->prepare($sql_status);
    if ($stmt_status) {
        $stmt_status->bind_param("i", $id_usuario_logado);
        $stmt_status->execute();
        $resultado_status = $stmt_status->get_result();
        if ($resultado_status->num_rows > 0) {
            $registroAberto = $resultado_status->fetch_assoc();
            // --- NOVA FUNCIONALIDADE: Bater saída automática após 4 horas ---
            $entradaTimestamp = strtotime($registroAberto['momento_entrada']);
            $agoraTimestamp = time();
            $quatroHoras = 4 * 3600;
            if (($agoraTimestamp - $entradaTimestamp) >= $quatroHoras) {
                // Atualiza momento_saida para 4 horas após a entrada
                $saidaAutomatica = date('Y-m-d H:i:s', $entradaTimestamp + $quatroHoras);
                $sql_saida_auto = "UPDATE registros_ponto SET momento_saida = ? WHERE id_registro = ?";
                $stmt_saida_auto = $conexao->prepare($sql_saida_auto);
                if ($stmt_saida_auto) {
                    $stmt_saida_auto->bind_param("si", $saidaAutomatica, $registroAberto['id_registro']);
                    $stmt_saida_auto->execute();
                    $stmt_saida_auto->close();
                    // Atualiza variáveis locais para refletir a saída automática
                    $registroAberto = null;
                    // Busca o último registro fechado atualizado
                    $sql_ultimo_fechado = "SELECT * FROM registros_ponto WHERE id_usuario = ? AND momento_saida IS NOT NULL ORDER BY momento_saida DESC LIMIT 1";
                    $stmt_ultimo_fechado = $conexao->prepare($sql_ultimo_fechado);
                    if ($stmt_ultimo_fechado) {
                        $stmt_ultimo_fechado->bind_param("i", $id_usuario_logado);
                        $stmt_ultimo_fechado->execute();
                        $resultado_ultimo_fechado = $stmt_ultimo_fechado->get_result();
                        if ($resultado_ultimo_fechado->num_rows > 0) {
                            $ultimoRegistroFechado = $resultado_ultimo_fechado->fetch_assoc();
                        }
                        $stmt_ultimo_fechado->close();
                    }
                }
            }
        }
        $stmt_status->close();
    }

    // Se não há registro aberto, busca o último registro fechado para exibição
    if (!$registroAberto) {
        $sql_ultimo_fechado = "SELECT * FROM registros_ponto WHERE id_usuario = ? AND momento_saida IS NOT NULL ORDER BY momento_saida DESC LIMIT 1";
        $stmt_ultimo_fechado = $conexao->prepare($sql_ultimo_fechado);
        if ($stmt_ultimo_fechado) {
            $stmt_ultimo_fechado->bind_param("i", $id_usuario_logado);
            $stmt_ultimo_fechado->execute();
            $resultado_ultimo_fechado = $stmt_ultimo_fechado->get_result();
            if ($resultado_ultimo_fechado->num_rows > 0) {
                $ultimoRegistroFechado = $resultado_ultimo_fechado->fetch_assoc();
            }
            $stmt_ultimo_fechado->close();
        }
    }

    // Calcular histórico total de horas
    $total_segundos_trabalhados_historico = 0;
    $sql_historico_total = "SELECT momento_entrada, momento_saida 
                            FROM registros_ponto 
                            WHERE id_usuario = ? AND momento_saida IS NOT NULL";
    $stmt_historico = $conexao->prepare($sql_historico_total);

    if ($stmt_historico) {
        $stmt_historico->bind_param("i", $id_usuario_logado);
        $stmt_historico->execute();
        $resultado_historico = $stmt_historico->get_result();

        while ($registro_hist = $resultado_historico->fetch_assoc()) {
            $entrada_hist = strtotime($registro_hist['momento_entrada']);
            $saida_hist = strtotime($registro_hist['momento_saida']);
            if ($saida_hist > $entrada_hist) {
                $total_segundos_trabalhados_historico += ($saida_hist - $entrada_hist);
            }
        }
        $stmt_historico->close();
    }
    $total_horas_historico = floor($total_segundos_trabalhados_historico / 3600);
    $minutos_restantes_historico = floor(($total_segundos_trabalhados_historico % 3600) / 60);
    $horas_historico_formatadas = sprintf("%02d:%02d", $total_horas_historico, $minutos_restantes_historico);
}


// --- PROCESSAMENTO DAS AÇÕES (Requisições POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    // --- LOGIN ---
    if ($acao === 'login') {
        $usuario_form = trim($_POST['usuario'] ?? '');
        $senha_form = $_POST['senha'] ?? '';

        if (empty($usuario_form) || empty($senha_form)) {
            $erro = 'Por favor, preencha o usuário e a senha.';
        } else {
            // CORREÇÃO: Adicionado 'tipo_usuario' na consulta SQL
            $sql = "SELECT id_usuario, usuario, senha_hash, nome_completo, tipo_usuario 
                    FROM usuarios 
                    WHERE usuario = ?";
            $stmt = $conexao->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("s", $usuario_form);
                $stmt->execute();
                $resultado = $stmt->get_result();

                if ($resultado->num_rows === 1) {
                    $usuario_db = $resultado->fetch_assoc();
                    if (password_verify($senha_form, $usuario_db['senha_hash'])) {
                        // Senha correta! Login bem-sucedido.
                        $_SESSION['usuario_logado'] = $usuario_db['usuario'];
                        $_SESSION['id_usuario'] = $usuario_db['id_usuario'];
                        $_SESSION['nome_completo_usuario'] = $usuario_db['nome_completo'];
                        // CORREÇÃO: Salva o tipo de usuário na sessão
                        $_SESSION['tipo_usuario'] = $usuario_db['tipo_usuario']; 

                        header("Location: index.php"); // Redireciona para limpar o POST e recarregar
                        exit();
                    } else {
                        $erro = 'Usuário ou senha inválidos.';
                    }
                } else {
                    $erro = 'Usuário ou senha inválidos.';
                }
                $stmt->close();
            } else {
                $erro = "Erro ao preparar a consulta de login: " . $conexao->error;
            }
        }
    }
    // --- LOGOUT ---
    elseif ($acao === 'logout') {
        session_destroy();
        header("Location: index.php");
        exit;
    }
    // --- AÇÕES QUE EXIGEM LOGIN ---
    elseif (estaLogado()) {
        $id_usuario_sessao = $_SESSION['id_usuario'];

        // --- REGISTRAR ENTRADA ---
        if ($acao === 'registrar_entrada') {
            // Verifica se a soma dos registros fechados hoje já atingiu 4 horas
            $sql_soma_hoje = "SELECT momento_entrada, momento_saida FROM registros_ponto WHERE id_usuario = ? AND DATE(momento_entrada) = CURDATE() AND momento_saida IS NOT NULL";
            $stmt_soma_hoje = $conexao->prepare($sql_soma_hoje);
            $bloqueia_nova_entrada = false;
            $total_segundos_hoje = 0;
            if ($stmt_soma_hoje) {
                $stmt_soma_hoje->bind_param("i", $id_usuario_sessao);
                $stmt_soma_hoje->execute();
                $resultado_soma = $stmt_soma_hoje->get_result();
                while ($registro_hoje = $resultado_soma->fetch_assoc()) {
                    $entrada_hoje = strtotime($registro_hoje['momento_entrada']);
                    $saida_hoje = strtotime($registro_hoje['momento_saida']);
                    if ($saida_hoje > $entrada_hoje) {
                        $total_segundos_hoje += ($saida_hoje - $entrada_hoje);
                    }
                }
                $stmt_soma_hoje->close();
                if ($total_segundos_hoje >= 4 * 3600) {
                    $bloqueia_nova_entrada = true;
                }
            }
            if ($bloqueia_nova_entrada) {
                $erro = 'Você já completou 4 horas de trabalho hoje. Não é permitido registrar nova entrada.';
            } elseif ($registroAberto) {
                $erro = 'Você já possui uma entrada registrada sem saída.';
            } else {
                $sql_insert_entrada = "INSERT INTO registros_ponto (id_usuario, momento_entrada) VALUES (?, NOW())";
                $stmt_insert = $conexao->prepare($sql_insert_entrada);
                if ($stmt_insert) {
                    $stmt_insert->bind_param("i", $id_usuario_sessao);
                    if ($stmt_insert->execute()) {
                        $mensagem = 'Entrada registrada com sucesso!';
                        header("Location: index.php?msg=entradok");
                        exit();
                    } else {
                        $erro = 'Erro ao registrar entrada: ' . $stmt_insert->error;
                    }
                    $stmt_insert->close();
                } else {
                    $erro = 'Erro ao preparar para registrar entrada: ' . $conexao->error;
                }
            }
        }
        // --- REGISTRAR SAÍDA ---
        elseif ($acao === 'registrar_saida') {
            if (!$registroAberto) {
                $erro = 'Não há uma entrada registrada para efetuar uma saída.';
            } else {
                $sql_update_saida = "UPDATE registros_ponto SET momento_saida = NOW() WHERE id_registro = ?";
                $stmt_update = $conexao->prepare($sql_update_saida);
                if ($stmt_update) {
                    $stmt_update->bind_param("i", $registroAberto['id_registro']);
                    if ($stmt_update->execute()) {
                        $mensagem = 'Saída registrada com sucesso!';
                        header("Location: index.php?msg=saidok");
                        exit();
                    } else {
                        $erro = 'Erro ao registrar saída: ' . $stmt_update->error;
                    }
                    $stmt_update->close();
                } else {
                    $erro = 'Erro ao preparar para registrar saída: ' . $conexao->error;
                }
            }
        }
    } else {
        if (!empty($acao) && $acao !== 'login') {
            $erro = "Você precisa estar logado para realizar esta ação.";
        }
    }
}

// Processa mensagens da URL (após redirecionamento)
if(isset($_GET['msg'])){
    if($_GET['msg'] === 'entradok') $mensagem = 'Entrada registrada com sucesso!';
    if($_GET['msg'] === 'saidok') $mensagem = 'Saída registrada com sucesso!';
}
if(isset($_GET['erro']) && $_GET['erro'] === 'acesso_negado_admin'){
    $erro = 'Acesso negado ao painel administrativo. Você não tem permissão.';
}

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Ponto Eletrônico</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            width: 400px;
            margin: 60px auto;
            padding: 30px;
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 20px;
        }
        h2 {
            text-align: center;
            color: #333;
        }
        form {
            display: flex;
            flex-direction: column;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            margin-bottom: 5px;
            display: block;
            font-weight: bold;
        }
        input[type="text"],
        input[type="password"],
        button[type="submit"] {
            padding: 10px;
            margin-top: 10px;
            font-size: 16px;
        }
        input[type="text"],
        input[type="password"] {
            border: 1px solid #ccc;
            border-radius: 4px;
            width: 100%;
            box-sizing: border-box;
        }
        button[type="submit"] {
            background-color: #4285f4;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button[type="submit"]:hover {
            background-color: #3367d6;
        }
        .actions-form button {
            padding: 10px 15px;
            margin-top: 10px;
            font-size: 16px;
            background-color: #5cb85c;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin-right: 5px;
        }
        .actions-form button.logout {
            background-color: #d9534f;
        }
        .actions-form button:hover {
            opacity: 0.9;
        }
        .actions-form button:disabled {
            background-color: #ccc;
            cursor: not-allowed;
        }
        .mensagem {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
            text-align: center;
            color: white;
        }
        .mensagem.sucesso {
            background-color: #28a745;
            border: 1px solid #1e7e34;
        }
        .mensagem.erro {
            background-color: #dc3545;
            border: 1px solid #b02a37;
        }
        .status-ponto {
            margin-top: 20px;
            padding: 15px;
            background-color: #f8f8f8;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .status-ponto h3 {
             margin-top: 0;
             margin-bottom: 10px;
        }
        a {
            color: #4285f4;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Sistema de Ponto</h1>

        <?php if ($mensagem): ?>
            <p class="mensagem sucesso"><?php echo htmlspecialchars($mensagem); ?></p>
        <?php endif; ?>
        <?php if ($erro): ?>
            <p class="mensagem erro"><?php echo htmlspecialchars($erro); ?></p>
        <?php endif; ?>

        <?php if (!estaLogado()): ?>
            <h2>Login</h2>
            <form action="index.php" method="POST">
                <input type="hidden" name="acao" value="login">
                <div class="form-group">
                    <label for="usuario">Usuário:</label>
                    <input type="text" id="usuario" name="usuario" required>
                </div>
                <div class="form-group">
                    <label for="senha">Senha:</label>
                    <input type="password" id="senha" name="senha" required>
                </div>
                <button type="submit">Entrar</button>
            </form>
            <p style="text-align:center; margin-top:20px;">
                Não tem uma conta? <a href="cadastrar_usuario.php">Cadastre-se aqui</a>
            </p>
            <p style="text-align:center; font-size:0.9em; margin-top:10px;">
                <a href="solicitar_recuperacao.php">Esqueceu a senha?</a>
            </p>
            
            <!-- REMOVIDO O AVISO SOBRE IP_PERMITIDO -->

        <?php else: ?>
            <h2>Bem-vindo(a), <?php echo htmlspecialchars($_SESSION['nome_completo_usuario']); ?>!</h2>
            
            <?php if (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin'): ?>
                <p style="text-align:center; margin-bottom:15px;">
                    <a href="admin.php" style="padding:8px 15px; background-color:#5cb85c; color:white; border-radius:5px; text-decoration:none;">Acessar Painel Administrativo</a>
                </p>
            <?php endif; ?>

            <div class="actions-form">
                <form action="index.php" method="POST" style="display: inline-block;">
                    <input type="hidden" name="acao" value="registrar_entrada">
                    <!-- Condição do botão de entrada simplificada -->
                    <button type="submit" <?php echo $registroAberto ? 'disabled' : ''; ?>>
                        Registrar Entrada
                    </button>
                </form>

                <form action="index.php" method="POST" style="display: inline-block;">
                    <input type="hidden" name="acao" value="registrar_saida">
                    <!-- Condição do botão de saída simplificada -->
                    <button type="submit" <?php echo !$registroAberto ? 'disabled' : ''; ?>>
                        Registrar Saída
                    </button>
                </form>

                <form action="index.php" method="POST" style="display: inline-block;">
                    <input type="hidden" name="acao" value="logout">
                    <button type="submit" class="logout">Sair</button>
                </form>
            </div>

            <div class="status-ponto">
                <h3>Status do Ponto Hoje:</h3>
                <?php if ($registroAberto): ?>
                    <p><strong>Entrada Registrada:</strong> <?php echo date('d/m/Y H:i:s', strtotime($registroAberto['momento_entrada'])); ?></p>
                    <p style="color: green; font-weight:bold;">Ponto em aberto.</p>
                <?php elseif ($ultimoRegistroFechado): ?>
                    <p><strong>Última Entrada:</strong> <?php echo date('d/m/Y H:i:s', strtotime($ultimoRegistroFechado['momento_entrada'])); ?></p>
                    <p><strong>Última Saída:</strong> <?php echo date('d/m/Y H:i:s', strtotime($ultimoRegistroFechado['momento_saida'])); ?></p>
                    <p style="color: blue; font-weight:bold;">Ponto fechado. Pronto para nova entrada.</p>
                <?php else: ?>
                    <p>Nenhum registro de ponto encontrado para hoje.</p>
                <?php endif; ?>
            </div>
            
            <div class="status-ponto" style="margin-top: 15px; background-color: #e0f7fa;">
                <h3>Histórico Geral de Horas:</h3>
                <p>Total de horas de estágio já registradas: 
                    <strong style="font-size: 1.2em; color: #00796b;">
                        <?php echo $horas_historico_formatadas; ?> horas
                    </strong>
                </p>
            </div>

            <!-- REMOVIDA A EXIBIÇÃO DAS INFORMAÇÕES DE IP -->
            
            <p style="text-align:center; margin-top:20px;">
                <a href="historico_horas.php">Ver meu Histórico de Horas Detalhado</a>
            </p>
             <p class="mensagem erro" style="margin-top: 15px; background-color: #fff3cd; color: #856404; border-color: #ffeeba;">
                Qualquer dúvida por favor entrar em contato com o STI!
            </p>

        <?php endif; ?>
    </div>
</body>
</html>
<?php
// Fecha a conexão com o banco de dados ao final do script
if (isset($conexao)) {
    $conexao->close();
}
?>
