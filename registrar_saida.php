<?php
// registrar_saida.php
session_start();
header('Content-Type: application/json');

$servidor = "localhost";
$db_usuario = "frequencia";
$db_senha = "frequencia@PONTO25";
$nome_banco = "projeto_solos";
$conexao = new mysqli($servidor, $db_usuario, $db_senha, $nome_banco);
if ($conexao->connect_error) {
    die(json_encode(['sucesso' => false, 'erro' => 'Falha na conexão com o banco de dados: ' . $conexao->connect_error]));
}

if (!isset($_SESSION['id_usuario'])) {
    echo json_encode(['sucesso' => false, 'erro' => 'Sessão expirada. Faça login novamente.']);
    exit();
}

if (!isset($_POST['id_usuario'], $_POST['momento_saida'])) {
    echo json_encode(['sucesso' => false, 'erro' => 'Dados incompletos.']);
    exit();
}

$sql = "UPDATE registros_ponto SET momento_saida = ? WHERE id_usuario = ? AND momento_saida IS NULL ORDER BY momento_entrada DESC LIMIT 1";
$stmt = $conexao->prepare($sql);
if ($stmt) {
    $stmt->bind_param('si', $momento_saida, $id_usuario);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        echo json_encode(['sucesso' => true]);
    } else {
        echo json_encode(['sucesso' => false, 'erro' => 'Nenhum registro de ponto aberto encontrado.']);
    }
    $stmt->close();
} else {
    echo json_encode(['sucesso' => false, 'erro' => 'Erro ao preparar consulta.']);
}
$conexao->close();
