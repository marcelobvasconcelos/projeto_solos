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
$id_usuario_alvo = null;
$nome_usuario_alvo = "Utilizador não encontrado";
$registos_do_usuario = [];
$total_horas_usuario_formatado = "00:00";

if (isset($_GET['id_usuario']) && is_numeric($_GET['id_usuario'])) {
    $id_usuario_alvo = intval($_GET['id_usuario']);

    // Buscar nome do utilizador alvo
    $sql_nome_usuario = "SELECT nome_completo, usuario FROM usuarios WHERE id_usuario = ?";
    $stmt_nome = $conexao->prepare($sql_nome_usuario);
    if ($stmt_nome) {
        $stmt_nome->bind_param("i", $id_usuario_alvo);
        $stmt_nome->execute();
        $resultado_nome = $stmt_nome->get_result();
        if ($dados_usuario = $resultado_nome->fetch_assoc()) {
            $nome_usuario_alvo = $dados_usuario['nome_completo'] . " (" . $dados_usuario['usuario'] . ")";
        }
        $stmt_nome->close();
    }

    // Buscar registos de ponto para o utilizador alvo
    $sql_registos_usuario = "SELECT momento_entrada, momento_saida, observacoes 
                             FROM registros_ponto 
                             WHERE id_usuario = ? AND momento_saida IS NOT NULL 
                             ORDER BY momento_entrada DESC";
    $stmt_registos = $conexao->prepare($sql_registos_usuario);
    if ($stmt_registos) {
        $stmt_registos->bind_param("i", $id_usuario_alvo);
        $stmt_registos->execute();
        $resultado_registos = $stmt_registos->get_result();
        $total_segundos_trabalhados = 0;
        while ($registo = $resultado_registos->fetch_assoc()) {
            $registos_do_usuario[] = $registo;
            // Calcular duração para o total
            $entrada = strtotime($registo['momento_entrada']);
            $saida = strtotime($registo['momento_saida']);
            if ($saida > $entrada) {
                $total_segundos_trabalhados += ($saida - $entrada);
            }
        }
        $stmt_registos->close();

        $total_horas_calc = floor($total_segundos_trabalhados / 3600);
        $minutos_restantes_calc = floor(($total_segundos_trabalhados % 3600) / 60);
        $total_horas_usuario_formatado = sprintf("%02d:%02d", $total_horas_calc, $minutos_restantes_calc);
    }
} else {
    // Redirecionar ou mostrar erro se id_usuario não for fornecido
    $_SESSION['feedback_mensagem'] = "ID de utilizador não fornecido para visualização.";
    $_SESSION['feedback_tipo'] = "erro";
    // O nome do ficheiro que lista os utilizadores foi atualizado para admin_listar_usuarios_frequencia.php
    header("Location: admin_visualizar_pontos.php"); 
    exit();
}

$conexao->close();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controlo de Frequência - <?php echo htmlspecialchars(explode(" (", $nome_usuario_alvo)[0]); ?></title>
    <link rel="stylesheet" type="text/css" href="estilo.css">
    <style>
        .ufrpe-header {
            display: flex; /* Habilita Flexbox */
            align-items: center; /* Alinha itens verticalmente ao centro */
            justify-content: center; /* Centraliza o conteúdo horizontalmente (opcional) */
            margin-bottom: 30px;
            border-bottom: 2px solid #004422; /* Uma cor institucional da UFRPE (exemplo) */
            padding-bottom: 15px;
        }
        .ufrpe-logo {
            max-width: 150px; /* Ajuste o tamanho conforme necessário */
            height: auto;
            margin-right: 20px; /* Espaço entre o logo e o texto */
        }
        .ufrpe-header-text {
            text-align: left; /* Alinha o texto à esquerda dentro do seu container */
            line-height: 1.3;
        }
        .ufrpe-header-text h1 {
            font-size: 1.2em; /* Ajustado */
            font-weight: bold;
            color: #004422; /* Cor institucional (exemplo) */
            margin: 0;
        }
        .ufrpe-header-text h2 {
            font-size: 1em; /* Ajustado */
            font-weight: normal;
            color: #333;
            margin: 2px 0;
        }
        .ufrpe-header-text h3 {
            font-size: 0.9em; /* Ajustado */
            font-weight: normal;
            color: #333;
            margin: 2px 0;
        }
        .frequency-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 0.9em;
        }
        .frequency-table th, .frequency-table td {
            border: 1px solid #b0bec5;
            padding: 10px;
            text-align: center;
        }
        .frequency-table th {
            background-color: #eceff1;
            color: #37474f;
            font-weight: 600;
        }
        .frequency-table td.observacoes {
            text-align: left;
            max-width: 250px;
            word-wrap: break-word;
        }
        .total-geral-horas {
            margin-top: 20px;
            font-size: 1.1em;
            font-weight: bold;
            text-align: right;
        }
        .no-data {
            text-align: center;
            font-style: italic;
            color: #78909c;
            margin-top: 20px;
        }
        .page-title { /* Para o título "Controlo de Frequência" */
            text-align:left; 
            font-size:1.4em; 
            margin-top:30px; 
            margin-bottom:5px;
            color: #2c3e50;
        }
        .user-info { /* Para o nome do estagiário */
            text-align:left; 
            margin-bottom:25px;
            font-size: 1.1em;
        }
    </style>
</head>
<body>
    <div class="container" style="max-width: 850px;"> <!-- Aumentei um pouco a largura do container */ -->
        <div class="ufrpe-header">
            <img src="https://www.ufrpe.br/sites/default/files/brasao_ufrpe_horizontal_cor_3.png" alt="Logótipo UFRPE" class="ufrpe-logo" 
                 onerror="this.alt='Logótipo da UFRPE não pôde ser carregado'; this.style.display='none';">
            <div class="ufrpe-header-text">
                <h1>UNIVERSIDADE FEDERAL RURAL DE PERNAMBUCO - UFRPE</h1>
                <h2>PRÓ-REITORIA DE ENSINO DE GRADUAÇÃO</h2>
                <h3>COORDENAÇÃO GERAL DE ESTÁGIO</h3>
            </div>
        </div>

        <h2 class="page-title">Controlo de Frequência</h2>
        <p class="user-info"><strong>Estagiário(a):</strong> <?php echo htmlspecialchars($nome_usuario_alvo); ?></p>

        <?php if (!empty($registos_do_usuario)): ?>
            <table class="frequency-table">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Entrada</th>
                        <th>Saída</th>
                        <th>Duração</th>
                        <th class="observacoes">Observações</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registos_do_usuario as $index => $registo): ?>
                        <tr>
                            <td><?php echo htmlspecialchars(date('d/m/Y', strtotime($registo['momento_entrada']))); ?></td>
                            <td><?php echo htmlspecialchars(date('H:i:s', strtotime($registo['momento_entrada']))); ?></td>
                            <td><?php echo htmlspecialchars(date('H:i:s', strtotime($registo['momento_saida']))); ?></td>
                            <td>
                                <?php
                                    $entrada_ts = strtotime($registo['momento_entrada']);
                                    $saida_ts = strtotime($registo['momento_saida']);
                                    if ($saida_ts > $entrada_ts) {
                                        $diff_secs = $saida_ts - $entrada_ts;
                                        $h = floor($diff_secs / 3600);
                                        $m = floor(($diff_secs % 3600) / 60);
                                        printf("%02d:%02d", $h, $m);
                                    } else {
                                        echo "Inválido";
                                    }
                                ?>
                            </td>
                            <td class="observacoes"><?php echo nl2br(htmlspecialchars($registo['observacoes'] ?? '')); ?></td>
                            <td>
                                <button type="button" class="editar-btn" 
                                    data-index="<?php echo $index; ?>"
                                    data-entrada="<?php echo htmlspecialchars($registo['momento_entrada']); ?>"
                                    data-saida="<?php echo htmlspecialchars($registo['momento_saida']); ?>"
                                    data-observacoes="<?php echo htmlspecialchars($registo['observacoes'] ?? ''); ?>"
                                >Editar</button>
                                <button type="button" class="excluir-btn" 
                                    data-index="<?php echo $index; ?>"
                                    data-entrada="<?php echo htmlspecialchars($registo['momento_entrada']); ?>"
                                    data-saida="<?php echo htmlspecialchars($registo['momento_saida']); ?>"
                                    style="margin-left:8px; background:#dc3545; color:#fff; border:none; padding:6px 12px; border-radius:4px; cursor:pointer;"
                                >Excluir</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align:right; font-weight:bold;">Total de Horas do Período:</td>
                        <td style="font-weight:bold;"><?php echo $total_horas_usuario_formatado; ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>

            <!-- Modal de Edição -->
            <div id="modal-editar" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.4); z-index:9999; align-items:center; justify-content:center;">
                <div style="background:#fff; padding:30px; border-radius:8px; min-width:320px; max-width:90vw; position:relative;">
                    <h3>Editar Registro de Frequência</h3>
                    <form id="form-editar-registro" method="POST" action="admin_editar_registro.php">
                        <input type="hidden" name="id_usuario" value="<?php echo $id_usuario_alvo; ?>">
                        <input type="hidden" name="registro_index" id="registro_index">
                        <label>Entrada:<br>
                            <input type="datetime-local" name="momento_entrada" id="modal_entrada" required>
                        </label><br><br>
                        <label>Saída:<br>
                            <input type="datetime-local" name="momento_saida" id="modal_saida" required>
                        </label><br><br>
                        <label>Observações:<br>
                            <textarea name="observacoes" id="modal_observacoes" rows="3" style="width:100%;"></textarea>
                        </label><br><br>
                        <button type="submit">Salvar</button>
                        <button type="button" onclick="fecharModal()" style="margin-left:10px;">Cancelar</button>
                    </form>
                    <span style="position:absolute; top:10px; right:15px; cursor:pointer; font-size:18px;" onclick="fecharModal()">&times;</span>
                </div>
            </div>

            <!-- Modal de Exclusão -->
            <div id="modal-excluir" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.4); z-index:9999; align-items:center; justify-content:center;">
                <div style="background:#fff; padding:30px; border-radius:8px; min-width:320px; max-width:90vw; position:relative;">
                    <h3>Confirmar Exclusão</h3>
                    <form id="form-excluir-registro" method="POST" action="admin_excluir_registro.php">
                        <input type="hidden" name="id_usuario" value="<?php echo $id_usuario_alvo; ?>">
                        <input type="hidden" name="registro_index" id="excluir_registro_index">
                        <input type="hidden" name="momento_entrada" id="excluir_momento_entrada">
                        <input type="hidden" name="momento_saida" id="excluir_momento_saida">
                        <p>Tem certeza que deseja excluir este registro de frequência?</p>
                        <p style="font-size:0.95em; color:#555; margin-bottom:10px;">
                            <span id="excluir_info"></span>
                        </p>
                        <button type="submit" style="background:#dc3545; color:#fff;">Excluir</button>
                        <button type="button" onclick="fecharModalExcluir()" style="margin-left:10px;">Cancelar</button>
                    </form>
                    <span style="position:absolute; top:10px; right:15px; cursor:pointer; font-size:18px;" onclick="fecharModalExcluir()">&times;</span>
                </div>
            </div>

        <?php else: ?>
            <p class="no-data">Nenhum registo de frequência completo encontrado para este utilizador.</p>
        <?php endif; ?>

        <p style="text-align:center; margin-top:30px;">
            <a href="admin_gerar_pdf_frequencia.php?id_usuario=<?php echo $id_usuario_alvo; ?>" class="button-ponto" style="background-color: #28a745; display:inline-block; width:auto; margin-right:10px;">Gerar PDF</a>
            <a href="admin_visualizar_pontos.php" class="button-ponto" style="background-color: #6c757d; display:inline-block; width:auto;">Voltar à Lista de Utilizadores</a>
        </p>
    </div>

    <script>
    function abrirModalEditar(btn) {
        document.getElementById('registro_index').value = btn.getAttribute('data-index');
        // Converter para formato datetime-local (YYYY-MM-DDTHH:MM)
        let entrada = btn.getAttribute('data-entrada').replace(' ', 'T').slice(0,16);
        let saida = btn.getAttribute('data-saida').replace(' ', 'T').slice(0,16);
        document.getElementById('modal_entrada').value = entrada;
        document.getElementById('modal_saida').value = saida;
        document.getElementById('modal_observacoes').value = btn.getAttribute('data-observacoes');
        document.getElementById('modal-editar').style.display = 'flex';
    }
    function fecharModal() {
        document.getElementById('modal-editar').style.display = 'none';
    }
    function abrirModalExcluir(btn) {
        document.getElementById('excluir_registro_index').value = btn.getAttribute('data-index');
        document.getElementById('excluir_momento_entrada').value = btn.getAttribute('data-entrada');
        document.getElementById('excluir_momento_saida').value = btn.getAttribute('data-saida');
        document.getElementById('excluir_info').innerText = `Entrada: ${btn.getAttribute('data-entrada').replace('T',' ')} | Saída: ${btn.getAttribute('data-saida').replace('T',' ')}`;
        document.getElementById('modal-excluir').style.display = 'flex';
    }
    function fecharModalExcluir() {
        document.getElementById('modal-excluir').style.display = 'none';
    }
    document.querySelectorAll('.editar-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            abrirModalEditar(this);
        });
    });
    document.querySelectorAll('.excluir-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            abrirModalExcluir(this);
        });
    });
    </script>
</body>
</html>
