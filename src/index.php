<?php 
// NUEVO: Iniciamos la sesión para poder guardar mensajes temporales
session_start(); 

// 1. Inclusión de la base de datos
require_once 'config/database.php'; 

// Variable para mostrar el mensaje
$mensaje_estado = '';

// Revisamos si hay un mensaje guardado en la sesión (de un envío exitoso anterior)
if (isset($_SESSION['mensaje_flash'])) {
    $mensaje_estado = $_SESSION['mensaje_flash'];
    // Borramos el mensaje de la memoria para que NO vuelva a salir si recargan la página
    unset($_SESSION['mensaje_flash']); 
}

// 2. Procesamiento del formulario de contacto
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['contacto_submit'])) {
    // Limpieza de datos (Seguridad)
    $nombre = htmlspecialchars(strip_tags($_POST['nombre']));
    $telefono = htmlspecialchars(strip_tags($_POST['telefono']));
    $servicio = htmlspecialchars(strip_tags($_POST['servicio']));
    
    try {
        // ACCIÓN 1: Guardar en la Base de Datos (PDO)
        $sql = "INSERT INTO cotizaciones (nombre, telefono, servicio) VALUES (:nombre, :telefono, :servicio)";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':nombre', $nombre);
        $stmt->bindParam(':telefono', $telefono);
        $stmt->bindParam(':servicio', $servicio);
        $stmt->execute();

        // ACCIÓN 2: Enviar Correo Electrónico
        $para = "hola@paramodigital.com"; // <-- Tu correo real
        $asunto = "🔥 Nuevo Cliente Potencial: $nombre";
        
        $mensaje = "Has recibido una nueva solicitud en la web de Páramo Digital.\n\n";
        $mensaje .= "Detalles del cliente:\n";
        $mensaje .= "- Nombre: $nombre\n";
        $mensaje .= "- Teléfono / WhatsApp: $telefono\n";
        $mensaje .= "- Plan de Interés: $servicio\n\n";
        $mensaje .= "¡Contáctalo de inmediato para cerrar la venta!";
        
        $cabeceras = "From: notificaciones@paramodigital.com" . "\r\n" .
                     "Reply-To: no-reply@paramodigital.com" . "\r\n" .
                     "X-Mailer: PHP/" . phpversion();

        @mail($para, $asunto, $mensaje, $cabeceras);

        // NUEVO: Guardamos el mensaje en la Sesión en lugar de imprimirlo directo
        $_SESSION['mensaje_flash'] = "<div class='alert success'><i class='bx bx-check-circle'></i> ¡Excelente, $nombre! Hemos recibido tu solicitud. Te contactaremos muy pronto al $telefono.</div>";

        // NUEVO: Redirigimos a la página de forma "limpia" para matar el historial del POST
        header("Location: index.php#contacto");
        exit(); // Detenemos la ejecución del código aquí

    } catch(PDOException $e) {
        // Guardamos el mensaje de error también en la sesión
        $_SESSION['mensaje_flash'] = "<div class='alert' style='background: #fee2e2; color: #991b1b; padding: 15px; border-radius: 8px; margin-bottom: 20px;'><i class='bx bx-error-circle'></i> Tuvimos un problema técnico temporal. Por favor, haz clic en el botón de WhatsApp para contactarnos directamente.</div>";
        
        header("Location: index.php#contacto");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>



    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Páramo Digital | Soluciones Digitales Profesionales</title>
   <link rel="icon" type="image/png" href="logo.png">
    <meta name="description" content="Agencia de desarrollo web y software en Pitalito, Huila. Soluciones digitales que impulsan tu negocio.">
    <meta property="og:title" content="Páramo Digital | Soluciones Digitales Profesionales">
    <meta property="og:description" content="Desarrollamos soluciones digitales estratégicas que ayudan a empresas a aumentar sus ventas. Diseño web, tiendas virtuales y sistemas a la medida.">
    <meta property="og:image" content="https://tudominio.com/images/preview.png">
    <meta property="og:url" content="https://tudominio.com/">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Páramo Digital">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;800&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@700;800&display=swap" rel="stylesheet">
    
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-PG2W8HW8');</script>
<!-- End Google Tag Manager -->

</head>
<body>

<div id="preloader">
        <div class="loader-content">
            <i class='bx bx-code-alt loader-icon'></i>
            <span class="loader-text">PÁRAMO<strong>DIGITAL</strong></span>
        </div>
    </div>

<header class="navbar">
    <div class="nav-container">
        
        <a href="index.php" class="brand-container">
            <img src="logo.png" alt="Logo Páramo Digital" class="logo-principal">
        </a>

        <nav class="nav-links">
            <a href="#inicio">Inicio</a>
            <a href="#servicios">Servicios</a>
            <a href="#nosotros">Nosotros</a>
            <a href="#contacto" class="btn-primary-sm">Cotizar Proyecto</a>
        </nav>

    </div>
</header>

    <main>
      <section id="inicio" class="hero relative-hero hero-centered">
            <div class="hero-orbs">
                <div class="orb orb-1"></div>
                <div class="orb orb-2"></div>
                <div class="orb orb-3"></div>
            </div>

            <div class="container hero-content-centered relative-z">
                <div class="glass-badge-wrapper glass-badge-intro">
                    <div class="glass-badge">
                        <span class="badge-icon"><i class='bx bx-code-block'></i></span>
                        <span class="badge-text">Agencia de Desarrollo <strong class="highlight-text">Premium</strong></span>
                        <span class="badge-glow"></span>
                    </div>
                </div>
                
                <div class="hero-headline-centered">
                    <h1>Impulsamos tu negocio <br> con <span class="highlight typed-text"></span><span class="cursor">&nbsp;</span></h1>
                </div>
                
                <div class="hero-paragraph-centered">
                    <p>Desarrollamos soluciones digitales estratégicas que ayudan a empresas y emprendedores a escalar. Resultados medibles desde Pitalito para toda Colombia.</p>
                </div>
                
                <div class="hero-buttons-centered">
                    <a href="https://wa.me/573000000000?text=Hola,%20quiero%20cotizar%20un%20proyecto" target="_blank" class="btn-primary btn-glow">
                        <i class='bx bxl-whatsapp'></i> Cotizar Proyecto
                    </a>
                    <a href="#servicios" class="btn-outline glass-btn">Ver Soluciones</a>
                </div>
                
                <div class="hero-features-centered mt-2 text-white">
                    <span><i class='bx bx-check-shield text-primary'></i> Código Limpio</span>
                    <span><i class='bx bx-rocket text-primary'></i> Ultra Rápidos</span>
                    <span><i class='bx bx-support text-primary'></i> Soporte Local</span>
                </div>
            </div>
        </section>

        <section class="tech-stack section-padding">
            <div class="container text-center">
                <p class="tech-subtitle">TECNOLOGÍAS DE ALTO RENDIMIENTO QUE UTILIZAMOS</p>
                <div class="tech-icons">
                    <i class='bx bxl-php'></i>
                    <i class='bx bxl-javascript'></i>
                    <i class='bx bxl-html5'></i>
                    <i class='bx bxl-css3'></i>
                    <i class='bx bxl-docker'></i>
                    <i class='bx bxl-postgresql'></i>
                    <i class='bx bx-data' title="MySQL"></i>
                </div>
            </div>
        </section>

      <section id="servicios" class="services section-padding bg-light">
            <div class="container">
                <div class="section-header text-center">
                    <h2>Nuestros Planes y Servicios</h2>
                    <p>Encuentra la solución exacta que necesitas para crecer. Precios transparentes y sin sorpresas.</p>
                </div>

                <div class="pricing-grid">
                    <div class="pricing-card">
                        <div class="card-top-accent accent-green"></div>
                        <div class="card-header">
                            <div class="icon-wrapper glow-green">
                                <i class='bx bx-store'></i>
                            </div>
                            <h3>Plan Emprendedor</h3>
                            <div class="price-container">
                                <span class="currency">COP</span>
                                <span class="price">600.000</span>
                            </div>
                            <span class="plan-desc">Web básica profesional</span>
                        </div>
                        <ul class="features">
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Hasta 5 secciones</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Integración WhatsApp</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Hosting + Dominio (1 año)</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Certificado SSL</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Diseño Responsive</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Entrega en 5-7 días</li>
                        </ul>
                        <a href="#contacto" class="btn-outline full-width">Seleccionar Plan</a>
                    </div>

                    <div class="pricing-card popular-card">
                        <div class="popular-badge"><i class='bx bxs-star'></i> MÁS POPULAR</div>
                        <div class="card-header">
                            <div class="icon-wrapper glow-blue">
                                <i class='bx bx-buildings'></i>
                            </div>
                            <h3>Plan Empresarial</h3>
                            <div class="price-container">
                                <span class="currency">COP</span>
                                <span class="price">1.600.000</span>
                            </div>
                            <span class="plan-desc">Todo el plan emprendedor +</span>
                        </div>
                        <ul class="features">
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Hasta 10 secciones</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> SEO básico</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Correos corporativos</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Google Analytics</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Backups regulares</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Soporte 30 días</li>
                        </ul>
                        <a href="#contacto" class="btn-primary full-width">Seleccionar Plan</a>
                    </div>

                    <div class="pricing-card">
                        <div class="card-top-accent accent-purple"></div>
                        <div class="card-header">
                            <div class="icon-wrapper glow-purple">
                                <i class='bx bx-cart-alt'></i>
                            </div>
                            <h3>Plan Ecommerce</h3>
                            <div class="price-container">
                                <span class="currency">COP</span>
                                <span class="price">2.500.000</span>
                            </div>
                            <span class="plan-desc">Tu tienda virtual 24/7</span>
                        </div>
                        <ul class="features">
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Carrito de compras</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Pasarela de pago</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Hasta 50 productos</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Gestión de pedidos</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Capacitación</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Seguridad reforzada</li>
                        </ul>
                        <a href="#contacto" class="btn-outline full-width">Seleccionar Plan</a>
                    </div>
                </div>

                <div class="pricing-grid mt-3">
                     <div class="pricing-card">
                        <div class="card-top-accent accent-orange"></div>
                        <div class="card-header">
                            <div class="icon-wrapper glow-orange">
                                <i class='bx bx-diamond'></i>
                            </div>
                            <h3>Plan Premium</h3>
                            <div class="price-container">
                                <span class="currency">COP</span>
                                <span class="price">3.500.000</span>
                            </div>
                        </div>
                        <ul class="features">
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Diseño 100% personalizado</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Automatizaciones</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> SEO Intermedio</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Optimización avanzada</li>
                            <li><div class="check-bg"><i class='bx bx-check'></i></div> Integraciones empresariales</li>
                        </ul>
                    </div>

                    <div class="pricing-card dark-premium-card">
                        <div class="card-header">
                            <div class="icon-wrapper glow-red">
                                <i class='bx bx-code-block'></i>
                            </div>
                            <h3 class="text-white">Sistema Personalizado</h3>
                            <div class="price-container text-white">
                                <span class="currency">COP</span>
                                <span class="price">4.000.000</span>
                            </div>
                        </div>
                        <ul class="features text-white">
                            <li><div class="check-bg-dark"><i class='bx bx-check'></i></div> Desarrollo a la medida</li>
                            <li><div class="check-bg-dark"><i class='bx bx-check'></i></div> Base de Datos compleja</li>
                            <li><div class="check-bg-dark"><i class='bx bx-check'></i></div> Login y Roles de usuarios</li>
                            <li><div class="check-bg-dark"><i class='bx bx-check'></i></div> Panel Administrativo</li>
                            <li><div class="check-bg-dark"><i class='bx bx-check'></i></div> Soporte de 60 días</li>
                        </ul>
                    </div>
                </div>

                <div class="subscription-banner mt-3 glass-banner">
                    <div class="sub-plan">
                        <div class="sub-header">
                            <i class='bx bxs-calendar-star text-primary'></i>
                            <h4>Suscripción Digital</h4>
                        </div>
                        <p class="sub-price">CO$ 150.000 <span>/ mensual</span></p>
                        <p class="sub-desc">Web Profesional, Hosting, Dominio, Cambios pequeños, Soporte, Seguridad.</p>
                    </div>
                    <div class="divider"></div>
                    <div class="sub-plan">
                        <div class="sub-header">
                            <i class='bx bxs-wrench text-primary'></i>
                            <h4>Plan Mantenimiento</h4>
                        </div>
                        <p class="sub-price">CO$ 80.000 <span>/ mensual</span></p>
                        <p class="sub-desc">Actualizaciones, Backups, Soporte técnico, Cambios básicos de contenido.</p>
                    </div>
                </div>
            </div>
        </section>

        <section id="portafolio" class="portfolio section-padding">
            <div class="container">
                <div class="section-header text-center">
                    <h2>Proyectos Destacados</h2>
                    <p>No solo hacemos sitios web, construimos software que resuelve problemas reales.</p>
                </div>
                
                <div class="portfolio-grid">
                    <div class="portfolio-card">
                        <div class="portfolio-img">
                            <img src="images/aerohuila.png" alt="Plataforma Aerohuila">
                        </div>
                        <div class="portfolio-info">
                            <span class="project-tag">Sistema Web a Medida</span>
                            <h3>Plataforma Aerohuila</h3>
                            <p>Desarrollo de un sistema integral para consorcio aeroportuario, incluyendo gestión avanzada de proveedores y administración de documentos PDF automatizada.</p>
                        </div>
                    </div>

                    <div class="portfolio-card">
                        <div class="portfolio-img">
                            <img src="images/avicola.png" alt="Sistema de Gestión Avícola">
                        </div>
                        <div class="portfolio-info">
                            <span class="project-tag">Aplicativo Web</span>
                            <h3>Sistema de Gestión Avícola</h3>
                            <p>Módulo de software para control de inventarios, conteo de producción diaria y generación de reportes estructurados para optimización del sector agropecuario.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="testimonios" class="testimonials section-padding bg-light">
            <div class="container">
                <div class="section-header text-center">
                    <h2>Lo que dicen nuestros clientes</h2>
                    <p>Emprendedores y empresas que ya transformaron sus procesos con nosotros.</p>
                </div>
                <div class="testimonials-grid">
                    <div class="testimonial-card">
                        <i class='bx bxs-quote-alt-left quote-icon'></i>
                        <p class="quote">"El sistema superó nuestras expectativas. La atención a los detalles y el soporte técnico son de primer nivel. Altamente recomendados."</p>
                        <div class="stars">
                            <i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i>
                        </div>
                        <div class="client-info">
                            <h4>Gestión Avícola</h4>
                            <span>Sector Agropecuario</span>
                        </div>
                    </div>

                    <div class="testimonial-card">
                        <i class='bx bxs-quote-alt-left quote-icon'></i>
                        <p class="quote">"Necesitábamos una presencia digital urgente y Páramo Digital nos entregó una página impecable y muy rápida. Nuestras ventas aumentaron."</p>
                        <div class="stars">
                            <i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i>
                        </div>
                        <div class="client-info">
                            <h4>Negocio Local</h4>
                            <span>Emprendimiento</span>
                        </div>
                    </div>

                    <div class="testimonial-card">
                        <i class='bx bxs-quote-alt-left quote-icon'></i>
                        <p class="quote">"Destaco el profesionalismo. Todo bajo contrato, cumplieron con los tiempos de entrega y nos capacitaron muy bien."</p>
                        <div class="stars">
                            <i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i><i class='bx bxs-star'></i>
                        </div>
                        <div class="client-info">
                            <h4>Plataforma Aerohuila</h4>
                            <span>Consorcio Aeroportuario</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="faq" class="faq section-padding">
            <div class="container">
                <div class="section-header text-center">
                    <h2>Preguntas Frecuentes</h2>
                    <p>Resolvemos tus dudas principales para que des el paso con seguridad.</p>
                </div>
                <div class="faq-container">
                    <div class="faq-item">
                        <button class="faq-question">
                            <span>¿El dominio y el código fuente son míos?</span>
                            <i class='bx bx-chevron-down'></i>
                        </button>
                        <div class="faq-answer">
                            <p>¡Por supuesto! Al finalizar el proyecto y liquidar el 100% del pago, la propiedad intelectual y los accesos del dominio quedan a nombre tuyo o de tu empresa.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <button class="faq-question">
                            <span>¿Dan garantía o soporte técnico?</span>
                            <i class='bx bx-chevron-down'></i>
                        </button>
                        <div class="faq-answer">
                            <p>Sí. Dependiendo del plan que elijas, incluimos entre 30 y 60 días de soporte técnico gratuito para resolver cualquier eventualidad. Luego puedes contratar el Plan de Mantenimiento mensual.</p>
                        </div>
                    </div>
                    <div class="faq-item">
                        <button class="faq-question">
                            <span>¿Cómo es la forma de pago?</span>
                            <i class='bx bx-chevron-down'></i>
                        </button>
                        <div class="faq-answer">
                            <p>Trabajamos de forma seria: requerimos un 50% de anticipo para iniciar el diseño y desarrollo, y el 50% restante contra entrega y aprobación final del proyecto.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="nosotros" class="about-section section-padding">
            <div class="container">
                <div class="section-header text-center">
                    <span class="badge-blue">Nuestra Historia</span>
                    <h2>Tecnología de talla mundial,<br>talento 100% colombiano.</h2>
                </div>

                <div class="bento-grid">
                    <div class="bento-card bento-large story-card">
                        <div class="card-glow"></div>
                        <i class='bx bx-terminal bento-icon'></i>
                        <h3>El ADN de Páramo Digital</h3>
                        <p>Nacimos en Pitalito, Huila, con una visión clara: elevar el estándar digital de las empresas. No usamos plantillas genéricas; escribimos código limpio, bases de datos optimizadas y sistemas escalables diseñados para generar ventas. Transformamos problemas complejos en plataformas intuitivas.</p>
                        
                        <div class="founder-signature">
                            <div class="avatar-placeholder"><i class='bx bx-user'></i></div>
                            <div class="signature-info">
                                <strong>Juan Páramo</strong>
                                <span>Fundador & Lead Developer</span>
                            </div>
                        </div>
                    </div>

                    <div class="bento-card stats-card dark-bento">
                        <h3>En Números</h3>
                        <div class="stats-grid">
                            <div class="stat-item">
                                <span class="stat-num">99%</span>
                                <span class="stat-label">Uptime en Servidores</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-num">24/7</span>
                                <span class="stat-label">Monitoreo y Soporte</span>
                            </div>
                            <div class="stat-item">
                                <span class="stat-num">+10k</span>
                                <span class="stat-label">Líneas de Código Limpio</span>
                            </div>
                        </div>
                    </div>

                    <div class="bento-card tech-card">
                        <div class="tech-info">
                            <i class='bx bx-layer bento-icon'></i>
                            <div>
                                <h3>Nuestro Stack</h3>
                                <p>Arquitectura moderna para el máximo rendimiento.</p>
                            </div>
                        </div>
                        <div class="tech-icons">
                            <span class="tech-badge"><i class='bx bxl-php'></i> PHP</span>
                            <span class="tech-badge"><i class='bx bxl-javascript'></i> JS ES6</span>
                            <span class="tech-badge"><i class='bx bxl-docker'></i> Docker</span>
                            <span class="tech-badge"><i class='bx bxl-postgresql'></i> PostgreSQL</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>



        <section id="contacto" class="contact section-padding">
            <div class="container contact-container">
                <div class="contact-text">
                    <h2>Trabajemos Juntos</h2>
                    <p>Con nuestra experiencia en código y diseño, tu negocio digital será imparable. Escríbenos para agendar tu reunión inicial gratuita.</p>
                    
                    <div class="contact-rules mt-2">
                        <h4>Nuestra Forma de Trabajar:</h4>
                        <ul>
                            <li><i class='bx bx-shield-alt-2'></i> 50% de anticipo mínimo para iniciar.</li>
                            <li><i class='bx bx-file'></i> Todo se formaliza mediante contrato.</li>
                            <li><i class='bx bx-stopwatch'></i> Entregas con tiempos establecidos.</li>
                        </ul>
                    </div>
                </div>

                <div class="contact-form-wrapper">
                    <?= $mensaje_estado ?>
                    <form action="index.php#contacto" method="POST" class="form">
                        <div class="form-group">
                            <label for="nombre">Nombre Completo</label>
                            <input type="text" id="nombre" name="nombre" required placeholder="Tu nombre o empresa">
                        </div>
                        <div class="form-group">
                            <label for="telefono">Teléfono / WhatsApp</label>
                            <input type="tel" id="telefono" name="telefono" required placeholder="Ej: 300 000 0000">
                        </div>
                        <div class="form-group">
                            <label for="servicio">Plan de Interés</label>
                            <select id="servicio" name="servicio" required>
                                <option value="" disabled selected>Elige un plan...</option>
                                <option value="emprendedor">🟢 Emprendedor</option>
                                <option value="empresarial">🔵 Empresarial</option>
                                <option value="ecommerce">🟣 Ecommerce</option>
                                <option value="premium">🟠 Premium</option>
                                <option value="sistema">🔴 Sistema a Medida</option>
                                <option value="suscripcion">🟡 Suscripción Mensual</option>
                            </select>
                        </div>
                        <button type="submit" name="contacto_submit" class="btn-primary full-width">Enviar Solicitud <i class='bx bx-send'></i></button>
                    </form>
                </div>
            </div>
        </section>
    </main>

           <section class="local-authority section-padding">
            <div class="container text-center">
                <div class="authority-badges">
                    <span class="badge-dark"><i class='bx bx-map'></i> Sede en Pitalito, Huila</span>
                    <span class="badge-dark"><i class='bx bx-globe'></i> Cobertura Internacional</span>
                </div>
                
                <h2>Talento Local, <span class="text-gradient">Estándares Globales</span></h2>
                
                <p>Nacimos en el sur de Colombia con la misión de impulsar la transformación digital de nuestra región. Hoy, exportamos código limpio, diseño vanguardista y soluciones de software de alto nivel para empresas en cualquier parte del mundo.</p>
                
                <div class="world-stats mt-3">
                    <div class="stat-item">
                        <i class='bx bx-code-block'></i>
                        <span>Desarrollo a Medida</span>
                    </div>
                    <div class="stat-item">
                        <i class='bx bx-rocket'></i>
                        <span>Tecnología de Punta</span>
                    </div>
                    <div class="stat-item">
                        <i class='bx bx-support'></i>
                        <span>Soporte Sin Fronteras</span>
                    </div>
                </div>
            </div>
        </section>

    <footer>
        <div class="container text-center">
            <h3>Páramo Digital</h3>
            <p>Soluciones digitales que impulsan tu negocio.</p>
            <p class="copyright">&copy; <?= date('Y') ?> Páramo Digital. Pitalito, Huila - Colombia. Todos los derechos reservados.</p>
        </div>
    </footer>

<a href="https://wa.me/573000000000?text=Hola,%20Páramo%20Digital.%20Quiero%20cotizar%20un%20proyecto." class="whatsapp-float" target="_blank">
        <i class='bx bxl-whatsapp'></i>
    </a>

<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script>
  AOS.init({
      duration: 800,
      once: true
  });
</script>

<script>
        document.addEventListener('DOMContentLoaded', function() {
            const faqQuestions = document.querySelectorAll('.faq-question');

            faqQuestions.forEach(question => {
                question.addEventListener('click', () => {
                    const item = question.parentElement;
                    
                    // Si haces clic en uno abierto, lo cierra
                    if (item.classList.contains('active')) {
                        item.classList.remove('active');
                    } else {
                        // Cierra todos los demás y abre el seleccionado
                        document.querySelectorAll('.faq-item').forEach(faq => {
                            faq.classList.remove('active');
                        });
                        item.classList.add('active');
                    }
                });
            });
        });
    </script>
    <script>
        // window.addEventListener('load') espera a que TODA la página cargue (imágenes, CSS, etc.)
        window.addEventListener('load', function() {
            const preloader = document.getElementById('preloader');
            
            // Le damos un pequeño retraso de medio segundo para que la transición sea elegante
            setTimeout(() => {
                preloader.classList.add('preloader-hidden');
            }, 1500); 
        });
    </script>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-PG2W8HW8"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->

<script>
        document.addEventListener('DOMContentLoaded', function() {
            const typedTextSpan = document.querySelector(".typed-text");
            const cursorSpan = document.querySelector(".cursor");

            // Aquí están las frases que mi página va a escribir solas
            const textArray = [
                "Sistemas a Medida", 
                "Tiendas Online", 
                "Páginas Web", 
                "Software De Alto Rendimiento"
            ];
            const typingDelay = 100;
            const erasingDelay = 50;
            const newTextDelay = 2000; // Tiempo que la frase se queda quieta antes de borrarse
            let textArrayIndex = 0;
            let charIndex = 0;

            function type() {
                if (charIndex < textArray[textArrayIndex].length) {
                    if(!cursorSpan.classList.contains("typing")) cursorSpan.classList.add("typing");
                    typedTextSpan.textContent += textArray[textArrayIndex].charAt(charIndex);
                    charIndex++;
                    setTimeout(type, typingDelay);
                } else {
                    cursorSpan.classList.remove("typing");
                    setTimeout(erase, newTextDelay);
                }
            }

            function erase() {
                if (charIndex > 0) {
                    if(!cursorSpan.classList.contains("typing")) cursorSpan.classList.add("typing");
                    typedTextSpan.textContent = textArray[textArrayIndex].substring(0, charIndex - 1);
                    charIndex--;
                    setTimeout(erase, erasingDelay);
                } else {
                    cursorSpan.classList.remove("typing");
                    textArrayIndex++;
                    if(textArrayIndex >= textArray.length) textArrayIndex = 0;
                    setTimeout(type, typingDelay + 500);
                }
            }

            if(textArray.length) setTimeout(type, newTextDelay + 250);
        });
    </script>

    <script src="//code.tidio.co/porpmhoj1ovqnbnf9gkidygkacmt6xuo.js" async></script>
</body>
</html>

</body>
</html>