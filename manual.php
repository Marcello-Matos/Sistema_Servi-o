<?php
// manual.php

// SOLUÇÃO DEFINITIVA - Abrir o PDF diretamente
$arquivo = 'pdf/manual1.pdf';

if (file_exists($arquivo)) {
    // Definir headers para PDF
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="manual.pdf"');
    header('Content-Transfer-Encoding: binary');
    header('Accept-Ranges: bytes');
    header('Content-Length: ' . filesize($arquivo));
    
    // Ler e enviar o arquivo
    readfile($arquivo);
    exit;
} else {
    // Se não encontrar o arquivo, mostrar mensagem
    echo "<!DOCTYPE html>
    <html>
    <head>
        <title>Erro - Manual não encontrado</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                padding: 50px; 
                text-align: center; 
                background: #f8f9fa;
            }
            .error { 
                background: white; 
                padding: 30px; 
                border-radius: 10px; 
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
                max-width: 600px;
                margin: 0 auto;
            }
        </style>
    </head>
    <body>
        <div class='error'>
            <h1>❌ Manual não encontrado</h1>
            <p>O arquivo PDF não foi encontrado no caminho:</p>
            <p><code>pdf/manual1.pdf</code></p>
            <p>Verifique se o arquivo existe na pasta PDF.</p>
            <a href='dashboard.php' style='color: blue;'>← Voltar ao sistema</a>
        </div>
    </body>
    </html>";
}
?>