<?php
// Cargar el autoload y las variables de entorno
require 'vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

function enviarMensajeTelegram($mensaje) {
    $token = $_ENV['TELEGRAM_BOT_TOKEN'];
    $chat_id = $_ENV['TELEGRAM_CHAT_ID'];
    
    // La URL oficial de la API de Telegram
    $url = "https://api.telegram.org/bot" . $token . "/sendMessage";
    
    // Preparamos los datos que vamos a enviar
    $datos = [
        'chat_id' => $chat_id,
        'text' => $mensaje,
        'parse_mode' => 'HTML' // Para poder enviar textos en negrita o cursiva
    ];
    
    // Usamos cURL para hacer la petición a Telegram de forma silenciosa
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $datos);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $respuesta = curl_exec($ch);
    curl_close($ch);
    
    return $respuesta;
}

// ==========================================
// ¡HAGAMOS LA PRUEBA!
// ==========================================
$texto = "🚀 <b>¡Hola bro!</b>\nEste es tu bot reportándose desde el código fuente.";

enviarMensajeTelegram($texto);

echo "Mensaje enviado. ¡Revisa tu Telegram!";
?>