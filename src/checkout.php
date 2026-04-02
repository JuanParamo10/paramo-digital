<?php
// 1. Conexión a la base de datos
require_once 'config/database.php';

// Validamos que el enlace traiga un ID de orden
if (!isset($_GET['orden']) || empty($_GET['orden'])) {
    die("<h2 style='text-align:center; margin-top:50px; font-family:sans-serif;'>Enlace de pago inválido o caducado.</h2>");
}

$id_orden = htmlspecialchars($_GET['orden']);

try {
    // 2. Buscamos los detalles de la orden en la base de datos
    $stmt = $pdo->prepare("SELECT * FROM ordenes_pago WHERE id_orden = :id");
    $stmt->execute([':id' => $id_orden]);
    $orden = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$orden) {
        die("<h2 style='text-align:center; margin-top:50px; font-family:sans-serif;'>La orden solicitada no existe.</h2>");
    }

    // 3. Verificamos si ya está pagada para no cobrar doble
    $ya_pagado = ($orden['estado'] === 'aprobado');
    $link_mercadopago = "#";

    // 4. Si NO está pagada, nos conectamos a la API de Mercado Pago
    if (!$ya_pagado) {
        
        // ====================================================================
        // ⚠️ REEMPLAZA ESTO CON TU ACCESS TOKEN DE MERCADO PAGO (PRODUCCIÓN)
        // Lo consigues en: https://www.mercadopago.com.co/developers/panel/credentials
        // ====================================================================
        $access_token = "TEST-XXXXXXXXXXXXXXX-XXXXXX-XXXXXXXXXXXXXXXXXXXXXXXXXXXXXXXX"; 
        
        // Preparamos los datos del cobro
        $preference_data = [
            "items" => [
                [
                    "title" => "Páramo Digital: " . $orden['concepto'],
                    "quantity" => 1,
                    "unit_price" => (float) $orden['monto'],
                    "currency_id" => "COP" // Pesos Colombianos
                ]
            ],
            // external_reference es VITAL: es como Mercado Pago sabe qué orden se pagó
            "external_reference" => $orden['id_orden'], 
            "back_urls" => [
                "success" => "http://localhost:8080/exito.php", // A donde va si paga bien
                "failure" => "http://localhost:8080/error.php", // Si falla la tarjeta
                "pending" => "http://localhost:8080/pendiente.php"
            ],
            "auto_return" => "approved"
        ];

        // Hacemos la petición (cURL) a los servidores de Mercado Pago
        $ch = curl_init("https://api.mercadopago.com/checkout/preferences");
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $access_token,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($preference_data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $response = curl_exec($ch);
        curl_close($ch);

        $mp_data = json_decode($response, true);
        
        // Si Mercado Pago nos responde bien, nos da el link oficial de cobro (init_point)
        if (isset($mp_data['init_point'])) {
            $link_mercadopago = $mp_data['init_point'];
        }
    }

} catch(PDOException $e) {
    die("Error de base de datos: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resumen de Pago | Páramo Digital</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="css/style.css">
    
    <style>
        body { background-color: #f8fafc; display: flex; flex-direction: column; min-height: 100vh; }
        
        .checkout-header { background: var(--dark); padding: 20px 0; text-align: center; color: white; }
        .checkout-header .logo { font-family: var(--font-heading); font-size: 1.5rem; display: flex; justify-content: center; align-items: center; gap: 10px; }
        .checkout-header .logo i { color: var(--primary); font-size: 1.8rem; }
        
        .checkout-container { max-width: 500px; margin: 40px auto; padding: 0 20px; width: 100%; flex-grow: 1; }
        .checkout-card { background: white; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); overflow: hidden; border: 1px solid #e2e8f0; }
        
        .card-top { background: #f1f5f9; padding: 30px 20px; text-align: center; border-bottom: 1px solid #e2e8f0; }
        .card-top h2 { font-size: 1.2rem; color: var(--text-muted); font-weight: 600; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 1px; }
        .amount { font-size: 2.8rem; font-family: var(--font-heading); color: var(--dark); font-weight: 800; line-height: 1; }
        .currency { font-size: 1.2rem; color: var(--text-muted); vertical-align: middle; }
        
        .card-body { padding: 30px; }
        .order-detail { display: flex; justify-content: space-between; margin-bottom: 15px; border-bottom: 1px dashed #e2e8f0; padding-bottom: 15px; }
        .order-detail:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .detail-label { color: var(--text-muted); font-weight: 600; }
        .detail-value { color: var(--dark); font-weight: 700; text-align: right; }
        
        .btn-mercadopago { display: block; background: #009ee3; color: white; text-align: center; padding: 16px; border-radius: 8px; font-family: var(--font-heading); font-weight: 700; font-size: 1.1rem; margin-top: 30px; transition: 0.3s; }
        .btn-mercadopago:hover { background: #0087c1; transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0, 158, 227, 0.3); color: white; }
        
        .btn-success { display: block; background: #10b981; color: white; text-align: center; padding: 16px; border-radius: 8px; font-family: var(--font-heading); font-weight: 700; font-size: 1.1rem; margin-top: 30px; cursor: default; }

        .secure-badges { text-align: center; margin-top: 25px; color: var(--text-muted); font-size: 0.85rem; display: flex; justify-content: center; align-items: center; gap: 15px; }
        .secure-badges i { font-size: 1.2rem; color: #10b981; }
        
        .footer-checkout { text-align: center; padding: 20px; color: var(--text-muted); font-size: 0.85rem; }
    </style>
</head>
<body>

    <header class="checkout-header">
        <div class="logo">
            <i class='bx bx-code-alt'></i> PÁRAMO<strong>DIGITAL</strong>
        </div>
    </header>

    <main class="checkout-container">
        <div class="checkout-card">
            <div class="card-top">
                <h2>Total a Pagar</h2>
                <div class="amount"><span class="currency">COP $</span><?= number_format($orden['monto'], 0, ',', '.') ?></div>
            </div>
            
            <div class="card-body">
                <div class="order-detail">
                    <span class="detail-label">Cliente:</span>
                    <span class="detail-value"><?= htmlspecialchars($orden['nombre_cliente']) ?></span>
                </div>
                <div class="order-detail">
                    <span class="detail-label">Concepto:</span>
                    <span class="detail-value"><?= htmlspecialchars($orden['concepto']) ?></span>
                </div>
                <div class="order-detail">
                    <span class="detail-label">ID Orden:</span>
                    <span class="detail-value"><?= htmlspecialchars($orden['id_orden']) ?></span>
                </div>

                <?php if ($ya_pagado): ?>
                    <div class="btn-success">
                        <i class='bx bx-check-circle'></i> Esta orden ya fue pagada
                    </div>
                <?php else: ?>
                    <a href="<?= $link_mercadopago ?>" class="btn-mercadopago">
                        Pagar con Mercado Pago
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="secure-badges">
            <span><i class='bx bx-lock-alt'></i> Checkout Seguro</span>
            <span><i class='bx bx-check-shield'></i> Protección SSL</span>
        </div>
    </main>

    <footer class="footer-checkout">
        &copy; <?= date('Y') ?> Páramo Digital. Todos los derechos reservados.
    </footer>

</body>
</html>