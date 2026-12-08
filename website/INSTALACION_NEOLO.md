# Instalación de la nueva web en un entorno privado de Neolo (staging)

Esta guía instala la nueva web **al lado** de la actual, sin tocarla. La página actual de northmetaldesign.com sigue funcionando igual durante todo el proceso. No se cambia DNS, correo (Microsoft 365), la tienda (shop.northmetaldesign.com) ni ninguna integración.

Requisitos del tema: WordPress 6.5 o superior, PHP 8.0 o superior y MySQL 5.7 o superior. El plan compartido de Neolo los cumple. No necesita Node.js ni SSH: el paquete ya trae todo compilado.

Archivo a instalar: `northmetal-1.0.0.zip` (se genera con `npm run build && npm run zip` dentro de `website/`, y queda en `website/release/`).

---

## Paso 1. Respaldo completo de la web actual (obligatorio)

En cPanel de Neolo:

1. **JetBackup** (o "Copias de seguridad"): generar un respaldo completo de la cuenta (archivos, bases de datos, correo y configuración) y descargarlo a tu computadora.
2. Adicionalmente, en **phpMyAdmin**, exportar la base de datos de WordPress actual (formato SQL) y guardarla junto al respaldo.
3. Comprobar que el archivo descargado abre y tiene un tamaño razonable antes de seguir.

Con esto se puede restaurar la web actual en cualquier momento.

## Paso 2. Crear el espacio privado

1. cPanel → **Subdominios**: crear, por ejemplo, `nueva.northmetaldesign.com` con su propia carpeta (por ejemplo `public_html/nueva`).
   - Crear un subdominio en cPanel **no** cambia los registros DNS del dominio principal ni el correo. Si los DNS del dominio están fuera de Neolo, avísame antes: en ese caso usamos una carpeta (`northmetaldesign.com/nueva-web/`) en lugar de un subdominio.
2. cPanel → **Privacidad de directorios** (Directory Privacy): proteger esa carpeta con usuario y contraseña. Así solo tú y quien autorices pueden verla.
3. cPanel → **SSL/TLS Status**: ejecutar AutoSSL para que el subdominio tenga https.

## Paso 3. Instalar WordPress en ese espacio

1. cPanel → **Softaculous → WordPress → Instalar**.
2. Dominio: el subdominio del paso 2. Carpeta: vacía (raíz del subdominio).
3. Base de datos: dejar que Softaculous cree **una nueva** (nunca reutilizar la de la web actual).
4. Usuario administrador: uno nuevo, con contraseña fuerte, solo para el staging.
5. En "Opciones avanzadas", desmarcar los plugins o temas extra que ofrezca.

## Paso 4. Subir y activar el tema

1. En el WordPress nuevo: **Apariencia → Temas → Añadir nuevo → Subir tema** → elegir `northmetal-1.0.0.zip` → Instalar → **Activar**.
2. Al activarse, el tema crea solo todo el contenido inicial: páginas, menú, categorías del portafolio, proyectos, servicios, materiales, equipo y la política de privacidad. También configura los enlaces permanentes.
3. Ir a **North Metal → Panel**.

## Paso 5. Importar las fotos de la web actual

En **North Metal → Panel → Importar fotos ahora**.

- El servidor descarga las fotos públicas de la web actual a la Biblioteca de medios del staging (de 3 en 3, con barra de progreso). Si se interrumpe, se puede volver a pulsar: no duplica fotos.
- Hasta que termine, las fotos se muestran desde el CDN de Jetpack, así que la web nunca se ve vacía.
- Esto solo **lee** la web actual; no la modifica.

## Paso 6. Revisar ajustes

**North Metal → Ajustes**:

- **Empresa / Contacto**: confirmar teléfono, dirección, horario y correos.
- **Formularios**: correo que recibe contactos y cotizaciones (hoy shop@northmetaldesign.com). Opcional: claves de Cloudflare Turnstile.
- **SEO y analítica**: dejar **"Modo staging" activado**. Mientras esté activo, Google no indexa el sitio (noindex + robots.txt) y aparece una franja "Staging" arriba.

Para que el correo de los formularios llegue bien desde el staging, conviene instalar un plugin SMTP (por ejemplo, WP Mail SMTP) con una cuenta de envío. Esto **no** cambia la configuración de Microsoft 365: solo usa una cuenta para enviar.

## Paso 7. Revisar

- Navegar todas las páginas en computadora, tablet y celular.
- Enviar un contacto y una cotización de prueba (con un archivo adjunto) y confirmar que llegan; aparecen también en **North Metal → Solicitudes**.
- Añadir o editar un proyecto en **Proyectos** para probar el panel.

## Lo que NO se hace en este proceso

- No se reemplaza ni se borra la web actual.
- No se cambia el DNS del dominio principal, el correo, la tienda ni las integraciones.
- No se desactiva el modo staging.

La publicación en el dominio principal será un paso aparte, solo con tu aprobación expresa, con un nuevo respaldo previo y un plan de vuelta atrás.

## Vuelta atrás

Si algo no gusta, basta con borrar el subdominio de staging y su base de datos. La web actual no depende de él en ningún momento.
