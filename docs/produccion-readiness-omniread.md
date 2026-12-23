# OmniRead Studio — Runbook de preparación para producción

Fecha: 20 de noviembre de 2026  
Versión: 1.0  
Criterio de salida: `php artisan omniread:readiness` sin ningún `FAIL`.

## 1. Estado detectado en este entorno

| Elemento | Valor actual | Requerido |
| --- | --- | --- |
| `APP_ENV` | `local` | `production` |
| `APP_DEBUG` | `true` | `false` |
| `MAIL_MAILER` | `log` | `smtp` (o SES/Postmark/Resend) |
| `MALWARE_SCANNER` | `null` | `clamav` |
| `upload_max_filesize` (CLI) | `2M` | `>= 250M` |
| `post_max_size` (CLI) | `8M` | `>= 256M` |
| `memory_limit` (CLI) | `128M` | `512M` |
| ClamAV | no instalado | `clamdscan` operativo |

> Los límites de PHP del SAPI web pueden diferir de los del CLI. El comando `omniread:readiness` se ejecuta en CLI; confirma también el SAPI web con un `phpinfo()` temporal o con una carga real de 250 MB.

## 2. SMTP real

### 2.1 Variables de entorno

En el `.env` de producción:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://portal.omniread.studio
APP_NAME="OmniRead Studio"
APP_LOCALE=es
APP_FALLBACK_LOCALE=es

MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=smtp.tu-proveedor.com
MAIL_PORT=587
MAIL_USERNAME=tu-usuario
MAIL_PASSWORD=tu-password
MAIL_FROM_ADDRESS=no-reply@omniread.studio
MAIL_FROM_NAME="${APP_NAME}"
```

Notas:

- Usa `MAIL_SCHEME=smtps` si el proveedor exige TLS implícito en el puerto 465.
- Configura SPF, DKIM y DMARC para el dominio remitente.
- No uses `MAIL_MAILER=log` en producción: los correos de verificación, reset y cambios de estado no saldrían.

### 2.2 Aplicar y probar

```bash
php artisan config:clear
php artisan config:cache
```

Prueba de entrega real (sustituye el destinatario):

```bash
php artisan tinker --execute 'Mail::raw("Prueba SMTP de OmniRead Studio", fn ($m) => $m->to("tu@correo.com")->subject("Prueba SMTP"));'
```

Después prueba los flujos reales:

1. Registro de una cuenta nueva → llega el correo de verificación.
2. “¿Olvidaste tu contraseña?” → llega el enlace de reset.
3. Cambio de estado de un libro → el cliente recibe la notificación.

## 3. ClamAV

El escáner está integrado y **falla cerrado**: si `MALWARE_SCANNER=clamav` y el binario no responde, la subida falla en lugar de aceptar el archivo.

### 3.1 Instalación en Debian/Ubuntu

```bash
sudo apt update
sudo apt install -y clamav clamav-daemon
sudo systemctl enable --now clamav-daemon
sudo freshclam
clamdscan --version
```

### 3.2 Instalación en macOS (desarrollo)

```bash
brew install clamav
# Copia y ajusta clamd.conf y freshclam.conf desde los archivos .sample
brew services start clamav
clamdscan --version
```

### 3.3 Configuración de la aplicación

```dotenv
MALWARE_SCANNER=clamav
CLAMAV_BINARY=clamdscan
CLAMAV_TIMEOUT=60
```

```bash
php artisan config:clear
php artisan config:cache
```

### 3.4 Prueba con EICAR

Crea un archivo de prueba (no lo subas al repositorio):

```bash
printf '%s' 'X5O!P%@AP[4\PZX54(P^)7CC)7}$EICAR-STANDARD-ANTIVIRUS-TEST-FILE!$H+H*' > /tmp/eicar.txt
clamdscan --no-summary --infected /tmp/eicar.txt
```

El comando debe detectar la infección. Luego sube `/tmp/eicar.txt` como manuscrito en la app: debe aparecer el error “El archivo no pasó el análisis de seguridad” y no debe crearse ningún registro ni archivo.

## 4. Límites de PHP y servidor web

El archivo `deploy/php-uploads.ini` contiene los valores recomendados:

```ini
upload_max_filesize = 256M
post_max_size = 260M
max_execution_time = 300
max_input_time = 300
memory_limit = 512M
```

### 4.1 Dónde aplicarlo

- **XAMPP macOS:** `/Applications/XAMPP/xamppfiles/etc/php.ini`
- **Apache (Linux):** `/etc/php/8.4/apache2/php.ini`
- **PHP-FPM (Linux):** `/etc/php/8.4/fpm/php.ini`
- **Nginx:** añade `client_max_body_size 260m;` en el bloque `server`.

Reinicia el servicio correspondiente:

```bash
sudo apachectl restart
# o
sudo systemctl restart php8.4-fpm nginx
```

### 4.2 Verificación

```bash
php -i | grep -E 'upload_max_filesize|post_max_size|memory_limit|max_execution_time'
php artisan omniread:readiness
```

Confirma también el SAPI web. La prueba definitiva es subir un archivo de 250 MB desde el formulario y ver que se guarda en `storage/app/private`.

## 5. Comando de readiness

```bash
php artisan omniread:readiness
```

Comprueba:

- entorno, debug, clave, URL, nombre y locale;
- transporte de correo y remitente;
- scanner de malware y binario de ClamAV;
- límites de subida, post, memoria y tiempo de ejecución;
- permisos de `storage/app/private`;
- manifest de Vite;
- conexión a base de datos.

Salida esperada: tabla con `OK` / `WARN` / `FAIL` y código de salida 1 si hay fallos. No despliegues con `FAIL`.

## 6. Checklist de go-live

- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `npm ci && npm run build`
- [ ] `php artisan migrate --force`
- [ ] `php artisan config:cache`
- [ ] `php artisan route:cache`
- [ ] `php artisan view:cache`
- [ ] `php artisan omniread:readiness` sin `FAIL`
- [ ] Backup de base de datos y de `storage/app/private`
- [ ] Prueba de restauración del backup
- [ ] Smoke test: registro → verificación → carga → cambio de estado → correo → descarga
- [ ] Revisar `storage/logs/laravel.log` sin errores 500
- [ ] Confirmar `storage:orphans` sin huérfanos inesperados

## 7. Rollback

```bash
php artisan down
# revertir el despliegue de código
composer install --no-dev --optimize-autoloader
php artisan migrate:rollback --step=1   # solo si la migración es reversible y no hay pérdida de datos
php artisan config:cache
php artisan up
```

Si la migración no es reversible o implica pérdida de datos, restaura el backup en lugar de hacer rollback.
