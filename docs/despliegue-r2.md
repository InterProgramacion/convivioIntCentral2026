# Despliegue: fotos en Cloudflare R2

Las fotos no pasan por el servidor: el navegador pide a Laravel URLs firmadas y sube
directo al bucket. El servidor solo guarda el registro en MySQL.

## 1. Bucket

1. Cloudflare → R2 → **Create bucket** (p. ej. `convivio-2026`).
2. **Settings → Public access**: habilitar el subdominio `r2.dev` o conectar un dominio
   propio (recomendado, p. ej. `fotos.interport.com.gt`; con dominio propio hay caché de CDN).
3. **Settings → CORS policy** (necesario para que el navegador pueda hacer `PUT`):

```json
[
  {
    "AllowedOrigins": ["https://<dominio-de-la-app>"],
    "AllowedMethods": ["PUT", "GET", "HEAD"],
    "AllowedHeaders": ["content-type"],
    "MaxAgeSeconds": 3600
  }
]
```

## 2. Token de API

R2 → **Manage R2 API Tokens → Create API token**:
- Permiso: **Object Read & Write**, limitado a este bucket.
- Guardar *Access Key ID*, *Secret Access Key* y el endpoint
  `https://<account-id>.r2.cloudflarestorage.com`.

## 3. Variables de entorno (producción)

| Variable | Valor |
|---|---|
| `CONVIVIO_PHOTOS_DISK` | `r2` |
| `R2_ACCESS_KEY_ID` | Access Key ID |
| `R2_SECRET_ACCESS_KEY` | Secret Access Key |
| `R2_BUCKET` | nombre del bucket |
| `R2_ENDPOINT` | `https://<account-id>.r2.cloudflarestorage.com` |
| `R2_PUBLIC_URL` | URL pública del bucket (r2.dev o dominio propio), sin `/` final |
| `CONVIVIO_PUBLIC_URL` | URL pública de la app que codifica el QR (p. ej. `https://convivio.interport.com.gt`) |
| `CONVIVIO_UPLOAD_TOKEN` | código que va en el QR (`https://<app>/?e=<token>`); vacío = abierto |
| `CONVIVIO_MODERATION` | `post` (publica al instante) o `pre` (requiere aprobación) |
| `CONVIVIO_UPLOADS_OPEN` | `false` para cerrar las subidas al terminar el evento |
| `CONVIVIO_MAX_PHOTO_SIDE` | lado mayor en px al que el navegador reduce la foto (por defecto `2048`) |
| `CONVIVIO_MAX_UPLOAD_MB` | peso máximo por archivo en MB (por defecto `5`) |
| `CONVIVIO_UPLOADS_PER_WINDOW` | fotos por IP cada 10 minutos (por defecto `40`) |
| `CONVIVIO_UPLOADS_PER_IP` | fotos por IP en todo el evento; `0` = sin límite. En el Wi-Fi del lugar todos comparten IP |
| `CONVIVIO_STORAGE_LIMIT_GB` | al llegar a este total se cierran las subidas; `0` = sin límite (por defecto `9`, R2 gratis = 10 GB) |

En Coolify, después de cambiar una variable hay que reiniciar la aplicación (**Restart**)
para que el contenedor la tome; no hace falta cambiar código.

## 4. Servidor

- `php artisan migrate --force && php artisan db:seed --force` (permisos y roles).
- `php artisan convivio:admin <correo>` para crear el administrador.
- Al agregar permisos nuevos (p. ej. `tags.manage` para **Etiquetas**), correr
  `php artisan db:seed --class=PermissionSeeder --force` para que los roles existentes los reciban.
- Scheduler activo (`schedule:run` cada minuto) para `photos:prune-stale`.

## Desarrollo local

Con `CONVIVIO_PHOTOS_DISK=photos` las fotos van a `storage/app/photos` y Laravel simula
las URLs firmadas (`/media/...`). `APP_URL` debe coincidir con la URL donde corre la app.
