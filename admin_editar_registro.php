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

// Verifica se os dados necessários foram enviados
if (!isset($_POST['id_usuario'], $_POST['registro_index'], $_POST['momento_entrada'], $_POST['momento_saida'])) {
    $_SESSION['feedback_mensagem'] = "Dados incompletos para edição do registro.";
    $_SESSION['feedback_tipo'] = "erro";
    header("Location: admin_visualizar_pontos.php");
    exit();
}

$id_usuario = intval($_POST['id_usuario']);
$registro_index = intval($_POST['registro_index']);
$momento_entrada = $_POST['momento_entrada'];
$momento_saida = $_POST['momento_saida'];

// Buscar o registro original para obter a chave primária
$sql_busca = "SELECT id_registro FROM registros_ponto WHERE id_usuario = ? AND momento_saida IS NOT NULL ORDER BY momento_entrada DESC LIMIT 1 OFFSET ?";
$stmt_busca = $conexao->prepare($sql_busca);
if ($stmt_busca) {
    $stmt_busca->bind_param("ii", $id_usuario, $registro_index);
    $stmt_busca->execute();
    $resultado = $stmt_busca->get_result();
    if ($row = $resultado->fetch_assoc()) {
        $id_registro = $row['id_registro'];
        // Atualizar o registro
        $sql_update = "UPDATE registros_ponto SET momento_entrada = ?, momento_saida = ?, observacoes = ? WHERE id_registro = ?";
        $stmt_update = $conexao->prepare($sql_update);
        if ($stmt_update) {
            $stmt_update->bind_param("sssi", $momento_entrada, $momento_saida, $observacoes, $id_registro);
            if ($stmt_update->execute()) {
                $_SESSION['feedback_mensagem'] = "Registro atualizado com sucesso.";
                $_SESSION['feedback_tipo'] = "sucesso";
            } else {
                $_SESSION['feedback_mensagem'] = "Erro ao atualizar o registro.";
                $_SESSION['feedback_tipo'] = "erro";
            }
            $stmt_update->close();
        } else {
            $_SESSION['feedback_mensagem'] = "Erro ao preparar atualização.";
            $_SESSION['feedback_tipo'] = "erro";
        }
    } else {
        $_SESSION['feedback_mensagem'] = "Registro não encontrado.";
        $_SESSION['feedback_tipo'] = "erro";
    }
    $stmt_busca->close();
} else {
    $_SESSION['feedback_mensagem'] = "Erro ao buscar registro.";
    $_SESSION['feedback_tipo'] = "erro";
}
$conexao->close();
header("Location: admin_controle_frequencia.php?id_usuario=" . $id_usuario);
exit();
