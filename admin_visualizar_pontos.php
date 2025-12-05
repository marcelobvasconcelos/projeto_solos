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
$lista_de_usuarios = [];
// Poderia filtrar por tipo_usuario = 'estagiario' se quisesse apenas estagiários
$sql_todos_usuarios = "SELECT id_usuario, nome_completo, usuario, tipo_usuario 
                       FROM usuarios 
                       ORDER BY nome_completo ASC";

$resultado_usuarios = $conexao->query($sql_todos_usuarios);

if ($resultado_usuarios && $resultado_usuarios->num_rows > 0) {
    while ($usuario_item = $resultado_usuarios->fetch_assoc()) {
        $lista_de_usuarios[] = $usuario_item;
    }
}

$conexao->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selecionar Utilizador para Ver Frequência - Painel Administrativo</title>
    <link rel="stylesheet" type="text/css" href="estilo.css"> <!-- O seu ficheiro CSS externo -->
    <style>
        /* Estilos específicos para a tabela de utilizadores */
        .users-list-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
            font-size: 0.95em;
        }
        .users-list-table th, .users-list-table td {
            border: 1px solid #ddd;
            padding: 10px 12px;
            text-align: left;
            vertical-align: middle;
        }
        .users-list-table th {
            background-color: #f0f2f5;
            color: #333;
            font-weight: 600;
        }
        .users-list-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .users-list-table tr:hover {
            background-color: #f1f1f1;
        }
        .users-list-table a {
            color: #007bff;
            text-decoration: none;
            font-weight: 500;
        }
        .users-list-table a:hover {
            text-decoration: underline;
            color: #0056b3;
        }
        .no-users-message {
            text-align: center;
            margin-top: 20px;
            font-style: italic;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container" style="max-width: 700px;"> <!-- Container um pouco mais estreito -->
        <h1>Painel Administrativo</h1>
        <h2>Selecionar Utilizador para Ver Controlo de Frequência</h2>

        <?php if (!empty($lista_de_usuarios)): ?>
            <table class="users-list-table">
                <thead>
                    <tr>
                        <th>Nome Completo</th>
                        <th>Utilizador (Login)</th>
                        <th>Tipo</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lista_de_usuarios as $usuario_item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($usuario_item['nome_completo']); ?></td>
                            <td><?php echo htmlspecialchars($usuario_item['usuario']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($usuario_item['tipo_usuario'])); ?></td>
                            <td>
                                <a href="admin_controle_frequencia.php?id_usuario=<?php echo $usuario_item['id_usuario']; ?>">
                                    Ver Frequência
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-users-message">Não foram encontrados utilizadores registados no sistema.</p>
        <?php endif; ?>

        <p style="text-align:center; margin-top:30px;">
            <a href="admin.php" class="button-ponto" style="background-color: #6c757d; display:inline-block; width:auto;">Voltar ao Painel Administrativo</a>
        </p>
    </div>
</body>
</html>
