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
$mensagem_usuario_feedback = '';
$tipo_mensagem_feedback = '';
$utilizador_para_editar = null;
$id_utilizador_editar = null;

// Verifica se um ID de utilizador foi passado pela URL
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_utilizador_editar = intval($_GET['id']);

    // Busca os dados do utilizador a ser editado
    $sql_busca = "SELECT id_usuario, nome_completo, usuario, email, tipo_usuario FROM usuarios WHERE id_usuario = ?";
    $stmt_busca = $conexao->prepare($sql_busca);
    if ($stmt_busca) {
        $stmt_busca->bind_param("i", $id_utilizador_editar);
        $stmt_busca->execute();
        $resultado = $stmt_busca->get_result();
        if ($resultado->num_rows === 1) {
            $utilizador_para_editar = $resultado->fetch_assoc();
        } else {
            $_SESSION['feedback_mensagem'] = "Utilizador não encontrado para edição.";
            $_SESSION['feedback_tipo'] = "erro";
            header("Location: admin_gerenciar_usuarios.php");
            exit();
        }
        $stmt_busca->close();
    } else {
        $_SESSION['feedback_mensagem'] = "Erro ao preparar para buscar utilizador.";
        $_SESSION['feedback_tipo'] = "erro";
        header("Location: admin_gerenciar_usuarios.php");
        exit();
    }
} else {
    $_SESSION['feedback_mensagem'] = "ID de utilizador inválido ou não fornecido para edição.";
    $_SESSION['feedback_tipo'] = "erro";
    header("Location: admin_gerenciar_usuarios.php");
    exit();
}


// Processar o formulário de edição quando enviado
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['editar_utilizador'])) {
    $id_utilizador_post = $_POST['id_usuario_hidden'] ?? null; 

    if ($id_utilizador_post != $id_utilizador_editar) {
        $_SESSION['feedback_mensagem'] = "Erro de inconsistência de ID ao editar.";
        $_SESSION['feedback_tipo'] = "erro";
        header("Location: admin_gerenciar_usuarios.php");
        exit();
    }

    $nome_completo_post = trim($_POST['nome_completo']);
    $usuario_post = trim($_POST['usuario']);
    $email_post = trim($_POST['email']);
    $tipo_usuario_post = $_POST['tipo_usuario'];
    $nova_senha_post = $_POST['nova_senha'];
    $confirmar_nova_senha_post = $_POST['confirmar_nova_senha'];


    if (empty($nome_completo_post) || empty($usuario_post) || empty($email_post) || empty($tipo_usuario_post)) {
        $mensagem_usuario_feedback = "Todos os campos (exceto nova senha) são obrigatórios.";
        $tipo_mensagem_feedback = 'erro';
    } elseif (!filter_var($email_post, FILTER_VALIDATE_EMAIL)) {
        $mensagem_usuario_feedback = "Formato de e-mail inválido.";
        $tipo_mensagem_feedback = 'erro';
    } elseif (!in_array($tipo_usuario_post, ['admin', 'estagiario'])) {
        $mensagem_usuario_feedback = "Tipo de utilizador inválido.";
        $tipo_mensagem_feedback = 'erro';
    } elseif (!empty($nova_senha_post) && $nova_senha_post !== $confirmar_nova_senha_post) {
        $mensagem_usuario_feedback = "As novas senhas não coincidem.";
        $tipo_mensagem_feedback = 'erro';
    } else {
        $sql_check_duplicidade = "SELECT id_usuario FROM usuarios WHERE (usuario = ? OR email = ?) AND id_usuario != ?";
        $stmt_check = $conexao->prepare($sql_check_duplicidade);
        $stmt_check->bind_param("ssi", $usuario_post, $email_post, $id_utilizador_editar);
        $stmt_check->execute();
        $stmt_check->store_result();

        if ($stmt_check->num_rows > 0) {
            $mensagem_usuario_feedback = "O nome de utilizador ou e-mail fornecido já está em uso por outro utilizador.";
            $tipo_mensagem_feedback = 'erro';
        } else {
            $campos_para_atualizar = [];
            $tipos_bind = "";
            $valores_bind = [];

            $campos_para_atualizar[] = "nome_completo = ?";
            $tipos_bind .= "s";
            $valores_bind[] = $nome_completo_post;

            $campos_para_atualizar[] = "usuario = ?";
            $tipos_bind .= "s";
            $valores_bind[] = $usuario_post;
            
            $campos_para_atualizar[] = "email = ?";
            $tipos_bind .= "s";
            $valores_bind[] = $email_post;
            
            $campos_para_atualizar[] = "tipo_usuario = ?";
            $tipos_bind .= "s";
            $valores_bind[] = $tipo_usuario_post;

            if (!empty($nova_senha_post)) {
                $senha_hash_post = password_hash($nova_senha_post, PASSWORD_DEFAULT);
                $campos_para_atualizar[] = "senha_hash = ?";
                $tipos_bind .= "s";
                $valores_bind[] = $senha_hash_post;
            }

            if (empty($mensagem_usuario_feedback)) {
                $sql_update = "UPDATE usuarios SET " . implode(", ", $campos_para_atualizar) . " WHERE id_usuario = ?";
                $tipos_bind .= "i"; 
                $valores_bind[] = $id_utilizador_editar;

                $stmt_update = $conexao->prepare($sql_update);
                
                if ($stmt_update) {
                    $stmt_update->bind_param($tipos_bind, ...$valores_bind);

                    if ($stmt_update->execute()) {
                        $_SESSION['feedback_mensagem'] = "Dados do utilizador atualizados com sucesso!";
                        $_SESSION['feedback_tipo'] = "sucesso";
                        if ($_SESSION['id_usuario'] == $id_utilizador_editar) {
                            $_SESSION['usuario_logado'] = $usuario_post;
                            $_SESSION['nome_completo_usuario'] = $nome_completo_post;
                            if ($utilizador_para_editar['tipo_usuario'] !== $tipo_usuario_post) {
                                $_SESSION['tipo_usuario'] = $tipo_usuario_post;
                            }
                        }
                        header("Location: admin_gerenciar_usuarios.php");
                        exit();
                    } else {
                        $mensagem_usuario_feedback = "Erro ao atualizar dados do utilizador: " . $stmt_update->error;
                        $tipo_mensagem_feedback = 'erro';
                    }
                    $stmt_update->close();
                } else {
                    $mensagem_usuario_feedback = "Erro ao preparar a atualização: " . $conexao->error;
                    $tipo_mensagem_feedback = 'erro';
                }
            }
        }
        $stmt_check->close();
        if ($tipo_mensagem_feedback === 'erro' && $id_utilizador_editar) {
             $stmt_recarga = $conexao->prepare("SELECT id_usuario, nome_completo, usuario, email, tipo_usuario FROM usuarios WHERE id_usuario = ?");
             $stmt_recarga->bind_param("i", $id_utilizador_editar);
             $stmt_recarga->execute();
             $res_recarga = $stmt_recarga->get_result();
             $utilizador_para_editar = $res_recarga->fetch_assoc(); // Atualiza os dados para o formulário
             $stmt_recarga->close();
        }
    }
}

$conexao->close();

if (!$utilizador_para_editar) {
    echo "<p>Erro: Utilizador não encontrado ou ID inválido.</p>";
    echo "<a href='admin_gerenciar_usuarios.php'>Voltar</a>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Utilizador - <?php echo htmlspecialchars($utilizador_para_editar['nome_completo']); ?></title>
    <link rel="stylesheet" type="text/css" href="estilo.css">
    <style>
        /* Estilos específicos para esta página de edição, complementando estilo.css */
        .container {
            max-width: 600px; /* Um pouco mais largo para formulários de edição */
        }

        label {
            display: block;
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
            font-size: 0.9em;
        }

        input[type="text"],
        input[type="password"],
        input[type="email"],
        select { /* Estilo unificado para campos de formulário */
            width: 100%;
            padding: 12px;
            border: 1px solid #ced4da;
            border-radius: 5px;
            font-size: 1em;
            margin-bottom: 5px; /* Pequena margem abaixo de cada input/select */
            box-sizing: border-box; /* Importante para o padding não estourar a largura */
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        input[type="text"]:focus,
        input[type="password"]:focus,
        input[type="email"]:focus,
        select:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
            outline: none;
        }
        
        select {
             appearance: none; /* Remove a aparência padrão do select em alguns navegadores */
            -webkit-appearance: none;
            -moz-appearance: none;
            background-image: url('data:image/svg+xml;charset=US-ASCII,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%22292.4%22%20height%3D%22292.4%22%3E%3Cpath%20fill%3D%22%23007bff%22%20d%3D%22M287%2069.4a17.6%2017.6%200%200%200-13-5.4H18.4c-5%200-9.3%201.8-12.9%205.4A17.6%2017.6%200%200%200%200%2082.2c0%205%201.8%209.3%205.4%2012.9l128%20127.9c3.6%203.6%207.8%205.4%2012.8%205.4s9.2-1.8%2012.8-5.4L287%2095c3.5-3.5%205.4-7.8%205.4-12.8%200-5-1.9-9.2-5.5-12.8z%22%2F%3E%3C%2Fsvg%3E');
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 10px;
            padding-right: 30px; /* Espaço para a seta do select */
        }

        button[type="submit"] { /* Estilo para o botão principal de submissão */
            width: 100%;
            padding: 12px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            font-weight: 500;
            transition: background-color 0.2s ease;
            margin-top: 10px;
        }

        button[type="submit"]:hover {
            background-color: #0056b3;
        }

        .button-cancelar { /* Classe para o botão de cancelar/voltar */
            display: inline-block; /* Para que o text-align:center do pai funcione */
            width: auto;
            padding: 10px 20px;
            background-color: #6c757d; /* Cinza */
            color: white;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            font-size: 1em;
            font-weight: 500;
            transition: background-color 0.2s ease;
            margin-top: 5px; /* Ajuste se necessário */
        }
        .button-cancelar:hover {
            background-color: #5a6268;
        }

        hr {
            border: 0;
            height: 1px;
            background-color: #e0e0e0;
            margin: 25px 0;
        }
        .nota-senha {
            font-size:0.9em;
            color:#555;
            margin-bottom: 15px;
        }
        /* Mensagens de feedback */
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
    </style>
</head>
<body>
    <div class="container">
        <h1>Painel Administrativo</h1>
        <h2>Editar Utilizador: <?php echo htmlspecialchars($utilizador_para_editar['nome_completo']); ?></h2>

        <?php if (!empty($mensagem_usuario_feedback)): ?>
            <p class="mensagem <?php echo htmlspecialchars($tipo_mensagem_feedback); ?>"><?php echo htmlspecialchars($mensagem_usuario_feedback); ?></p>
        <?php endif; ?>

        <form action="admin_editar_usuario.php?id=<?php echo $id_utilizador_editar; ?>" method="POST">
            <input type="hidden" name="id_usuario_hidden" value="<?php echo $utilizador_para_editar['id_usuario']; ?>">

            <div class="form-group">
                <label for="nome_completo">Nome Completo:</label>
                <input type="text" id="nome_completo" name="nome_completo" value="<?php echo htmlspecialchars($utilizador_para_editar['nome_completo']); ?>" required>
            </div>

            <div class="form-group">
                <label for="usuario">Utilizador (para login):</label>
                <input type="text" id="usuario" name="usuario" value="<?php echo htmlspecialchars($utilizador_para_editar['usuario']); ?>" required>
            </div>

            <div class="form-group">
                <label for="email">E-mail:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($utilizador_para_editar['email']); ?>" required>
            </div>

            <div class="form-group">
                <label for="tipo_usuario">Tipo de Utilizador:</label>
                <select id="tipo_usuario" name="tipo_usuario" required>
                    <option value="estagiario" <?php echo ($utilizador_para_editar['tipo_usuario'] === 'estagiario') ? 'selected' : ''; ?>>Estagiário</option>
                    <option value="admin" <?php echo ($utilizador_para_editar['tipo_usuario'] === 'admin') ? 'selected' : ''; ?>>Administrador</option>
                </select>
            </div>
            
            <hr>
            <p class="nota-senha">Deixe os campos de senha em branco para não alterar a senha atual.</p>
            
            <div class="form-group">
                <label for="nova_senha">Nova Senha (opcional):</label>
                <input type="password" id="nova_senha" name="nova_senha">
            </div>
            
            <div class="form-group">
                <label for="confirmar_nova_senha">Confirmar Nova Senha (se preenchida acima):</label>
                <input type="password" id="confirmar_nova_senha" name="confirmar_nova_senha">
            </div>

            <button type="submit" name="editar_utilizador">Guardar Alterações</button>
        </form>

        <p style="text-align:center; margin-top:30px;">
            <a href="admin_gerenciar_usuarios.php" class="button-cancelar">Cancelar e Voltar</a>
        </p>
    </div>
</body>
</html>
