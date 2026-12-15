# Roadmap y decisiones

## Decisiones

| # | Decisión | Motivo |
|---|---|---|
| D1 | Fotos en Cloudflare R2 con subida directa desde el navegador (URLs firmadas) | Salida de tráfico gratis, sin consumir disco ni ancho de banda del VPS. SharePoint no sirve para una galería pública en vivo (requiere autenticación y tiene throttling). |
| D2 | Se agrega `league/flysystem-aws-s3-v3` (fuera de la tabla del estándar) | Driver oficial de Laravel para S3/R2. |
| D3 | Invitados suben sin login; acceso opcional por código en QR + límite por IP | Agilidad durante el evento. |
| D4 | Fotos redimensionadas en el navegador (máx. 2560 px) + miniatura de 640 px | Subidas rápidas con datos móviles; 10 GB gratuitos de R2 alcanzan de sobra. |
| D5 | Sin API, Reporting ni contrato OpenAPI en v0.1 | Alcance de un evento puntual (18-dic-2026); se escala si el sistema se reutiliza para otros eventos. |

## Pendiente / ideas

- Copiar las fotos a SharePoint al cerrar el evento (archivo oficial).
- Descarga en ZIP del álbum completo para administradores.
