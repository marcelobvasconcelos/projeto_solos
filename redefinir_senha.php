if (empty($token_from_url) || empty($email_from_url)) {
    $mensagem_usuario = "Token ou e-mail inválido/ausente na URL.";
    $tipo_mensagem = 'erro';
} else {
    // 1. Buscar o id_usuario pelo email
    $id_usuario = null;
    $sql_get_user = "SELECT id_usuario FROM usuarios WHERE email = ?";
    $stmt_get_user = $conexao->prepare($sql_get_user);
    if ($stmt_get_user) {
        $stmt_get_user->bind_param("s", $email_from_url);
        $stmt_get_user->execute();
        $result_user = $stmt_get_user->get_result();
        if ($user_data = $result_user->fetch_assoc()) {
            $id_usuario = $user_data['id_usuario'];
        }
        $stmt_get_user->close();
    }

    if ($id_usuario) {
        // 2. Buscar o registro do token para este usuário
        $sql_valida_token = "SELECT id, token_hash, data_expiracao, utilizado 
                             FROM password_resets 
                             WHERE id_usuario = ? AND data_expiracao > NOW() AND utilizado = FALSE 
                             ORDER BY id DESC LIMIT 1"; // Pega o token mais recente não utilizado e não expirado
        
        $stmt_valida = $conexao->prepare($sql_valida_token);
        if ($stmt_valida) {
            $stmt_valida->bind_param("i", $id_usuario);
            $stmt_valida->execute();
            $resultado_token = $stmt_valida->get_result();

            if ($reset_info = $resultado_token->fetch_assoc()) {
                // 3. Verificar se o token da URL corresponde ao token_hash do banco
                if (password_verify($token_from_url, $reset_info['token_hash'])) {
                    $token_valido = true;
                    $hidden_token = $token_from_url; // Para passar no formulário POST
                    $hidden_email = $email_from_url; // Para passar no formulário POST
                    // $mensagem_usuario = "Token válido. Por favor, defina sua nova senha."; // Mensagem opcional aqui
                    // $tipo_mensagem = 'sucesso';
                } else {
                    $mensagem_usuario = "Token inválido ou expirado (código 2). Tente solicitar a recuperação novamente.";
                    $tipo_mensagem = 'erro';
                }
            } else {
                $mensagem_usuario = "Token inválido ou expirado (código 1). Tente solicitar a recuperação novamente.";
                $tipo_mensagem = 'erro';
            }
            $stmt_valida->close();
        } else {
            $mensagem_usuario = "Erro ao verificar o token. Tente novamente.";
            $tipo_mensagem = 'erro';
        }
    } else {
        $mensagem_usuario = "E-mail não encontrado ou link inválido.";
        $tipo_mensagem = 'erro';
    }
}


// Processar o formulário de nova senha
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['redefinir_senha_submit']) && $token_valido) {
    $nova_senha = $_POST['nova_senha'];
    $confirmar_nova_senha = $_POST['confirmar_nova_senha'];
    // Token e email virão dos campos hidden, que foram preenchidos se o token GET era válido
    $token_post = $_POST['token_valido_original']; 
    $email_post = $_POST['email_valido'];


    if (empty($nova_senha) || empty($confirmar_nova_senha)) {
        $mensagem_usuario = "Por favor, preencha ambos os campos de senha.";
        $tipo_mensagem = 'erro';
    } elseif ($nova_senha !== $confirmar_nova_senha) {
        $mensagem_usuario = "As novas senhas não coincidem.";
        $tipo_mensagem = 'erro';
    } else {
        // Revalidar o token e email para segurança extra antes de mudar a senha
        // (Esta lógica de validação de token já foi feita acima para exibir o formulário,
        // mas uma verificação rápida aqui não custa)
        $id_usuario_update = null;
        $sql_get_user_for_update = "SELECT id_usuario FROM usuarios WHERE email = ?";
        $stmt_get_user_for_update = $conexao->prepare($sql_get_user_for_update);
        $stmt_get_user_for_update->bind_param("s", $email_post);
        $stmt_get_user_for_update->execute();
        $result_user_update = $stmt_get_user_for_update->get_result();
        if ($user_data_update = $result_user_update->fetch_assoc()) {
            $id_usuario_update = $user_data_update['id_usuario'];
        }
        $stmt_get_user_for_update->close();

        $id_reset_entry = null;
        if ($id_usuario_update) {
            $sql_revalida_token = "SELECT id, token_hash FROM password_resets 
                                   WHERE id_usuario = ? AND data_expiracao > NOW() AND utilizado = FALSE 
                                   ORDER BY id DESC LIMIT 1";
            $stmt_revalida = $conexao->prepare($sql_revalida_token);
            $stmt_revalida->bind_param("i", $id_usuario_update);
            $stmt_revalida->execute();
            $res_revalida = $stmt_revalida->get_result();
            if ($reset_info_revalida = $res_revalida->fetch_assoc()) {
                if (password_verify($token_post, $reset_info_revalida['token_hash'])) {
                    $id_reset_entry = $reset_info_revalida['id']; // ID da entrada do token para marcar como utilizado
                }
            }
            $stmt_revalida->close();
        }

        if ($id_reset_entry && $id_usuario_update) {
            $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);

            // Atualizar senha do usuário
            $sql_update_senha = "UPDATE usuarios SET senha_hash = ? WHERE id_usuario = ?";
            $stmt_update_pwd = $conexao->prepare($sql_update_senha);
            $stmt_update_pwd->bind_param("si", $nova_senha_hash, $id_usuario_update);

            // Marcar token como utilizado
            $sql_update_token_usado = "UPDATE password_resets SET utilizado = TRUE WHERE id = ?";
            $stmt_token_usado = $conexao->prepare($sql_update_token_usado);
            $stmt_token_usado->bind_param("i", $id_reset_entry);

            if ($stmt_update_pwd->execute() && $stmt_token_usado->execute()) {
                $mensagem_usuario = "Sua senha foi redefinida com sucesso! Você já pode fazer login com a nova senha.";
                $tipo_mensagem = 'sucesso';
                $token_valido = false; // Impede que o formulário seja mostrado novamente
            } else {
                $mensagem_usuario = "Erro ao atualizar sua senha. Tente novamente.";
                $tipo_mensagem = 'erro';
            }
            $stmt_update_pwd->close();
            $stmt_token_usado->close();
        } else {
            $mensagem_usuario = "Link de redefinição inválido ou expirado (código 3). Por favor, solicite um novo link.";
            $tipo_mensagem = 'erro';
            $token_valido = false;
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
    <title>Redefinir Senha</title>
    <link rel="stylesheet" type="text/css" href="estilo.css"> </head>
<body>
    <div class="container">
        <h2>Redefinir Sua Senha</h2>

        <?php if (!empty($mensagem_usuario)): ?>
            <p class="mensagem <?php echo $tipo_mensagem; ?>"><?php echo htmlspecialchars($mensagem_usuario); ?></p>
        <?php endif; ?>

        <?php if ($token_valido && $tipo_mensagem !== 'sucesso'): // Só mostra o formulário se o token for válido e a senha ainda não foi redefinida com sucesso ?>
            <form action="redefinir_senha.php?token=<?php echo htmlspecialchars($hidden_token); ?>&email=<?php echo htmlspecialchars($hidden_email); ?>" method="POST">
                <input type="hidden" name="token_valido_original" value="<?php echo htmlspecialchars($hidden_token); ?>">
                <input type="hidden" name="email_valido" value="<?php echo htmlspecialchars($hidden_email); ?>">
                
                <div class="form-group">
                    <label for="nova_senha">Nova Senha:</label>
                    <input type="password" id="nova_senha" name="nova_senha" required>
                </div>
                <div class="form-group">
                    <label for="confirmar_nova_senha">Confirmar Nova Senha:</label>
                    <input type="password" id="confirmar_nova_senha" name="confirmar_nova_senha" required>
                </div>
                <button type="submit" name="redefinir_senha_submit">Redefinir Senha</button>
            </form>
        <?php elseif ($tipo_mensagem === 'sucesso'): ?>
            <p style="text-align:center; margin-top:20px;">
                <a href="ponto.php">Ir para a Página de Login</a>
            </p>
        <?php endif; ?>

        <?php if (!$token_valido && $tipo_mensagem === 'erro' && (strpos($mensagem_usuario, 'Token inválido ou expirado') !== false || strpos($mensagem_usuario, 'E-mail não encontrado') !== false)): ?>
             <p style="text-align:center; margin-top:20px;">
                <a href="solicitar_recuperacao.php">Solicitar novo link de recuperação</a>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>