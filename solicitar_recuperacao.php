    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem_usuario = "Formato de e-mail inválido.";
        $tipo_mensagem = 'erro';
    } else {
        // Verificar se o e-mail existe na tabela de usuários
        $sql_busca_usuario = "SELECT id_usuario FROM usuarios WHERE email = ?";
        $stmt_busca = $conexao->prepare($sql_busca_usuario);
        if ($stmt_busca) {
            $stmt_busca->bind_param("s", $email);
            $stmt_busca->execute();
            $resultado = $stmt_busca->get_result();

            if ($usuario_encontrado = $resultado->fetch_assoc()) {
                $id_usuario = $usuario_encontrado['id_usuario'];

                // Gerar um token seguro
                $token_original = bin2hex(random_bytes(32)); // Token de 64 caracteres hexadecimais
                $token_hash_para_db = password_hash($token_original, PASSWORD_DEFAULT); // Hash do token para o DB

                // Definir data de expiração (ex: 1 hora a partir de agora)
                $data_expiracao = date('Y-m-d H:i:s', strtotime('+1 hour'));

                // Inserir o token na tabela password_resets
                // Primeiro, vamos deletar tokens antigos não utilizados para este usuário, para evitar acúmulo
                $sql_delete_old_tokens = "DELETE FROM password_resets WHERE id_usuario = ?";
                $stmt_delete = $conexao->prepare($sql_delete_old_tokens);
                if($stmt_delete){
                    $stmt_delete->bind_param("i", $id_usuario);
                    $stmt_delete->execute();
                    $stmt_delete->close();
                }


                $sql_insert_token = "INSERT INTO password_resets (id_usuario, token_hash, data_expiracao) VALUES (?, ?, ?)";
                $stmt_insert = $conexao->prepare($sql_insert_token);
                if ($stmt_insert) {
                    $stmt_insert->bind_param("iss", $id_usuario, $token_hash_para_db, $data_expiracao);
                    if ($stmt_insert->execute()) {
                        // **SIMULAÇÃO DE ENVIO DE E-MAIL**
                        // Em um sistema real, aqui você enviaria um e-mail para $email
                        // contendo o link com o $token_original (não o hash).
                        $link_base = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']);
                        if (substr($link_base, -1) !== '/') {
                             $link_base .= '/';
                        }
                        $link_redefinicao_para_teste = $link_base . "redefinir_senha.php?token=" . urlencode($token_original) . "&email=" . urlencode($email);

                        $mensagem_usuario = "Se um usuário com este e-mail existir em nosso sistema, um link para redefinição de senha foi 'enviado'.";
                        $tipo_mensagem = 'sucesso';
                        // NÃO ENVIAMOS E-MAIL REAL NESTE EXEMPLO COM XAMPP SEM CONFIGURAÇÃO.
                        // O link será exibido abaixo para fins de teste.
                    } else {
                        $mensagem_usuario = "Erro ao tentar gerar o link de redefinição. Tente novamente.";
                        $tipo_mensagem = 'erro';
                    }
                    $stmt_insert->close();
                } else {
                    $mensagem_usuario = "Erro ao preparar para salvar o token. Tente novamente.";
                    $tipo_mensagem = 'erro';
                }
            } else {
                // E-mail não encontrado, mas mostramos uma mensagem genérica por segurança
                // para não revelar quais e-mails estão ou não cadastrados.
                $mensagem_usuario = "Se um usuário com este e-mail existir em nosso sistema, um link para redefinição de senha foi 'enviado'.";
                $tipo_mensagem = 'sucesso'; // Mesmo se não encontrado, para não vazar informação.
            }
            $stmt_busca->close();
        } else {
            $mensagem_usuario = "Erro ao verificar o e-mail. Tente novamente.";
            $tipo_mensagem = 'erro';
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
    <title>Recuperar Senha</title>
    <link rel="stylesheet" type="text/css" href="estilo.css"> </head>
<body>
    <div class="container">
        <h2>Recuperar Senha</h2>
        <p>Por favor, informe o seu endereço de e-mail cadastrado. Se ele constar em nosso sistema, enviaremos (simularemos o envio) um link para você criar uma nova senha.</p>

        <?php if (!empty($mensagem_usuario)): ?>
            <p class="mensagem <?php echo $tipo_mensagem; ?>"><?php echo htmlspecialchars($mensagem_usuario); ?></p>
        <?php endif; ?>

        <?php if (!empty($link_redefinicao_para_teste) && $tipo_mensagem === 'sucesso'): ?>
            <div style="padding:10px; border:1px solid #ccc; margin-top:15px; background-color:#f9f9f9;">
                <p><strong>Link para Teste de Redefinição de Senha (Simulação de E-mail):</strong></p>
                <p>Em um sistema real, este link seria enviado para o seu e-mail.</p>
                <p><a href="<?php echo htmlspecialchars($link_redefinicao_para_teste); ?>"><?php echo htmlspecialchars($link_redefinicao_para_teste); ?></a></p>
                <p><em>Copie e cole este link no seu navegador para continuar o processo.</em></p>
            </div>
        <?php endif; ?>

        <form action="solicitar_recuperacao.php" method="POST" style="margin-top: 20px;">
            <div class="form-group">
                <label for="email">Seu E-mail:</label>
                <input type="email" id="email" name="email" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
            </div>
            <button type="submit" name="solicitar">Enviar Link de Recuperação</button>
        </form>
        <p style="text-align:center; margin-top:20px;">
            <a href="ponto.php">Voltar para Login</a>
        </p>
    </div>
</body>
</html>