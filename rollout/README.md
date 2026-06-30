# Rollout: soporte de VIDEO en la galería

Habilita la publicación de videos (`.mp4/.mov/.webm/.m4v`) en las páginas de
proyecto ya desplegadas en Hostinger. El bot de WhatsApp ya subía los videos a
`imagenes/<fecha>/`, pero la galería los filtraba (`$ext_permitidas` solo tenía
imágenes), así que quedaban invisibles.

## Cómo funciona

Las páginas en producción existen en **dos generaciones** de `default.php` con
markup distinto, así que en vez de parchear el HTML server-side (frágil) se hace
con **2 ediciones agnósticas de generación** por archivo:

1. Ampliar `$ext_permitidas` con `mp4, mov, webm, m4v` → el video deja de
   filtrarse y entra a `$galerias` / `$lightboxData`.
2. Inyectar `enhancer_snippet.html` (un `<script>`) antes de `</body>`. Por JS:
   - convierte cualquier `<img>` cuyo `src` sea de video en `<video>` (hero y
     miniaturas, con overlay ▶);
   - en el lightbox, observa el `src` de `#lightboxImage` con un `MutationObserver`
     y muestra/reproduce `<video>` para videos (pausándolo al navegar/cerrar);
   - corrige el rótulo a "Video N de M".

Las **páginas futuras** no necesitan esto: el template fuente del bot
(`tecnosis-Automatizacion/.../template_default.php`) y este repo
(`template.php` + `assets/app.js`) ya renderizan `<video>` nativo.

## Scripts (corren en el servidor con PHP; no hay python3 en Hostinger)

- `patch_galeria2.php <dry|apply> <enhancer_snippet.html> [DATE]` — aplica las 2
  ediciones. Idempotente (marca `video-enhancer-vN`), hace backup
  `default.php.bak-DATE` y valida con `php -l` antes del `mv` atómico. Salta el
  stub `nog25929097` (sin galería; lo cubre su `engine.php`).
- `update_enhancer.php <dry|apply> <v1.html> <v2.html> [DATE]` — reemplaza una
  versión del enhancer por otra en los sitios ya parcheados.

Subir por `scp` a `/tmp` del servidor y ejecutar con `php`. Siempre correr
primero en modo `dry` y revisar la cobertura. Cobertura esperada: 36 archivos
(35 `default.php` monolíticos + `engine.php`); el stub queda como `skip`.

Aplicado por primera vez el 2026-06-30 (enhancer v2).
