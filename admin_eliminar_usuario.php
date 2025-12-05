<?php
session_start();

// Verifica se o utilizador está logado E se é um administrador
if (!isset($_SESSION['id_usuario']) || !isset($_SESSION['tipo_usuario']) || $_SESSION['tipo_usuario'] !== 'admin') {
    // Define uma mensagem de erro na sessão e redireciona
    $_SESSION['feedback_mensagem'] = "Acesso negado. Não tem permissão para realizar esta ação.";
    $_SESSION['feedback_tipo'] = "erro";
    header("Location: admin_gerenciar_usuarios.php"); // Ou para index.php se preferir
    exit();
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

// Verifica se um ID de utilizador foi passado pela URL e se é numérico
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id_utilizador_eliminar = intval($_GET['id']);

    // Medida de segurança: Impede que o administrador se auto-elimine
    if ($id_utilizador_eliminar == $_SESSION['id_usuario']) {
        $_SESSION['feedback_mensagem'] = "Não pode eliminar a sua própria conta de administrador.";
        $_SESSION['feedback_tipo'] = "erro";
        header("Location: admin_gerenciar_usuarios.php");
        exit();
    }

    // Opcional: Verificar se o utilizador a ser eliminado é o último admin
    // Esta lógica pode ser mais complexa e depende dos seus requisitos.
    // Por exemplo, contar quantos admins existem. Se for o último, impedir.
    // $sql_check_last_admin = "SELECT COUNT(*) as total_admins FROM usuarios WHERE tipo_usuario = 'admin'";
    // $res_check_last_admin = $conexao->query($sql_check_last_admin);
    // $row_check_last_admin = $res_check_last_admin->fetch_assoc();
    // if ($row_check_last_admin['total_admins'] <= 1) {
    //     $sql_get_user_type = "SELECT tipo_usuario FROM usuarios WHERE id_usuario = ?";
    //     $stmt_get_type = $conexao->prepare($sql_get_user_type);
    //     $stmt_get_type->bind_param("i", $id_utilizador_eliminar);
    //     $stmt_get_type->execute();
    //     $res_get_type = $stmt_get_type->get_result();
    //     $user_to_delete_type = $res_get_type->fetch_assoc();
    //     $stmt_get_type->close();
    //     if ($user_to_delete_type && $user_to_delete_type['tipo_usuario'] === 'admin') {
    //         $_SESSION['feedback_mensagem'] = "Não pode eliminar o último administrador do sistema.";
    //         $_SESSION['feedback_tipo'] = "erro";
    //         header("Location: admin_gerenciar_usuarios.php");
    //         exit();
    //     }
    // }


    // Prepara a instrução SQL para eliminar o utilizador
    // Devido ao ON DELETE CASCADE nas chaves estrangeiras das tabelas
    // registros_ponto e password_resets, os registos relacionados
    // nessas tabelas serão eliminados automaticamente.
    $sql_delete = "DELETE FROM usuarios WHERE id_usuario = ?";
    $stmt_delete = $conexao->prepare($sql_delete);

    if ($stmt_delete) {
        $stmt_delete->bind_param("i", $id_utilizador_eliminar);

        if ($stmt_delete->execute()) {
            if ($stmt_delete->affected_rows > 0) {
                $_SESSION['feedback_mensagem'] = "Utilizador eliminado com sucesso!";
                $_SESSION['feedback_tipo'] = "sucesso";
            } else {
                $_SESSION['feedback_mensagem'] = "Utilizador não encontrado ou já tinha sido eliminado.";
                $_SESSION['feedback_tipo'] = "erro";
            }
        } else {
            $_SESSION['feedback_mensagem'] = "Erro ao tentar eliminar o utilizador: " . $stmt_delete->error;
            $_SESSION['feedback_tipo'] = "erro";
        }
        $stmt_delete->close();
    } else {
        $_SESSION['feedback_mensagem'] = "Erro ao preparar a operação de eliminação: " . $conexao->error;
        $_SESSION['feedback_tipo'] = "erro";
    }
} else {
    // ID inválido ou não fornecido
    $_SESSION['feedback_mensagem'] = "ID de utilizador inválido ou não fornecido para eliminação.";
    $_SESSION['feedback_tipo'] = "erro";
}

$conexao->close();

// Redireciona de volta para a página de gestão de utilizadores
header("Location: admin_gerenciar_usuarios.php");
exit();
?>
