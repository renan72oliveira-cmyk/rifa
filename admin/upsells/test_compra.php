<?php
// Página de teste para simular uma tela de compra
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste - Tela de Compra</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .product-info {
            text-align: center;
            margin-bottom: 30px;
        }
        .product-info h1 {
            color: #333;
            margin-bottom: 10px;
        }
        .product-info p {
            color: #666;
            font-size: 18px;
        }
        .purchase-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 18px;
            cursor: pointer;
            width: 100%;
        }
        .btn:hover {
            background: #0056b3;
        }
        .info-box {
            background: #e3f2fd;
            border: 1px solid #2196f3;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="product-info">
            <h1>🎯 Produto de Teste</h1>
            <p>Esta é uma página de teste para simular uma tela de compra</p>
        </div>
        
        <div class="purchase-form">
            <h3>Informações da Compra</h3>
            <div class="form-group">
                <label>Quantidade de Cotas:</label>
                <select>
                    <option value="10">10 cotas - R$ 7,00</option>
                    <option value="25">25 cotas - R$ 17,50</option>
                    <option value="50">50 cotas - R$ 35,00</option>
                    <option value="100">100 cotas - R$ 70,00</option>
                    <option value="200">200 cotas - R$ 140,00</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Nome:</label>
                <input type="text" placeholder="Seu nome completo">
            </div>
            
            <div class="form-group">
                <label>Telefone:</label>
                <input type="tel" placeholder="(11) 99999-9999">
            </div>
            
            <button class="btn">Finalizar Compra</button>
        </div>
        
        <div class="info-box">
            <strong>📋 Instruções para Teste:</strong>
            <ul>
                <li>Esta página simula uma tela de compra</li>
                <li>O upsell deve aparecer após 3 segundos</li>
                <li>Se não aparecer, verifique se o script está sendo carregado</li>
                <li>Abra o console do navegador para ver erros</li>
            </ul>
        </div>
    </div>

    <!-- Script de Upsell -->
    <script src="/assets/js/upsell-simple.js"></script>
    
    <script>
        // Log para debug
        console.log('Página de teste carregada');
        console.log('URL atual:', window.location.href);
        console.log('Script de upsell deve carregar em 3 segundos...');
    </script>
</body>
</html>
