<?php
// 1. Requerimientos indispensables
require_once 'config/database.php';
require 'vendor/autoload.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;

// 2. Cargar variables de entorno
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// 3. Validar que venga una orden en la URL
if (!isset($_GET['orden']) || empty($_GET['orden'])) {
    mostrarError("Enlace de pago inválido", "No se detectó ningún número de orden en el enlace.");
}

$id_orden = $_GET['orden'];

try {
    // 4. Buscar la orden en la base de datos
    $stmt = $pdo->prepare("SELECT * FROM ordenes_pago WHERE id_orden = :id LIMIT 1");
    $stmt->execute([':id' => $id_orden]);
    $orden = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$orden) {
        mostrarError("Orden no encontrada", "El enlace de pago que intentas abrir no existe o ha caducado.");
    }

    // 5. Autenticar con Mercado Pago
    MercadoPagoConfig::setAccessToken($_ENV['ACCESS_TOKEN_MP']);
    $client = new PreferenceClient();

    // 6. Crear la preferencia de pago dinámica basada en la base de datos
    $preference = $client->create([
      "items" => array(
        array(
          "title" => $orden['concepto'],
          "quantity" => 1,
          "unit_price" => (float) $orden['monto']
        )
      ),
      // Dato CLAVE: Enviamos tu ID de orden a MP para que cuando paguen, 
      // Mercado Pago te avise "Hey, ya pagaron la orden PAR-123"
      "external_reference" => $orden['id_orden'], 
    ]);

    // 7. Redirigir al cliente a la pasarela de Mercado Pago
    header("Location: " . $preference->init_point);
    exit;

} catch (Exception $e) {
    mostrarError("Error del sistema", "No se pudo generar la pasarela de pago. Intenta más tarde.");
}

// ====================================================================
// FUNCIÓN PARA MOSTRAR ERRORES CON ESTILO (Si el link está mal)
// ====================================================================
function mostrarError($titulo, $descripcion) {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error de Pago | Páramo Digital</title>
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;800&display=swap" rel="stylesheet">
        <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
        <style>
            body { background-color: #f8fafc; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; font-family: 'Montserrat', sans-serif; }
            .error-card { background: white; padding: 40px; border-radius: 12px; max-width: 400px; text-align: center; box-shadow: 0 10px 25px rgba(0,0,0,0.05); border-top: 4px solid #ef4444; }
            .error-card i { font-size: 4rem; color: #ef4444; margin-bottom: 15px; }
            .error-card h2 { color: #0f172a; margin: 0 0 10px 0; font-weight: 800; }
            .error-card p { color: #64748b; font-size: 0.95rem; line-height: 1.5; margin-bottom: 0; }
        </style>
    </head>
    <body>
        <div class="error-card">
            <i class='bx bx-error-circle'></i>
            <h2><?= $titulo ?></h2>
            <p><?= $descripcion ?></p>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>