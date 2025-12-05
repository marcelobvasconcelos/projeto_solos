<?php
session_start();

// Verifica se o usuário está logado, senão redireciona para a página de login
if (!isset($_SESSION['id_usuario'])) {
    header("Location: index.php");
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
// --- LÓGICA PARA BUSCAR USUÁRIOS E SEUS STATUS ---
$usuarios_com_status = [];

$sql_todos_usuarios = "SELECT id_usuario, nome_completo, usuario FROM usuarios ORDER BY nome_completo ASC";
$resultado_todos_usuarios = $conexao->query($sql_todos_usuarios);

if ($resultado_todos_usuarios && $resultado_todos_usuarios->num_rows > 0) {
    while ($usuario = $resultado_todos_usuarios->fetch_assoc()) {
        $id_usuario_atual = $usuario['id_usuario'];
        $status_info = [
            'id_usuario' => $id_usuario_atual, // Corrigido: garantir que o id_usuario está presente
            'nome' => $usuario['nome_completo'],
            'usuario' => $usuario['usuario'],
            'status' => 'Offline',
            'detalhes' => 'Sem registro de ponto encontrado.'
        ];

        // Busca o último registro de ponto para este usuário
        $sql_ultimo_ponto = "SELECT momento_entrada, momento_saida, ip_entrada 
                             FROM registros_ponto 
                             WHERE id_usuario = ? 
                             ORDER BY momento_entrada DESC 
                             LIMIT 1";
        $stmt_ultimo_ponto = $conexao->prepare($sql_ultimo_ponto);
        if ($stmt_ultimo_ponto) {
            $stmt_ultimo_ponto->bind_param("i", $id_usuario_atual);
            $stmt_ultimo_ponto->execute();
            $resultado_ultimo_ponto = $stmt_ultimo_ponto->get_result();

            if ($ultimo_ponto = $resultado_ultimo_ponto->fetch_assoc()) {
                if ($ultimo_ponto['momento_saida'] === NULL) {
                    // Usuário está com ponto batido (Online)
                    $status_info['status'] = 'Online';
                    $status_info['detalhes'] = 'Entrada: ' . date('d/m/Y H:i:s', strtotime($ultimo_ponto['momento_entrada']));
                } else {
                    // Usuário está Offline, último registro foi uma saída
                    $status_info['status'] = 'Offline';
                    $status_info['detalhes'] = 'Última saída: ' . date('d/m/Y H:i:s', strtotime($ultimo_ponto['momento_saida']));
                }
            }
            $stmt_ultimo_ponto->close();
        }
        // Busca a primeira entrada e a última saída para este usuário
        $sql_primeira_entrada = "SELECT momento_entrada FROM registros_ponto WHERE id_usuario = ? ORDER BY momento_entrada ASC LIMIT 1";
        $sql_ultima_saida = "SELECT momento_saida FROM registros_ponto WHERE id_usuario = ? AND momento_saida IS NOT NULL ORDER BY momento_saida DESC LIMIT 1";
        $primeira_entrada = null;
        $ultima_saida = null;
        $stmt_primeira_entrada = $conexao->prepare($sql_primeira_entrada);
        if ($stmt_primeira_entrada) {
            $stmt_primeira_entrada->bind_param("i", $id_usuario_atual);
            $stmt_primeira_entrada->execute();
            $res_primeira = $stmt_primeira_entrada->get_result();
            if ($row = $res_primeira->fetch_assoc()) {
                $primeira_entrada = $row['momento_entrada'];
            }
            $stmt_primeira_entrada->close();
        }
        $stmt_ultima_saida = $conexao->prepare($sql_ultima_saida);
        if ($stmt_ultima_saida) {
            $stmt_ultima_saida->bind_param("i", $id_usuario_atual);
            $stmt_ultima_saida->execute();
            $res_ultima = $stmt_ultima_saida->get_result();
            if ($row = $res_ultima->fetch_assoc()) {
                $ultima_saida = $row['momento_saida'];
            }
            $stmt_ultima_saida->close();
        }
        $status_info['primeira_entrada'] = $primeira_entrada ? date('d/m/Y H:i:s', strtotime($primeira_entrada)) : '-';
        $status_info['ultima_saida'] = $ultima_saida ? date('d/m/Y H:i:s', strtotime($ultima_saida)) : '-';
        $usuarios_com_status[] = $status_info;
    }
}
$conexao->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Presença</title>
    <link rel="stylesheet" type="text/css" href="estilo.css"> 
    <style>
        body {
            background: linear-gradient(120deg, #e0eafc 0%, #cfdef3 100%);
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #222;
            margin: 0;
            min-height: 100vh;
        }
        .container {
            max-width: 1100px;
            margin: 40px auto 0 auto;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 8px 32px rgba(60, 120, 200, 0.12);
            padding: 40px 32px 32px 32px;
        }
        h1 {
            text-align: center;
            font-size: 2.5em;
            font-weight: 700;
            color: #2563eb;
            margin-bottom: 32px;
            letter-spacing: 1px;
        }
        .dashboard-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background: #f8fafc;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(60, 120, 200, 0.07);
        }
        .dashboard-table th, .dashboard-table td {
            padding: 16px 12px;
            text-align: left;
        }
        .dashboard-table th {
            background: #2563eb;
            color: #fff;
            font-weight: 600;
            font-size: 1.08em;
            border-bottom: 2px solid #1e40af;
        }
        .dashboard-table tr {
            transition: background 0.18s;
        }
        .dashboard-table tbody tr:hover {
            background: #e0e7ff;
        }
        .dashboard-table td {
            border-bottom: 1px solid #e5e7eb;
            font-size: 1em;
        }
        .status-online {
            color: #22c55e;
            font-weight: bold;
        }
        .status-offline {
            color: #64748b;
            font-weight: 500;
        }
        .btn-saida {
            background: linear-gradient(90deg, #f43f5e 0%, #f59e42 100%);
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 8px 18px;
            font-size: 1em;
            font-weight: 600;
            margin-left: 12px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(244,63,94,0.08);
            transition: background 0.2s, transform 0.1s;
        }
        .btn-saida:hover {
            background: linear-gradient(90deg, #be185d 0%, #ea580c 100%);
            transform: translateY(-2px) scale(1.04);
        }
        .link-voltar {
            text-align: center;
            margin-top: 40px;
        }
        .btn-voltar {
            display: inline-block;
            padding: 12px 32px;
            background: linear-gradient(90deg, #2563eb 0%, #38bdf8 100%);
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            margin-top: 20px;
            box-shadow: 0 2px 8px rgba(37,99,235,0.08);
            transition: background 0.2s, transform 0.1s;
        }
        .btn-voltar:hover {
            background: linear-gradient(90deg, #1e40af 0%, #0ea5e9 100%);
            transform: translateY(-2px) scale(1.04);
        }
        /* Modal estilizado */
        #modalSaida {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100vw; height: 100vh;
            background: rgba(30, 41, 59, 0.25);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        #modalSaida .modal-content {
            background: #fff;
            padding: 36px 28px 28px 28px;
            border-radius: 14px;
            min-width: 320px;
            max-width: 95vw;
            margin: auto;
            position: relative;
            box-shadow: 0 8px 32px rgba(60, 120, 200, 0.18);
            animation: modalIn 0.25s cubic-bezier(.4,2,.6,1) both;
        }
        @keyframes modalIn {
            from { opacity: 0; transform: translateY(40px) scale(0.98); }
            to { opacity: 1; transform: none; }
        }
        #modalSaida h2 {
            margin-top: 0;
            color: #2563eb;
            font-size: 1.4em;
            font-weight: 700;
            margin-bottom: 18px;
        }
        #modalSaida label {
            font-weight: 500;
            color: #222;
        }
        #modalSaida input[type="text"],
        #modalSaida input[type="date"],
        #modalSaida input[type="time"] {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            font-size: 1em;
            margin-top: 4px;
            margin-bottom: 12px;
            background: #f1f5f9;
            transition: border 0.2s;
        }
        #modalSaida input:focus {
            border: 1.5px solid #2563eb;
            outline: none;
        }
        #modalSaida button[type="button"],
        #modalSaida button[type="submit"] {
            padding: 8px 22px;
            border: none;
            border-radius: 6px;
            font-size: 1em;
            font-weight: 600;
            margin-left: 8px;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
        }
        #modalSaida button[type="button"] {
            background: #e5e7eb;
            color: #222;
        }
        #modalSaida button[type="button"]:hover {
            background: #cbd5e1;
        }
        #modalSaida button[type="submit"] {
            background: linear-gradient(90deg, #2563eb 0%, #38bdf8 100%);
            color: #fff;
        }
        #modalSaida button[type="submit"]:hover {
            background: linear-gradient(90deg, #1e40af 0%, #0ea5e9 100%);
            transform: translateY(-2px) scale(1.04);
        }
        .dashboard-link-btn {
            display: inline-block;
            padding: 12px 26px;
            background: linear-gradient(90deg, #6366f1 0%, #38bdf8 100%);
            color: #fff;
            border: none;
            border-radius: 7px;
            font-size: 1.08em;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 2px 8px rgba(37,99,235,0.08);
            transition: background 0.2s, transform 0.1s;
            margin-bottom: 0;
        }
        .dashboard-link-btn:hover {
            background: linear-gradient(90deg, #1e40af 0%, #0ea5e9 100%);
            transform: translateY(-2px) scale(1.04);
            color: #fff;
            text-decoration: none;
        }
        @media (max-width: 700px) {
            .dashboard-links { flex-direction: column; gap: 10px; }
            .dashboard-link-btn { width: 100%; text-align: center; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Dashboard de Presença</h1>

        <div class="dashboard-links" style="display:flex; flex-wrap:wrap; gap:16px; justify-content:center; margin-bottom:32px;">
            <a href="index.php" class="dashboard-link-btn">Página de Ponto</a>
            <a href="historico_horas.php" class="dashboard-link-btn">Meu Histórico</a>
            <a href="admin.php" class="dashboard-link-btn">Painel Admin</a>
            <a href="admin_gerenciar_usuarios.php" class="dashboard-link-btn">Gerenciar Usuários</a>
            <a href="admin_visualizar_pontos.php" class="dashboard-link-btn">Visualizar Pontos</a>
            <a href="admin_adicionar_horas.php" class="dashboard-link-btn">Adicionar Horas</a>
            <a href="cadastrar_usuario.php" class="dashboard-link-btn">Cadastrar Usuário</a>
        </div>

        <?php if (!empty($usuarios_com_status)): ?>
            <table class="dashboard-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome Completo</th>
                        <th>Usuário</th>
                        <th>Status</th>
                        <th>Detalhes</th>
                        <th>Primeira Entrada</th>
                        <th>Última Saída</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios_com_status as $user_status): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user_status['id_usuario'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($user_status['nome']); ?></td>
                            <td><?php echo htmlspecialchars($user_status['usuario']); ?></td>
                            <td class="<?php echo ($user_status['status'] === 'Online' ? 'status-online' : 'status-offline'); ?>">
                                <?php echo htmlspecialchars($user_status['status']); ?>
                                <?php if ($user_status['status'] === 'Online'): ?>
                                    <button class="btn-saida" 
                                        data-usuario="<?php echo htmlspecialchars($user_status['usuario']); ?>"
                                        data-id="<?php echo htmlspecialchars($user_status['id_usuario'] ?? ''); ?>"
                                        data-nome="<?php echo htmlspecialchars($user_status['nome']); ?>"
                                    >Registrar Saída</button>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($user_status['detalhes']); ?></td>
                            <td><?php echo htmlspecialchars($user_status['primeira_entrada'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($user_status['ultima_saida'] ?? '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Nenhum usuário encontrado para exibir no dashboard.</p>
        <?php endif; ?>

        <p class="link-voltar">
            <a href="index.php" class="btn-voltar">Voltar para a Página de Ponto</a>
        </p>
    </div>
</body>
</html>

<!-- Modal para registrar saída -->
<div id="modalSaida" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.4); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:#fff; padding:30px; border-radius:8px; min-width:300px; max-width:90vw; margin:auto; position:relative;">
        <h2>Registrar Saída</h2>
        <form id="formSaida">
            <input type="hidden" name="id_usuario" id="saida_id_usuario">
            <div style="margin-bottom:10px;">
                <label for="saida_nome">Nome:</label>
                <input type="text" id="saida_nome" disabled style="width:100%">
            </div>
            <div style="margin-bottom:10px;">
                <label for="saida_data">Data da Saída:</label>
                <input type="date" name="data_saida" id="saida_data" required style="width:100%">
            </div>
            <div style="margin-bottom:10px;">
                <label for="saida_hora">Hora da Saída:</label>
                <input type="time" name="hora_saida" id="saida_hora" required style="width:100%">
            </div>
            <div style="text-align:right;">
                <button type="button" id="cancelarSaida">Cancelar</button>
                <button type="submit">Registrar</button>
            </div>
        </form>
    </div>
</div>

<script>
// Abrir modal ao clicar no botão
const modal = document.getElementById('modalSaida');
const form = document.getElementById('formSaida');
document.querySelectorAll('.btn-saida').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('saida_id_usuario').value = this.getAttribute('data-id');
        document.getElementById('saida_nome').value = this.getAttribute('data-nome');
        // Preencher data/hora atuais
        const now = new Date();
        document.getElementById('saida_data').value = now.toISOString().slice(0,10);
        document.getElementById('saida_hora').value = now.toTimeString().slice(0,5);
        modal.style.display = 'flex';
    });
});
document.getElementById('cancelarSaida').onclick = () => { modal.style.display = 'none'; };

// Enviar registro de saída via AJAX
form.onsubmit = function(e) {
    e.preventDefault();
    const id_usuario = document.getElementById('saida_id_usuario').value;
    const data = document.getElementById('saida_data').value;
    const hora = document.getElementById('saida_hora').value;
    const saida = data + ' ' + hora + ':00';
    fetch('registrar_saida.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id_usuario=${encodeURIComponent(id_usuario)}&momento_saida=${encodeURIComponent(saida)}`
    })
    .then(r => r.json())
    .then(resp => {
        if (resp.sucesso) {
            alert('Saída registrada com sucesso!');
            location.reload();
        } else {
            alert('Erro ao registrar saída: ' + (resp.erro || 'Tente novamente.'));
        }
    })
    .catch(() => alert('Erro de comunicação.'));
    modal.style.display = 'none';
};
</script>