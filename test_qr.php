<?php
echo "<h1>Teste da Biblioteca phpqrcode</h1>";

// Verifica diferentes caminhos
$paths = [
    'gateway/phpqrcode/qrlib.php',
    __DIR__ . '/gateway/phpqrcode/qrlib.php',
    'includes/gateway/phpqrcode/qrlib.php',
    __DIR__ . '/includes/gateway/phpqrcode/qrlib.php'
];

echo "<h2>Verificando caminhos:</h2>";
foreach ($paths as $path) {
    $exists = file_exists($path);
    echo "<p><strong>$path:</strong> " . ($exists ? "✓ Existe" : "✗ Não existe") . "</p>";
}

// Testa se consegue incluir a biblioteca
echo "<h2>Testando inclusão da biblioteca:</h2>";
$qrlib_found = false;

foreach ($paths as $path) {
    if (file_exists($path)) {
        try {
            require_once $path;
            echo "<p style='color: green;'>✓ Biblioteca incluída com sucesso de: $path</p>";
            $qrlib_found = true;
            break;
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Erro ao incluir $path: " . $e->getMessage() . "</p>";
        }
    }
}

if ($qrlib_found) {
    echo "<h2>Testando geração de QR code:</h2>";
    
    // Testa com um código PIX simples
    $pix_code = "00020126860014br.gov.bcb.pix2564pix.bancoe2.com.br/qr/v3/at/a6b60ccd-126a-4028-9292-a30b665c124a5204000053039865802BR5912M15_BET_LTDA6005ABARE62070503***63046C29";
    
    try {
        // Gera o QR code em memória
        ob_start();
        QRcode::png($pix_code, NULL, 'M', 5, 2);
        $imageString = ob_get_contents();
        ob_end_clean();
        
        // Converte para base64
        $base64_image = base64_encode($imageString);
        
        echo "<p style='color: green;'>✓ QR code gerado com sucesso!</p>";
        echo "<p>Tamanho da imagem: " . strlen($imageString) . " bytes</p>";
        echo "<p>Tamanho base64: " . strlen($base64_image) . " caracteres</p>";
        
        // Exibe a imagem
        echo "<h3>QR Code gerado:</h3>";
        echo "<img src='data:image/png;base64,$base64_image' width='200' height='200' alt='QR Code PIX'>";
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Erro ao gerar QR code: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p style='color: red;'>✗ Nenhuma biblioteca phpqrcode foi encontrada!</p>";
}

echo "<hr>";
echo "<p><strong>Teste concluído!</strong></p>";
?>
