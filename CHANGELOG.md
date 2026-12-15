# Changelog

Formato basado en [Keep a Changelog](https://keepachangelog.com/es-ES/) y [SemVer](https://semver.org/lang/es/).

## [Unreleased]

### Added
- Diseño "Muro Polaroid" navideño: luces animadas, fotos en Polaroid con cinta, dedicatoria escrita a mano y firma.
- Etiquetas por foto (#Brindis, #Equipo, #MejorOutfit, #EnLaPista) y reacciones anónimas (🎄 🥂 ❤️ 😂).
- Código QR del evento: póster imprimible y descarga SVG en `/admin/qr`, y QR fijo en la pantalla del proyector.
- Login, configuración de cuenta, correos y mensajes de validación en español.
- Visor tipo historias para recorrer las fotos (toque, deslizar o flechas del teclado).
- Página principal con la invitación en video y galería de fotos en vivo.
- Subida de fotos sin login: el navegador redimensiona la foto y la sube directo al almacenamiento (Cloudflare R2) con URLs firmadas.
- Enlace con código del evento (QR) opcional, límite de fotos por visitante y cierre de subidas por configuración.
- Pantalla para proyector (`/pantalla`) que rota las fotos y agrega las nuevas al llegar.
- Panel de moderación (`/admin/fotos`) para publicar, ocultar o eliminar fotos, con permisos `photos.*`.
- Comando `convivio:admin` para crear administradores (no hay registro público).
