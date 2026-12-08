<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Sobre nosotros | MyPetHome';

include __DIR__ . '/includes/header.php';
?>
<section class="about-hero" aria-labelledby="about-page-title">
    <div class="about-shell about-hero-grid">
        <div class="about-hero-copy">
            <p class="eyebrow">SOBRE NOSOTROS</p>
            <h1 id="about-page-title">Una red para que cada historia encuentre su hogar.</h1>
            <p>MyPetHome es el puente digital entre refugios locales y personas que quieren adoptar con tiempo, información y responsabilidad.</p>
            <a class="button button-primary" href="#refugios">Conoce nuestros refugios <span aria-hidden="true">↓</span></a>
        </div>
        <div class="about-hero-visual" aria-hidden="true">
            <div class="about-hero-shape"></div>
            <!-- Sustituye esta URL por la ruta del asset local definitivo cuando esté disponible. -->
            <img src="https://images.unsplash.com/photo-1513360371669-4adf3dd7dff8?auto=format&fit=crop&w=900&q=85" alt="" class="about-hero-image">
            <span class="about-star">✦</span>
        </div>
    </div>
</section>

<section class="about-purpose" aria-labelledby="purpose-title">
    <div class="about-shell about-purpose-grid">
        <div class="about-purpose-visual">
            <!-- Sustituye esta URL por la ruta del asset local definitivo cuando esté disponible. -->
            <img src="https://images.unsplash.com/photo-1558788353-f76d92427f16?auto=format&fit=crop&w=700&q=85" alt="Persona paseando con su perro por un sendero" class="about-purpose-image">
        </div>
        <div class="about-purpose-copy">
            <p class="eyebrow">NUESTRO PROPÓSITO</p>
            <h2 id="purpose-title">Hacia una adopción transparente y responsable.</h2>
            <ol class="about-values">
                <li><span class="about-value-number">01 /</span><strong>Conexión directa</strong><span>(un puente honesto)</span></li>
                <li><span class="about-value-number">02 /</span><strong>Información transparente</strong><span>(historiales médicos completos)</span></li>
                <li><span class="about-value-number">03 /</span><strong>Acompañamiento</strong><span>(apoyo constante)</span></li>
            </ol>
        </div>
    </div>
</section>

<section class="about-story" id="historia" aria-labelledby="story-title">
    <div class="about-shell about-story-grid">
        <div>
            <p class="eyebrow">HISTORIA Y MISIÓN</p>
            <h2 id="story-title">Un proyecto universitario nacido en Puerto Rico.</h2>
        </div>
        <div class="about-story-copy">
            <p>MyPetHome nace como un proyecto universitario creado por estudiantes en Puerto Rico que querían convertir una preocupación compartida en una herramienta útil. Al acercarnos a refugios y rescatistas, entendimos que el problema no era la falta de historias, sino la dificultad de hacerlas visibles.</p>
            <p>Puerto Rico no cuenta con un censo oficial definitivo de animales sin hogar. Las estimaciones no oficiales apuntan a entre 600,000 y 850,000 perros y más de 1.1 millones de gatos, mientras alrededor de 250,000 perros y gatos son abandonados cada año. La baja esterilización, el acceso limitado a veterinaria asequible, los retos económicos y el impacto de huracanes y terremotos agravan esta realidad.</p>
            <p>La Ley 154 establece responsabilidades importantes para el bienestar animal, pero los refugios y rescatistas siguen al límite, con pocos recursos y muchas necesidades urgentes. MyPetHome es el puente tecnológico que centraliza la visibilidad de los animales y facilita adopciones responsables, conectando a cada persona con el equipo que mejor conoce cada historia.</p>
        </div>
    </div>
</section>

<section class="about-shelters" id="refugios" aria-labelledby="shelters-title">
    <div class="about-shell">
        <div class="about-section-heading">
            <div>
                <p class="eyebrow">RED COLABORADORA</p>
                <h2 id="shelters-title">Nuestros refugios colaboradores</h2>
            </div>
            <p>Conoce a las organizaciones que hacen posible que cada perfil llegue un poco más lejos.</p>
        </div>

        <div class="about-shelters-status" id="about-shelters-status" role="status" aria-live="polite">
            <span class="about-loading-dot" aria-hidden="true"></span>
            Cargando refugios colaboradores…
        </div>
        <div class="about-shelters-grid" id="about-shelters-grid" hidden></div>
        <div class="about-state" id="about-shelters-empty" hidden>
            <h3>Aún no hay refugios publicados.</h3>
            <p>Estamos preparando nuevas colaboraciones para que pronto encuentres más historias.</p>
        </div>
        <div class="about-state about-state-error" id="about-shelters-error" role="alert" hidden>
            <h3>No pudimos cargar los refugios.</h3>
            <p>Inténtalo de nuevo en unos minutos. Si eres un refugio y quieres sumarte, escríbenos.</p>
        </div>
        <noscript><p class="about-state about-state-noscript">Activa JavaScript para consultar la lista actualizada de refugios colaboradores.</p></noscript>
    </div>
</section>

<section class="about-contact" id="contacto" aria-labelledby="contact-title">
    <div class="about-shell">
        <div class="about-section-heading about-contact-heading">
            <div><p class="eyebrow">HABLEMOS</p><h2 id="contact-title">Contáctanos</h2></div>
            <p>¿Tienes dudas sobre la plataforma o quieres que tu refugio forme parte de la red? Escribenos.</p>
        </div>
        <div class="about-contact-grid">
            <aside class="about-contact-details" aria-label="Datos de contacto de MyPetHome">
                <div class="about-contact-detail"><span class="about-detail-label">Correo</span><a href="mailto:hola@mypethome.es">hola@mypethome.es</a></div>
                <div class="about-contact-detail"><span class="about-detail-label">Dónde estamos</span><p>Fajardo, Puerto Rico · acompañamos proyectos en toda la isla</p></div>
                <div class="about-contact-detail"><span class="about-detail-label">Horario de atención</span><p>Lunes a viernes<br>09:00 — 18:00 h</p></div>
                <div class="about-contact-detail"><span class="about-detail-label">Redes sociales</span><div class="about-social-links"><a href="https://www.instagram.com/" target="_blank" rel="noreferrer">Instagram</a><a href="https://www.facebook.com/" target="_blank" rel="noreferrer">Facebook</a>
            </aside>
            <div class="about-contact-form-wrap">
                <form class="about-contact-form" id="contact-form" novalidate>
                    <div class="about-form-grid">
                        <label><span>Nombre</span><input type="text" name="nombre" autocomplete="name" minlength="2" maxlength="120" required></label>
                        <label><span>Correo electrónico</span><input type="email" name="email" autocomplete="email" maxlength="190" required></label>
                        <label class="about-field-wide"><span>Motivo de consulta</span><select name="motivo" required><option value="">Selecciona una opción</option><option value="adoptar">Quiero adoptar</option><option value="refugio">Soy un refugio</option><option value="otro">Otro</option></select></label>
                        <label class="about-field-wide"><span>Mensaje</span><textarea name="mensaje" rows="5" minlength="10" maxlength="1200" required></textarea></label>
                    </div>
                    <button class="button button-primary" type="submit">Enviar mensaje <span aria-hidden="true">→</span></button>
                    <p class="about-form-hint">Te responderemos en horario de atención.</p>
                </form>
                <p class="about-form-success" id="contact-form-success" tabindex="-1" role="status" hidden>Gracias por escribirnos. Hemos recibido tu mensaje y te responderemos pronto.</p>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
