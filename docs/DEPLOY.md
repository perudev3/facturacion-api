# Despliegue en tu hosting

Ver requisitos en el README. Pasos para cPanel con SSH (adaptables a VPS).

## 1. Subir el código
Opción A (recomendada): clona desde GitHub por SSH en el servidor.
```bash
cd ~ && git clone git@github.com:perudev3/facturacion-api.git
```
Opción B: sube el .zip por el Administrador de archivos y descomprímelo en `/home/usuario/facturacion-api` (fuera de `public_html`).

## 2. Base de datos
En cPanel → **MySQL Databases**: crea la base (queda como `usuario_facturacion`), crea el usuario y asígnalo con **todos los privilegios**.

## 3. Instalar
```bash
cd ~/facturacion-api
composer install --no-dev --optimize-autoloader
php artisan sunat:install --db=usuario_facturacion --user=usuario_bd --password='TU_CLAVE' --no-seed
```
`--no-seed` evita crear la empresa y el usuario demo en producción. Crea tu usuario real con `POST /api/auth/register` y **luego desactiva el registro público** (ver "Seguridad").

## 4. Configurar `.env`
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://api.tudominio.com
SUNAT_SEND_MODE=sync
QUEUE_CONNECTION=database
```
Luego: `php artisan config:cache && php artisan route:cache`

## 5. Apuntar el dominio a `/public`
cPanel → **Dominios** → crea el subdominio `api.tudominio.com` y pon como raíz del documento `facturacion-api/public`. Activa **SSL** (AutoSSL / Let's Encrypt).

Permisos: `chmod -R 775 storage bootstrap/cache`

## 6. Cron (cada minuto)
```
* * * * * cd /home/usuario/facturacion-api && php artisan schedule:run >> /dev/null 2>&1
```
Si usas `SUNAT_SEND_MODE=async`, además mantén un worker (Supervisor en VPS) o añade al cron: `* * * * * cd ... && php artisan queue:work --stop-when-empty`.

## 7. Verificar
- `https://api.tudominio.com/up` → responde 200
- `https://api.tudominio.com/docs` → Swagger
- `php artisan sunat:certificates-expiring`

## Seguridad antes de usar con clientes
- **Registro de usuarios:** `/api/auth/register` está abierto. Tras crear tu usuario, bórralo de `routes/api.php` o protégelo.
- `APP_DEBUG=false` siempre. Respalda el `APP_KEY`: sin él no se descifran certificados ni claves SOL.
- Respaldo diario de la base y de `storage/app/private/sunat` (XML y CDR: SUNAT exige conservarlos).
- HTTPS obligatorio. Tokens por aplicación, revocables.

## Pasar una empresa a producción SUNAT
1. `PUT /api/companies/{id}` con `environment=production`, `sol_user`, `sol_pass` (usuario SOL **secundario**) y, para guías, `gre_client_id` / `gre_client_secret`.
2. Subir el certificado real (.pfx) con `POST /api/companies/{id}/certificate`.
3. Crear series **nuevas**; no reutilizar las de pruebas.
4. Emitir una factura de prueba pequeña y verificar su CDR.

## Actualizar
```bash
git pull && composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan config:cache && php artisan route:cache
```
