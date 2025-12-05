<?php
session_start();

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
    die("Falha na ligação com a base de dados: " . $conexao->connect_error);
}

$id_usuario_alvo = null;
$dados_usuario = null;
$mostrar_formulario = true;
$mensagem_erro = '';

if (isset($_GET['id_usuario']) && is_numeric($_GET['id_usuario'])) {
    $id_usuario_alvo = intval($_GET['id_usuario']);
    
    $sql_usuario = "SELECT nome_completo, usuario FROM usuarios WHERE id_usuario = ?";
    $stmt_usuario = $conexao->prepare($sql_usuario);
    if ($stmt_usuario) {
        $stmt_usuario->bind_param("i", $id_usuario_alvo);
        $stmt_usuario->execute();
        $resultado = $stmt_usuario->get_result();
        if ($dados_usuario = $resultado->fetch_assoc()) {
            // Buscar primeira e última data de registro
            $sql_datas = "SELECT MIN(DATE(momento_entrada)) as primeira_data, MAX(DATE(momento_entrada)) as ultima_data FROM registros_ponto WHERE id_usuario = ? AND momento_saida IS NOT NULL";
            $stmt_datas = $conexao->prepare($sql_datas);
            $stmt_datas->bind_param("i", $id_usuario_alvo);
            $stmt_datas->execute();
            $resultado_datas = $stmt_datas->get_result();
            $datas = $resultado_datas->fetch_assoc();
            $dados_usuario['primeira_data'] = $datas['primeira_data'];
            $dados_usuario['ultima_data'] = $datas['ultima_data'];
            $stmt_datas->close();
            $mostrar_formulario = false;
        }
        $stmt_usuario->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gerar_pdf'])) {
    $id_usuario_alvo = intval($_POST['id_usuario']);
    $local_estagio = trim($_POST['local_estagio']);
    $supervisor = trim($_POST['supervisor']);
    $orientador = trim($_POST['orientador']);
    $periodo_inicio = $_POST['periodo_inicio'];
    $periodo_fim = $_POST['periodo_fim'];
    
    if (empty($local_estagio) || empty($supervisor) || empty($orientador) || empty($periodo_inicio) || empty($periodo_fim)) {
        $mensagem_erro = "Todos os campos são obrigatórios.";
    } else {
        $sql_usuario = "SELECT nome_completo, usuario FROM usuarios WHERE id_usuario = ?";
        $stmt_usuario = $conexao->prepare($sql_usuario);
        $stmt_usuario->bind_param("i", $id_usuario_alvo);
        $stmt_usuario->execute();
        $resultado_usuario = $stmt_usuario->get_result();
        $dados_usuario = $resultado_usuario->fetch_assoc();
        $stmt_usuario->close();
        
        if ($dados_usuario) {
            $sql_registros = "SELECT momento_entrada, momento_saida, observacoes 
                             FROM registros_ponto 
                             WHERE id_usuario = ? AND momento_saida IS NOT NULL 
                             AND DATE(momento_entrada) BETWEEN ? AND ?
                             ORDER BY momento_entrada ASC";
            $stmt_registros = $conexao->prepare($sql_registros);
            $stmt_registros->bind_param("iss", $id_usuario_alvo, $periodo_inicio, $periodo_fim);
            $stmt_registros->execute();
            $resultado_registros = $stmt_registros->get_result();
            
            $registros_por_mes = [];
            while ($registro = $resultado_registros->fetch_assoc()) {
                $mes_ano = date('Y-m', strtotime($registro['momento_entrada']));
                $registros_por_mes[$mes_ano][] = $registro;
            }
            $stmt_registros->close();
            
            gerarPDF($dados_usuario, $registros_por_mes, $local_estagio, $supervisor, $orientador, $periodo_inicio, $periodo_fim);
        }
    }
}

function gerarPDF($dados_usuario, $registros_por_mes, $local_estagio, $supervisor, $orientador, $periodo_inicio, $periodo_fim) {
    header('Content-Type: text/html');
    header('Content-Disposition: inline; filename="frequencia_' . $dados_usuario['usuario'] . '.html"');
    
    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            @page { 
                margin: 15mm 10mm 15mm 10mm;
                size: A4;
            }
            @media print { 
                .no-print { display: none; }
                body { margin: 0 !important; padding: 0 !important; }
                * { -webkit-print-color-adjust: exact !important; }
            }
            body { 
                font-family: Arial, sans-serif; 
                font-size: 11px; 
                margin: 10mm;
                padding: 0;
                line-height: 1.3;
            }
            .header { text-align: center; margin-bottom: 20px; }
            .header h1 { font-size: 13px; margin: 3px 0; font-weight: bold; }
            .header h2 { font-size: 11px; margin: 2px 0; }
            .info-estagiario { margin-bottom: 15px; }
            .info-estagiario p { margin: 3px 0; font-size: 10px; }
            table { 
                width: 100%; 
                border-collapse: collapse; 
                margin-bottom: 15px;
                font-size: 9px;
            }
            th, td { 
                border: 1px solid #000; 
                padding: 4px 6px; 
                text-align: center;
                vertical-align: middle;
            }
            th { background-color: #f0f0f0; font-weight: bold; }
            .total-mes { background-color: #f5f5f5; font-weight: bold; }
            .page-break { page-break-before: always; }
            .print-btn { 
                position: fixed; 
                top: 5px; 
                right: 5px; 
                padding: 8px 15px; 
                background: #2563eb; 
                color: white; 
                border: none; 
                border-radius: 4px; 
                cursor: pointer;
                font-size: 12px;
                z-index: 1000;
            }
        </style>
    </head>
    <body>
        <button class="print-btn no-print" onclick="window.print()">Imprimir PDF</button>
        <?php 
        $primeiro_mes = true;
        foreach ($registros_por_mes as $mes_ano => $registros): 
            if (!$primeiro_mes) echo '<div class="page-break"></div>';
            $primeiro_mes = false;
        ?>
        
        <div class="header">
            <h1>UNIVERSIDADE FEDERAL RURAL DE PERNAMBUCO - UFRPE</h1>
            <h2>PRÓ-REITORIA DE ENSINO DE GRADUAÇÃO</h2>
            <h2>COORDENAÇÃO GERAL DE ESTÁGIO</h2>
        </div>
        
        <div class="info-estagiario">
            <p><strong>Estagiário(a):</strong> <?php echo htmlspecialchars($dados_usuario['nome_completo']); ?></p>
            <p><strong>Local de Estágio:</strong> <?php echo htmlspecialchars($local_estagio); ?></p>
            <p><strong>Supervisor:</strong> <?php echo htmlspecialchars($supervisor); ?></p>
            <p><strong>Orientador:</strong> <?php echo htmlspecialchars($orientador); ?></p>
            <p><strong>Período:</strong> <?php echo date('d/m/Y', strtotime($periodo_inicio)) . ' a ' . date('d/m/Y', strtotime($periodo_fim)); ?></p>
            <p><strong>Mês/Ano:</strong> <?php echo date('m/Y', strtotime($mes_ano . '-01')); ?></p>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Data</th>
                    <th>Entrada</th>
                    <th>Saída</th>
                    <th>Duração</th>
                    <th>Observações</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total_segundos_mes = 0;
                foreach ($registros as $registro): 
                    $entrada_ts = strtotime($registro['momento_entrada']);
                    $saida_ts = strtotime($registro['momento_saida']);
                    $duracao_segundos = $saida_ts - $entrada_ts;
                    $total_segundos_mes += $duracao_segundos;
                    $horas = floor($duracao_segundos / 3600);
                    $minutos = floor(($duracao_segundos % 3600) / 60);
                ?>
                <tr>
                    <td><?php echo date('d/m/Y', $entrada_ts); ?></td>
                    <td><?php echo date('H:i', $entrada_ts); ?></td>
                    <td><?php echo date('H:i', $saida_ts); ?></td>
                    <td><?php printf("%02d:%02d", $horas, $minutos); ?></td>
                    <td><?php echo htmlspecialchars($registro['observacoes'] ?? ''); ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="total-mes">
                    <td colspan="3"><strong>Total do Mês:</strong></td>
                    <td><strong><?php printf("%02d:%02d", floor($total_segundos_mes / 3600), floor(($total_segundos_mes % 3600) / 60)); ?></strong></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        
        <?php endforeach; ?>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    echo $html;
    exit();
}

$conexao->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerar PDF de Frequência</title>
    <style>
        .container { max-width: 600px; margin: 40px auto; padding: 30px; background: #fff; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
        h1 { text-align: center; color: #2563eb; margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 600; margin-bottom: 8px; }
        input { width: 100%; padding: 12px; border: 1px solid #ccc; border-radius: 5px; font-size: 1em; }
        button { width: 100%; padding: 12px; background: #2563eb; color: white; border: none; border-radius: 5px; font-size: 1.1em; cursor: pointer; }
        button:hover { background: #1e40af; }
        .mensagem { padding: 12px; margin-bottom: 20px; border-radius: 5px; text-align: center; }
        .mensagem.erro { background: #fee2e2; color: #991b1b; border: 1px solid #ef4444; }
        .voltar { text-align: center; margin-top: 20px; }
        .voltar a { color: #2563eb; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Gerar PDF de Frequência</h1>
        
        <?php if (!empty($mensagem_erro)): ?>
            <div class="mensagem erro"><?php echo htmlspecialchars($mensagem_erro); ?></div>
        <?php endif; ?>
        
        <?php if ($mostrar_formulario): ?>
            <p>Para gerar o PDF da frequência, preencha as informações do estagiário:</p>
            
            <form method="POST">
                <input type="hidden" name="id_usuario" value="<?php echo $id_usuario_alvo; ?>">
                
                <div class="form-group">
                    <label for="local_estagio">Local de Estágio:</label>
                    <input type="text" id="local_estagio" name="local_estagio" required>
                </div>
                
                <div class="form-group">
                    <label for="supervisor">Supervisor:</label>
                    <input type="text" id="supervisor" name="supervisor" required>
                </div>
                
                <div class="form-group">
                    <label for="orientador">Orientador:</label>
                    <input type="text" id="orientador" name="orientador" required>
                </div>
                
                <div class="form-group">
                    <label for="periodo_inicio">Período - Data Início:</label>
                    <input type="date" id="periodo_inicio" name="periodo_inicio" required>
                </div>
                
                <div class="form-group">
                    <label for="periodo_fim">Período - Data Fim:</label>
                    <input type="date" id="periodo_fim" name="periodo_fim" required>
                </div>
                
                <button type="submit" name="gerar_pdf">Gerar PDF</button>
            </form>
        <?php else: ?>
            <p>Usuário selecionado: <strong><?php echo htmlspecialchars($dados_usuario['nome_completo']); ?></strong></p>
            <p>Preencha as informações abaixo para gerar o PDF:</p>
            
            <form method="POST">
                <input type="hidden" name="id_usuario" value="<?php echo $id_usuario_alvo; ?>">
                
                <div class="form-group">
                    <label for="local_estagio">Local de Estágio:</label>
                    <input type="text" id="local_estagio" name="local_estagio" required>
                </div>
                
                <div class="form-group">
                    <label for="supervisor">Supervisor:</label>
                    <input type="text" id="supervisor" name="supervisor" required>
                </div>
                
                <div class="form-group">
                    <label for="orientador">Orientador:</label>
                    <input type="text" id="orientador" name="orientador" required>
                </div>
                
                <div class="form-group">
                    <label for="periodo_inicio">Período - Data Início:</label>
                    <input type="date" id="periodo_inicio" name="periodo_inicio" value="<?php echo $dados_usuario['primeira_data'] ?? ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="periodo_fim">Período - Data Fim:</label>
                    <input type="date" id="periodo_fim" name="periodo_fim" value="<?php echo $dados_usuario['ultima_data'] ?? ''; ?>" required>
                </div>
                
                <button type="submit" name="gerar_pdf">Gerar PDF</button>
            </form>
        <?php endif; ?>
        
        <div class="voltar">
            <a href="admin_visualizar_pontos.php">← Voltar à Lista de Usuários</a>
        </div>
    </div>
</body>
</html>