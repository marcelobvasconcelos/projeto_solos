<?php
session_start(); // Inicia a sessão para aceder às variáveis $_SESSION

// Verifica se o utilizador está logado E se é um administrador
if (!isset($_SESSION['id_usuario']) && !isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] !== 'admin') {
    // Se não for admin ou não estiver logado, redireciona para a página de login (index.php)
    header("Location: index.php?erro=acesso_negado_admin");
    exit(); // Termina a execução do script para garantir que o redirecionamento ocorra
}

// Se chegou até aqui, o utilizador é um administrador.
$nome_admin = $_SESSION['nome_completo_usuario'] ?? 'Administrador';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo</title>
    <link rel="stylesheet" type="text/css" href="estilo.css">
    <style>
        .admin-nav ul {
            list-style-type: none;
            padding: 0;
            margin-top: 25px;
        }
        .admin-nav ul li {
            margin-bottom: 12px;
        }
        .admin-nav ul li a {
            display: block;
            padding: 12px 18px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.2s ease-in-out;
            text-align: center;
            font-weight: 500;
        }
        .admin-nav ul li a:hover {
            background-color: #0056b3;
        }
        .admin-links-uteis {
            margin-top: 35px;
            padding-top: 20px;
            border-top: 1px solid #e0e0e0;
            text-align: center;
        }
        .admin-links-uteis a {
            display: inline-block;
            margin: 0 10px;
            padding: 10px 18px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.95em;
            transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out;
        }
        .admin-links-uteis a.logout {
            background-color: #6c757d;
            color: white;
        }
        .admin-links-uteis a.logout:hover {
            background-color: #545b62;
        }
        .admin-links-uteis a.ponto-page {
            background-color: #17a2b8;
            color: white;
        }
        .admin-links-uteis a.ponto-page:hover {
            background-color: #117a8b;
        }
        .welcome-admin {
            text-align: center;
            font-size: 1.15em;
            margin-bottom: 20px;
            color: #343a40;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Painel Administrativo</h1>
        <p class="welcome-admin">Bem-vindo(a), <strong><?php echo htmlspecialchars($nome_admin); ?></strong>!</p>

        <nav class="admin-nav">
            <ul>
                <li><a href="admin_adicionar_horas.php">Adicionar Horas Manuais</a></li>
                <li><a href="admin_gerenciar_usuarios.php">Gerenciar Utilizadores</a></li>
                <li><a href="admin_visualizar_pontos.php">Visualizar Todos os Registos de Ponto</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
            </ul>
        </nav>
        
        <div class="admin-links-uteis">
            <a href="index.php" class="ponto-page">Ir para Minha Página de Ponto</a>
            <a href="index.php?acao=logout" class="logout">Sair do Sistema (Logout)</a>
        </div>

    </div>
</body>
</html>
<?php
/*
if (isset($conexao_admin) && $conexao_admin) {
   $conexao_admin->close();
}
*/
?>
