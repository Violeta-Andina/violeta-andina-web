# Violeta Andina — sitio web (one page)

## Qué hay en esta carpeta

| Archivo / carpeta | Para qué sirve |
| --- | --- |
| `index.html` | La página completa: textos y estructura |
| `css/tokens.css` | Colores, tipografías, espacios y radios del design system |
| `css/styles.css` | Estilos de la página, animaciones y versión móvil |
| `js/main.js` | Animaciones al hacer scroll, menú móvil, preguntas frecuentes y envío del formulario |
| `contacto.php` | Recibe el formulario y lo envía por email |
| `config.ejemplo.php` | Plantilla de la configuración del formulario (sin datos privados) |
| `lib/PHPMailer/` | Librería para enviar correos por SMTP (no tocar) |
| `assets/img/` | Logo, favicon y aquí van tus imágenes |
| `assets/fonts/` | Aquí van los archivos de Agrandir |
| `.htaccess` | Protege archivos privados, oculta el sitio de prueba de Google y ordena la caché |

## 1. Trabajar en VS Code

1. Clona el repositorio en VS Code (ver punto 5) o abre la carpeta del proyecto (Archivo → Abrir carpeta).
2. Instala la extensión **Live Server** para ver la página en el navegador mientras editas: clic derecho en `index.html` → *Open with Live Server*. Cada vez que guardes, se actualiza sola.
3. Para pedir cambios, abre Claude Code en la barra lateral y escribe lo que necesitas. Por ejemplo:
   - "Cambia los precios de las tarjetas de servicios por: Auditoría desde $150.000…"
   - "Reemplaza el bloque de color del proyecto HPL por la imagen assets/img/hpl.webp"
   - "Haz que los rombos del hero aparezcan uno tras otro al cargar"

> El formulario no envía correos desde Live Server porque necesita PHP. Pruébalo una vez subido a Hostinger.

## 2. Lo que falta completar

- [ ] **Precios:** busca `Desde $XX` en `index.html`.
- [ ] **Imágenes:** cada bloque `img-slot` es un espacio para una foto. Usa formato WebP de 1600 px de ancho o menos.
- [ ] **Fotos del equipo:** los bloques `person-photo`.
- [ ] **Testimonios reales**, con permiso de cada clienta.
- [ ] **Redes sociales:** cambia los `href="#"` de Instagram, LinkedIn y WhatsApp (WhatsApp: `https://wa.me/569XXXXXXXX`).
- [ ] **Agrandir:** copia `Agrandir-Regular.woff2` en `assets/fonts/` (necesitas la licencia web).
- [ ] Revisa las bios de Denise y Melissa.

## 3. Configurar el formulario

Los mensajes llegan a **agencia.violetandina@gmail.com**. El formulario funciona apenas el sitio está en Hostinger, usando la función `mail()` de PHP (límite: 100 correos al día).

**Recomendado: enviar por SMTP**, para que los correos no caigan en spam.
1. En hPanel → **Correos**, crea una casilla de tu dominio, por ejemplo `hola@violetaandina.cl`.
2. Copia `config.ejemplo.php` con el nombre **`config-violeta-andina.php`** y completa `destinatario`, `smtp_usuario` (esa casilla) y `smtp_clave` (su contraseña).
3. Súbelo con el Administrador de archivos **una carpeta más arriba** de donde está el sitio (por ejemplo, junto a `public_html`, no adentro). Así los despliegues desde GitHub nunca lo borran y la contraseña queda fuera de la carpeta pública.

> Ese archivo nunca va en GitHub: tiene tu contraseña.

Cuando respondas un mensaje en Gmail, la respuesta le llega directo a la persona que escribió.

**Protección contra spam incluida:** campo trampa invisible, bloqueo de envíos demasiado rápidos y máximo 5 mensajes cada 10 minutos por persona.

## 4. Publicar desde GitHub en Hostinger

El código vive en GitHub (`Violeta-Andina/violeta-andina-web`). Hostinger lo descarga solo cada vez que se sube un cambio a la rama `main`.

**Sitio de prueba (para revisar entre socias):**
1. hPanel → **Dominios** → **Subdominios**: crea `prueba` (quedará `prueba.tudominio.cl`).
2. hPanel → el sitio del subdominio → **Avanzado** → **Git** → **Continuar con GitHub**.
3. Elige el repositorio `violeta-andina-web`, la rama `main` y deja la carpeta de destino en la raíz del subdominio.
4. Comparte el enlace `prueba.tudominio.cl` con tu socia. Se actualiza solo en uno o dos minutos después de cada cambio.

En el subdominio `prueba.` el sitio le pide a Google no indexarlo (está configurado en `.htaccess`).

**Protegerlo con contraseña (opcional):** hPanel → el subdominio → **Avanzado** → **Proteger carpetas con contraseña** (o "Password Protect Directories"), elige la carpeta del subdominio y crea un usuario y contraseña para ustedes dos.

**Sitio real:** cuando esté aprobado, repite los pasos 2 y 3 en el dominio principal. Respalda antes lo que haya en `public_html`. Cuando el certificado SSL esté activo (hPanel → Seguridad → SSL), quita los `#` de las líneas de HTTPS en `.htaccess`.

## 5. Trabajar en VS Code con GitHub

1. En VS Code: **Control de código fuente** → **Clonar repositorio** → elige `violeta-andina-web`.
2. Haz tus cambios (o pídeselos a Claude Code).
3. En Control de código fuente, escribe un mensaje corto ("Cambio precios"), haz clic en **Confirmar** y luego en **Sincronizar**. El sitio de prueba se actualiza solo.

## Accesibilidad y rendimiento

- Las animaciones se desactivan solas si la persona tiene activado "reducir movimiento".
- Todo se puede usar con teclado, y el formulario avisa los errores en texto (no solo con color).
- No usa librerías externas pesadas: solo Open Sans desde Google Fonts.
