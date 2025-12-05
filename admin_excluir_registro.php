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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_usuario'], $_POST['momento_entrada'], $_POST['momento_saida'])) {
    $id_usuario = intval($_POST['id_usuario']);
    $momento_entrada = $_POST['momento_entrada'];

    // Exclui o registro de ponto com base no id_usuario, momento_entrada e momento_saida
    $sql = "DELETE FROM registros_ponto WHERE id_usuario = ? AND momento_entrada = ? AND momento_saida = ? LIMIT 1";
    $stmt = $conexao->prepare($sql);
    if ($stmt) {
        $stmt->bind_param("iss", $id_usuario, $momento_entrada, $momento_saida);
        if ($stmt->execute()) {
            $_SESSION['feedback_mensagem'] = "Registro excluído com sucesso.";
            $_SESSION['feedback_tipo'] = "sucesso";
        } else {
            $_SESSION['feedback_mensagem'] = "Erro ao excluir o registro.";
            $_SESSION['feedback_tipo'] = "erro";
        }
        $stmt->close();
    } else {
        $_SESSION['feedback_mensagem'] = "Erro ao preparar a exclusão.";
        $_SESSION['feedback_tipo'] = "erro";
    }
    $conexao->close();
    header("Location: admin_controle_frequencia.php?id_usuario=" . $id_usuario);
    exit();
} else {
    $_SESSION['feedback_mensagem'] = "Dados insuficientes para exclusão.";
    $_SESSION['feedback_tipo'] = "erro";
    header("Location: admin_visualizar_pontos.php");
    exit();
}
