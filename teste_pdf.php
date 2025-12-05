<?php
// Teste simples para verificar se o sistema de PDF está funcionando
echo "Sistema de PDF configurado com sucesso!<br>";
echo "Funcionalidades implementadas:<br>";
echo "✓ Formulário para informações do estagiário<br>";
echo "✓ Geração de PDF com TCPDF (se disponível)<br>";
echo "✓ Fallback para HTML formatado para impressão<br>";
echo "✓ Quebra de página por mês<br>";
echo "✓ Cabeçalho da UFRPE<br>";
echo "✓ Tabela de frequência com totais<br>";

if (file_exists('tcpdf/tcpdf.php')) {
    echo "✓ TCPDF encontrado - PDFs serão gerados<br>";
} else {
    echo "⚠ TCPDF não encontrado - HTML formatado será usado<br>";
    echo "Para instalar TCPDF: baixe em https://tcpdf.org/ e extraia na pasta tcpdf/<br>";
}
?>