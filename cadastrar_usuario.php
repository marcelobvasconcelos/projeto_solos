<?php
// Habilitar exibição de erros para depuração
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Desativar report de exceções do mysqli para tratar manualmente ou usar try-catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$status_mensagem = '';
$status_tipo = ''; // 'sucesso' ou 'erro'

$servidor = "localhost";
$db_usuario = "frequencia";
$db_senha = "frequencia@PONTO25";
$nome_banco = "projeto_solos";

try {
    $conexao = new mysqli($servidor, $db_usuario, $db_senha, $nome_banco);
} catch (mysqli_sql_exception $e) {
    die("<h1>Erro Fatal na Conexão</h1><p>Não foi possível conectar ao banco de dados.</p><p><strong>Erro:</strong> " . $e->getMessage() . "</p>");
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cadastrar'])) {
    $nome_completo = trim($_POST['nome_completo']);
    $usuario = trim($_POST['usuario']);
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];
    $confirmar_senha = $_POST['confirmar_senha'];

    if (empty($nome_completo) || empty($usuario) || empty($email) || empty($senha) || empty($confirmar_senha)) {
        $status_mensagem = 'Por favor, preencha todos os campos.';
        $status_tipo = 'erro';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $status_mensagem = 'Formato de e-mail inválido.';
        $status_tipo = 'erro';
    } elseif ($senha !== $confirmar_senha) {
        $status_mensagem = 'As senhas não coincidem.';
        $status_tipo = 'erro';
    } else {
        // Verifica se o usuário ou e-mail já existem
        $sql_verif = "SELECT id_usuario FROM usuarios WHERE usuario = ? OR email = ?";
        $stmt_verif = $conexao->prepare($sql_verif);
        $stmt_verif->bind_param("ss", $usuario, $email);
        $stmt_verif->execute();
        $stmt_verif->store_result();

        if ($stmt_verif->num_rows > 0) {
            // Para ser mais específico, você poderia fazer duas queries separadas
            // ou buscar qual campo coincidiu. Por simplicidade, uma mensagem genérica:
            $status_mensagem = 'Nome de usuário ou e-mail já cadastrado.';
            $status_tipo = 'erro';
        } else {
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
            $sql_insert = "INSERT INTO usuarios (nome_completo, usuario, email, senha_hash) VALUES (?, ?, ?, ?)";
            $stmt_insert = $conexao->prepare($sql_insert);

            if ($stmt_insert) {
                $stmt_insert->bind_param("ssss", $nome_completo, $usuario, $email, $senha_hash);
                if ($stmt_insert->execute()) {
                    $status_mensagem = 'Usuário cadastrado com sucesso! Você já pode fazer o login.';
                    $status_tipo = 'sucesso';
                    // Limpar campos do formulário após sucesso (opcional, mas bom para UX)
                    // $_POST = array(); // Descomente se quiser limpar o formulário
                } else {
                    $status_mensagem = 'Erro ao cadastrar usuário: ' . $stmt_insert->error;
                    $status_tipo = 'erro';
                }
                $stmt_insert->close();
            } else {
                $status_mensagem = 'Erro ao preparar o cadastro: ' . $conexao->error;
                $status_tipo = 'erro';
            }
        }
        $stmt_verif->close();
    }
}
$conexao->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro de Novo Usuário</title>
    <style>
    /* Reset básico e box-sizing */
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; /* Fonte limpa */
        background-color: #f0f2f5; /* Fundo suave */
        color: #333;
        line-height: 1.6;
        display: flex; /* Para centralizar o container verticalmente se a página for curta */
        flex-direction: column; /* Para centralizar o container verticalmente se a página for curta */
        align-items: center; /* Para centralizar o container horizontalmente */
        min-height: 100vh; /* Garante que o body ocupe pelo menos toda a altura da tela */
        padding: 20px; /* Espaçamento nas laterais da página */
    }

    .container {
        width: 100%;
        max-width: 450px; /* Largura máxima para o formulário */
        margin: 20px auto; /* Centraliza e adiciona margem no topo/baixo */
        padding: 30px;
        background-color: #ffffff;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        border: 1px solid #dfe4ea;
    }

    h1, h2 {
        text-align: center;
        color: #1e2a38; /* Cor escura para títulos */
        margin-bottom: 25px;
    }

    h1 {
        font-size: 1.8em;
        margin-bottom: 15px;
    }

    h2 {
        font-size: 1.5em;
    }

    .form-group {
        margin-bottom: 20px; /* Espaçamento consistente entre grupos de formulário */
    }

    label {
        display: block; /* Faz o label ocupar a linha inteira */
        font-weight: 600;
        color: #495057;
        margin-bottom: 8px; /* Espaço entre o label e o input */
        font-size: 0.9em;
    }

    input[type="text"],
    input[type="password"],
    input[type="email"] { /* Adicionado input de email */
        width: 100%; /* Ocupa toda a largura disponível no .form-group */
        padding: 12px;
        border: 1px solid #ced4da;
        border-radius: 5px;
        font-size: 1em;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    input[type="text"]:focus,
    input[type="password"]:focus,
    input[type="email"]:focus {
        border-color: #007bff; /* Destaque azul no foco */
        box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
        outline: none;
    }

    button[type="submit"], /* Aplicar a botões de submit especificamente */
    .button-ponto { /* Classe genérica para outros botões se necessário */
        width: 100%; /* Botão ocupa largura total */
        padding: 12px;
        background-color: #007bff; /* Azul primário */
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 1em;
        font-weight: 500;
        transition: background-color 0.2s ease;
        margin-top: 10px; /* Espaço acima do botão principal do formulário */
    }

    button[type="submit"]:hover,
    .button-ponto:hover {
        background-color: #0056b3; /* Azul mais escuro no hover */
    }

    button:disabled { /* Estilo para botões desabilitados */
        background-color: #a0c7e8;
        cursor: not-allowed;
        opacity: 0.7;
    }

    /* Estilos para botões de ação na tela de ponto logado (Registrar Entrada/Saída/Sair) */
    .actions-form form { /* Para formulários inline-block dos botões de ponto */
        display: inline-block;
        margin-right: 5px; /* Pequeno espaço entre os botões */
    }
    .actions-form button { /* Aplicar a todos os botões dentro de .actions-form */
        width: auto; /* Permite que os botões tenham larguras diferentes baseadas no texto */
        padding: 10px 15px;
        margin-top: 0; /* Remove margem do topo se estiverem inline */
    }

    button.logout { /* Estilo específico para o botão de logout */
        background-color: #6c757d;
    }
    button.logout:hover {
        background-color: #5a6268;
    }


    .mensagem {
        padding: 12px 15px;
        margin-bottom: 20px;
        border-radius: 5px;
        text-align: center;
        color: white;
        font-weight: 500;
        border: 1px solid transparent;
    }

    .mensagem.sucesso {
        background-color: #28a745;
        border-color: #1e7e34;
    }

    .mensagem.erro {
        background-color: #dc3545;
        border-color: #b02a37;
    }

    .status-ponto {
        margin-top: 25px;
        padding: 18px;
        background-color: #f8f9fa;
        border-radius: 5px;
        border: 1px solid #e9ecef;
    }

    .status-ponto h3 {
        margin-top: 0;
        margin-bottom: 15px;
        color: #343a40;
        font-size: 1.1em;
    }

    .status-ponto p {
        margin: 8px 0;
        line-height: 1.7;
        color: #495057;
    }

    .ip-info {
        font-size: 0.85em;
        color: #6c757d;
        text-align: center;
        margin-top: 15px;
        padding-top: 10px;
        border-top: 1px solid #e9ecef;
    }

    a {
        color: #007bff;
        text-decoration: none;
    }

    a:hover {
        text-decoration: underline;
        color: #0056b3;
    }
    </style>
</head>
<body>
    <div class="container">
        <h2>Cadastro de Novo Usuário</h2>

        <?php if (!empty($status_mensagem)): ?>
            <p class="mensagem <?php echo $status_tipo; ?>"><?php echo htmlspecialchars($status_mensagem); ?></p>
        <?php endif; ?>

        <p style="text-align:center; font-size:0.8em; color:#666;">Conectado ao banco: <strong><?php echo htmlspecialchars($nome_banco); ?></strong></p>

        <form action="cadastrar_usuario.php" method="POST">
            <div class="form-group">
                <label for="nome_completo">Nome Completo:</label>
                <input type="text" id="nome_completo" name="nome_completo" value="<?php echo isset($_POST['nome_completo']) && $status_tipo==='erro' ? htmlspecialchars($_POST['nome_completo']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="usuario">Usuário (para login):</label>
                <input type="text" id="usuario" name="usuario" value="<?php echo isset($_POST['usuario']) && $status_tipo==='erro' ? htmlspecialchars($_POST['usuario']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="email">E-mail:</label>
                <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) && $status_tipo==='erro' ? htmlspecialchars($_POST['email']) : ''; ?>" required>
            </div>
            <div class="form-group">
                <label for="senha">Senha:</label>
                <input type="password" id="senha" name="senha" required>
            </div>
            <div class="form-group">
                <label for="confirmar_senha">Confirmar Senha:</label>
                <input type="password" id="confirmar_senha" name="confirmar_senha" required>
            </div>
            <button type="submit" name="cadastrar">Cadastrar</button>
        </form>
        <p style="text-align:center; margin-top:20px;">
            Já tem uma conta? <a href="index.php">Voltar para Login</a>
        </p>
    </div>
</body>
</html>