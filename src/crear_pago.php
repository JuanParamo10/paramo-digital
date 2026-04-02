<?php
// =========================================================================================
// 1. INICIO DE SESIÓN Y CONFIGURACIÓN
// =========================================================================================
session_start();

require 'vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Lógica de Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: crear_pago.php");
    exit();
}

$error_login = '';

// Lógica de Autenticación Segura
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_login'])) {
    $user_ingresado = $_POST['username'];
    $pass_ingresado = $_POST['password'];

    $usuario_real = $_ENV['ADMIN_USER'];
    $hash_real = $_ENV['ADMIN_PASS_HASH'];

    if ($user_ingresado === $usuario_real && password_verify($pass_ingresado, $hash_real)) {
        session_regenerate_id(true); 
        $_SESSION['admin_autorizado'] = true;
        header("Location: crear_pago.php");
        exit();
    } else {
        $error_login = "<div class='error-box' style='margin-bottom: 20px; font-size: 0.9rem;'><i class='bx bx-shield-x'></i> Credenciales incorrectas. Acceso denegado.</div>";
    }
}

// =========================================================================================
// 2. MURO DE SEGURIDAD: LOGIN
// =========================================================================================
if (!isset($_SESSION['admin_autorizado']) || $_SESSION['admin_autorizado'] !== true) {
?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Login Seguro | Páramo Digital</title>
        <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&display=swap" rel="stylesheet">
        <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
        <style>
            body { background-color: #0f172a; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; font-family: 'Montserrat', sans-serif; }
            .login-card { background: white; padding: 40px; border-radius: 12px; width: 100%; max-width: 380px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5); text-align: center; }
            .login-card i.main-icon { font-size: 4rem; color: #0284c7; margin-bottom: 10px; }
            .login-card h2 { margin: 0 0 5px 0; color: #0f172a; font-weight: 800; }
            .login-card p { color: #64748b; font-size: 0.9rem; margin-bottom: 25px; }
            .form-group { text-align: left; margin-bottom: 20px; position: relative; }
            .form-group i { position: absolute; left: 15px; top: 14px; color: #94a3b8; font-size: 1.2rem; }
            .form-group input { width: 100%; padding: 12px 15px 12px 45px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 1rem; box-sizing: border-box; outline: none; transition: 0.3s; }
            .form-group input:focus { border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2,132,199,0.1); }
            .btn-login { width: 100%; background: #0284c7; color: white; border: none; padding: 14px; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: 0.3s; }
            .btn-login:hover { background: #0369a1; }
            .error-box { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 6px; display: flex; align-items: center; gap: 8px; border: 1px solid #f87171; }
        </style>
    </head>
    <body>
        <div class="login-card">
            <i class='bx bx-lock-alt main-icon'></i>
            <h2>Área Restringida</h2>
            <p>Terminal Administrativa Páramo Digital</p>
            <?= $error_login ?>
            <form method="POST">
                <div class="form-group">
                    <i class='bx bx-user'></i>
                    <input type="text" name="username" required placeholder="Usuario" autocomplete="off">
                </div>
                <div class="form-group">
                    <i class='bx bx-key'></i>
                    <input type="password" name="password" required placeholder="Contraseña">
                </div>
                <button type="submit" name="btn_login" class="btn-login">Acceder al Sistema</button>
            </form>
        </div>
    </body>
    </html>
<?php
    exit(); 
}

// =========================================================================================
// 3. LÓGICA DEL DASHBOARD (Solo si está logueado)
// =========================================================================================

require_once 'config/database.php';

$mensaje = '';
$link_pago_generado = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['btn_generar_pago'])) {
    $nombre = htmlspecialchars($_POST['nombre_cliente']);
    $email = htmlspecialchars($_POST['email_cliente']);
    $concepto = htmlspecialchars($_POST['concepto']);
    $monto = $_POST['monto'];

    $id_orden = "PAR-" . strtoupper(uniqid()); 

    try {
        $sql = "INSERT INTO ordenes_pago (id_orden, nombre_cliente, email_cliente, concepto, monto, estado) 
                VALUES (:id, :nombre, :email, :concepto, :monto, 'pendiente')";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id' => $id_orden,
            ':nombre' => $nombre,
            ':email' => $email,
            ':concepto' => $concepto,
            ':monto' => $monto
        ]);

        $protocolo = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $dominio = $_SERVER['HTTP_HOST'];
        $ruta_base = dirname($_SERVER['PHP_SELF']);
        $link_pago_generado = $protocolo . "://" . $dominio . $ruta_base . "/procesar_pago.php?orden=" . $id_orden;

        // NOTIFICACIÓN A TELEGRAM
        $mensaje_telegram = "🟢 <b>NUEVA ORDEN CREADA</b>\n\n";
        $mensaje_telegram .= "👤 <b>Cliente:</b> " . $nombre . "\n";
        $mensaje_telegram .= "💼 <b>Concepto:</b> " . $concepto . "\n";
        $mensaje_telegram .= "💰 <b>Monto:</b> $" . number_format($monto, 0, ',', '.') . " COP\n";
        $mensaje_telegram .= "🆔 <b>Orden:</b> " . $id_orden . "\n\n";
        $mensaje_telegram .= "🔗 <b>Link de Pago:</b>\n" . $link_pago_generado;

        $url_telegram = "https://api.telegram.org/bot" . $_ENV['TELEGRAM_BOT_TOKEN'] . "/sendMessage";
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url_telegram);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, [
            'chat_id' => $_ENV['TELEGRAM_CHAT_ID'],
            'text' => $mensaje_telegram,
            'parse_mode' => 'HTML'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($ch);
        curl_close($ch);

        $mensaje = "
        <div class='success-box'>
            <div class='success-header'>
                <i class='bx bxs-check-circle'></i>
                <div>
                    <h4>Orden Creada Exitosamente</h4>
                    <p>ID de Transacción: <strong>$id_orden</strong></p>
                </div>
            </div>
            <div class='link-box'>
                <input type='text' id='pagoLink' value='$link_pago_generado' readonly>
                <button type='button' onclick='copiarLink()' class='btn-copy' id='copyBtn'>
                    <i class='bx bx-copy'></i> Copiar Link
                </button>
            </div>
        </div>";

    } catch(PDOException $e) {
        $mensaje = "<div class='error-box'><i class='bx bx-error-circle'></i> Error: " . $e->getMessage() . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Financiero | Páramo Digital</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;800&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        body { background-color: #f1f5f9; margin: 0; font-family: 'Open Sans', sans-serif;}
        .admin-navbar { background: #0f172a; padding: 15px 40px; display: flex; justify-content: space-between; align-items: center; color: white; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .admin-navbar .logo { font-family: 'Montserrat', sans-serif; font-size: 1.2rem; font-weight: 800; display: flex; align-items: center; gap: 8px; }
        .admin-navbar .logo i { color: #0284c7; font-size: 1.5rem; }
        .admin-user { display: flex; align-items: center; gap: 20px; font-size: 0.9rem; color: #cbd5e1; }
        .btn-logout { background: transparent; color: #f87171; border: 1px solid #f87171; padding: 6px 12px; border-radius: 6px; cursor: pointer; text-decoration: none; display: flex; align-items: center; gap: 5px; transition: 0.3s; font-weight: 600;}
        .btn-logout:hover { background: #f87171; color: white; }
        .admin-container { max-width: 650px; margin: 60px auto; padding: 0 20px; }
        .admin-card { background: white; border-radius: 12px; padding: 40px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); border: 1px solid #e2e8f0; }
        .admin-header { margin-bottom: 30px; border-bottom: 1px solid #f1f5f9; padding-bottom: 20px; text-align: center; }
        .admin-header h2 { font-size: 1.8rem; color: #0f172a; margin: 0 0 5px 0; font-family: 'Montserrat', sans-serif;}
        .form-group { margin-bottom: 25px; }
        .form-group label { display: block; font-size: 0.8rem; text-transform: uppercase; color: #64748b; margin-bottom: 8px; font-weight: 700; }
        .input-with-icon { position: relative; display: flex; align-items: center; }
        .input-with-icon i { position: absolute; left: 15px; color: #94a3b8; font-size: 1.2rem; }
        .input-with-icon input { width: 100%; height: 50px; padding-left: 45px; padding-right: 15px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 1rem; color: #0f172a; font-weight: 600; outline: none; transition: 0.3s; box-sizing: border-box;}
        .input-with-icon input:focus { background: white; border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2,132,199,0.1); }
        .btn-primary { background: #0284c7; color: white; border: none; width: 100%; height: 50px; border-radius: 8px; font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: 0.3s; font-family: 'Montserrat', sans-serif;}
        .btn-primary:hover { background: #0369a1; }
        .success-box { background: #ecfdf5; border: 1px solid #10b981; border-radius: 8px; padding: 25px; margin-bottom: 30px; }
        .success-header { display: flex; align-items: center; gap: 15px; margin-bottom: 20px; }
        .success-header i { font-size: 3rem; color: #10b981; }
        .success-header h4 { color: #065f46; margin: 0; font-size: 1.2rem; }
        .success-header p { color: #047857; margin: 5px 0 0 0; font-size: 0.9rem; }
        .link-box { display: flex; gap: 10px; }
        .link-box input { flex: 1; padding: 12px 15px; border: 1px solid #a7f3d0; border-radius: 6px; background: white; color: #065f46; font-family: monospace; font-size: 0.95rem; }
        .btn-copy { background: #10b981; color: white; border: none; padding: 0 20px; border-radius: 6px; cursor: pointer; font-weight: 600; display: flex; align-items: center; gap: 5px; transition: 0.3s; }
        .btn-copy:hover { background: #059669; }
        .error-box { background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; font-weight: 600; border: 1px solid #f87171; }
    </style>
</head>
<body>

    <header class="admin-navbar">
        <div class="logo">
            <i class='bx bx-code-alt'></i> PÁRAMO<strong>ADMIN</strong>
        </div>
        <div class="admin-user">
            <span>Terminal Autorizada</span>
            <a href="?logout=1" class="btn-logout"><i class='bx bx-log-out'></i> Salir</a>
        </div>
    </header>

    <div class="admin-container">
        <div class="admin-card">
            <div class="admin-header">
                <h2><i class='bx bx-credit-card-front text-primary'></i> Generar Link de Pago</h2>
            </div>
            
            <?= $mensaje ?>

            <form method="POST">
                <div class="form-group">
                    <label>Nombre del Cliente o Empresa</label>
                    <div class="input-with-icon">
                        <i class='bx bx-user'></i>
                        <input type="text" name="nombre_cliente" required placeholder="Ej: Juan Pérez">
                    </div>
                </div>
                <div class="form-group">
                    <label>Correo Electrónico</label>
                    <div class="input-with-icon">
                        <i class='bx bx-envelope'></i>
                        <input type="email" name="email_cliente" required placeholder="Ej: cliente@correo.com">
                    </div>
                </div>
                <div class="form-group">
                    <label>Concepto del Pago</label>
                    <div class="input-with-icon">
                        <i class='bx bx-briefcase'></i>
                        <input type="text" name="concepto" required placeholder="Ej: Anticipo 50% - Plan Ecommerce">
                    </div>
                </div>
                <div class="form-group">
                    <label>Monto a Cobrar (COP - Sin puntos)</label>
                    <div class="input-with-icon">
                        <i class='bx bx-dollar'></i>
                        <input type="number" name="monto" required placeholder="Ej: 2500000">
                    </div>
                </div>
                <button type="submit" name="btn_generar_pago" class="btn-primary">
                    <i class='bx bx-link'></i> Generar Orden Segura
                </button>
            </form>
        </div>
    </div>

    <script>
        function copiarLink() {
            var copyText = document.getElementById("pagoLink");
            var copyBtn = document.getElementById("copyBtn");
            copyText.select();
            copyText.setSelectionRange(0, 99999); 
            navigator.clipboard.writeText(copyText.value);
            copyBtn.innerHTML = "<i class='bx bx-check-double'></i> ¡Copiado!";
            setTimeout(function() {
                copyBtn.innerHTML = "<i class='bx bx-copy'></i> Copiar Link";
            }, 3000);
        }
    </script>
</body>
</html>