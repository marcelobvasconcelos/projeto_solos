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
// --- BUSCAR TODOS OS UTILIZADORES ---
$lista_usuarios = [];
// Modificado para não permitir que o admin se auto-elimine ou edite facilmente o seu tipo para não-admin (pode ser ajustado)
// Para simplificar, vamos listar todos por enquanto, incluindo o admin logado.
// A lógica de não se auto-eliminar/rebaixar pode ser colocada nas páginas de edição/eliminação.
$sql_todos_usuarios = "SELECT id_usuario, nome_completo, usuario, email, tipo_usuario, data_cadastro FROM usuarios ORDER BY nome_completo ASC";
$resultado_usuarios = $conexao->query($sql_todos_usuarios);

if ($resultado_usuarios && $resultado_usuarios->num_rows > 0) {
    while ($utilizador = $resultado_usuarios->fetch_assoc()) {
        $lista_usuarios[] = $utilizador;
    }
}

// Mensagens de feedback (para quando voltarmos de uma ação de editar/eliminar)
$feedback_mensagem = '';
$feedback_tipo = ''; // 'sucesso' ou 'erro'

if (isset($_SESSION['feedback_mensagem'])) {
    $feedback_mensagem = $_SESSION['feedback_mensagem'];
    $feedback_tipo = $_SESSION['feedback_tipo'] ?? 'sucesso';
    unset($_SESSION['feedback_mensagem']);
    unset($_SESSION['feedback_tipo']);
}


$conexao->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerir Utilizadores - Painel Administrativo</title>
    <link rel="stylesheet" type="text/css" href="estilo.css"> <!-- O seu ficheiro CSS externo -->
    <style>
        /* Estilos específicos para a tabela de gestão de utilizadores */
        .users-table {
            width: 100%;
            border-collapse: collapse; /* Une as bordas das células */
            margin-top: 25px;
            font-size: 0.9em; /* Fonte um pouco menor para caber mais informação */
        }
        .users-table th, .users-table td {
            border: 1px solid #ddd; /* Borda cinza clara */
            padding: 10px 12px; /* Espaçamento interno das células */
            text-align: left; /* Alinhamento do texto */
            vertical-align: middle; /* Alinhamento vertical */
        }
        .users-table th {
            background-color: #f0f2f5; /* Cor de fundo do cabeçalho da tabela */
            color: #333;
            font-weight: 600; /* Cabeçalho em negrito */
        }
        .users-table tr:nth-child(even) {
            background-color: #f9f9f9; /* Cor de fundo para linhas pares (zebrado) */
        }
        .users-table tr:hover {
            background-color: #f1f1f1; /* Cor ao passar o rato sobre uma linha */
        }
        .actions-cell a, .actions-cell button { /* Para futuros botões de ação */
            margin-right: 8px;
            padding: 6px 10px; /* Ajustado o padding */
            font-size: 0.85em; /* Ajustada a fonte */
            text-decoration: none;
            border-radius: 4px;
            cursor: pointer;
            border: none; /* Removida borda padrão de botões */
            display: inline-block; /* Para que a margem funcione bem */
            line-height: 1.4; /* Alinhamento vertical do texto */
        }
        .actions-cell a.edit-link {
            background-color: #ffc107; /* Amarelo para editar */
            color: #212529;
        }
         .actions-cell a.edit-link:hover {
            background-color: #e0a800;
        }
        .actions-cell a.delete-link {
            background-color: #dc3545; /* Vermelho para eliminar */
            color: white;
        }
        .actions-cell a.delete-link:hover {
            background-color: #c82333;
        }
        .no-users-message {
            text-align: center;
            margin-top: 20px;
            font-style: italic;
            color: #6c757d;
        }
        /* Estilos para mensagens de feedback */
        .mensagem-feedback {
            padding: 10px;
            margin: 15px 0;
            border-radius: 4px;
            text-align: center;
            color: white;
        }
        .mensagem-feedback.sucesso {
            background-color: #28a745; /* Verde */
        }
        .mensagem-feedback.erro {
            background-color: #dc3545; /* Vermelho */
        }
        .add-user-link-container {
            text-align: right;
            margin-bottom: 15px;
        }
        .add-user-link {
            padding: 8px 15px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-size: 0.9em;
        }
        .add-user-link:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Painel Administrativo</h1>
        <h2>Gerir Utilizadores</h2>

        <?php if (!empty($feedback_mensagem)): ?>
            <p class="mensagem-feedback <?php echo htmlspecialchars($feedback_tipo); ?>"><?php echo htmlspecialchars($feedback_mensagem); ?></p>
        <?php endif; ?>

        <div class="add-user-link-container">
            <a href="cadastrar_usuario.php?admin_add=true" class="add-user-link">Adicionar Novo Utilizador</a>
            <!-- O ?admin_add=true é opcional, pode ser usado para diferenciar o fluxo de cadastro se necessário -->
        </div>

        <?php if (!empty($lista_usuarios)): ?>
            <table class="users-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome Completo</th>
                        <th>Utilizador</th>
                        <th>E-mail</th>
                        <th>Tipo</th>
                        <th>Data de Registo</th>
                        <th>Ações</th> <!-- Coluna de Ações Descomentada -->
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lista_usuarios as $utilizador_item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($utilizador_item['id_usuario']); ?></td>
                            <td><?php echo htmlspecialchars($utilizador_item['nome_completo']); ?></td>
                            <td><?php echo htmlspecialchars($utilizador_item['usuario']); ?></td>
                            <td><?php echo htmlspecialchars($utilizador_item['email']); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($utilizador_item['tipo_usuario'])); ?></td>
                            <td><?php echo htmlspecialchars(date('d/m/Y H:i', strtotime($utilizador_item['data_cadastro']))); ?></td>
                            <td class="actions-cell">
                                <a href="admin_editar_usuario.php?id=<?php echo $utilizador_item['id_usuario']; ?>" class="edit-link">Editar</a>
                                <?php if ($_SESSION['id_usuario'] != $utilizador_item['id_usuario']): // Impede o admin de se auto-eliminar diretamente pela lista ?>
                                    <a href="admin_eliminar_usuario.php?id=<?php echo $utilizador_item['id_usuario']; ?>" class="delete-link" onclick="return confirm('Tem a certeza que deseja eliminar este utilizador? Esta ação não pode ser desfeita.');">Eliminar</a>
                                <?php endif; ?>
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
