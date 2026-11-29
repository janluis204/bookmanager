# Despliegue de BookManager en InfinityFree

Guía paso a paso para publicar el proyecto en el hosting gratuito InfinityFree. La aplicación está preparada para funcionar sin Composer ni dependencias externas de PHP.

---

## 1. Requisitos previos

- Cuenta en <https://www.infinityfree.com> con un sitio creado.
- Versión de PHP **8.2 o superior** seleccionada en el panel.
- Base de datos MySQL creada desde el panel de InfinityFree.
- Archivos del proyecto descargados de este repositorio.

---

## 2. Crear la base de datos

1. Entra al panel de InfinityFree y abre **MySQL Databases**.
2. Crea una base de datos, por ejemplo `dblibreria`.
3. Anota estos datos que muestra el panel:
   - **MySQL Hostname** (suele ser `sqlXXX.infinityfree.com`).
   - **Database name** (suele ser `ifXXXXXXX_dblibreria`).
   - **Username** (suele ser `ifXXXXXXX_bookmanager`).
   - **Password** (la que definiste).
   - **Port**: `3306`.

> No uses `localhost` en InfinityFree: el servidor de base de datos es remoto.

---

## 3. Importar las tablas y los datos iniciales

1. Abre **phpMyAdmin** desde el panel.
2. Selecciona la base de datos creada.
3. Ve a **Importar**.
4. Sube el archivo `database/infinityfree.sql`.
5. Ejecuta la importación.

El script crea `tiendas`, `publicadores` y `titulos`, carga 6 editoriales y datos de demostración. Es no destructivo: no elimina registros existentes.

Si prefieres una instalación vacía, importa solo `database/schema.sql` y luego las editoriales con:

```sql
INSERT INTO publicadores (nombre_pub, contacto) VALUES
('Penguin Random House Grupo Editorial', 'ventas@prhgrupo.com'),
('Editorial Planeta', 'contacto@planeta.com'),
('Fondo de Cultura Económica', 'info@fce.com'),
('Editorial Anagrama', 'info@anagrama-ed.es'),
('Santillana', 'atencion@santillana.com'),
('Editorial Norma', 'servicio@norma.com');
```

---

## 4. Crear el archivo `.env` de producción

Copia `.env.example` como `.env` y ajusta los valores:

```dotenv
APP_NAME=BookManager
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-sitio.infinityfreeapp.com
APP_TIMEZONE=America/Lima
APP_CURRENCY=S/

DB_HOST=sqlXXX.infinityfree.com
DB_PORT=3306
DB_NAME=ifXXXXXXX_dblibreria
DB_USER=ifXXXXXXX_bookmanager
DB_PASS=TU_CONTRASEÑA_REAL
```

Recomendaciones:

- `APP_DEBUG=false` evita mostrar detalles internos en producción.
- No publiques el archivo `.env` en GitHub.
- El `.htaccess` incluido bloquea el acceso HTTP a `.env`.

---

## 5. Subir los archivos a `htdocs`

Sube **el contenido** del proyecto a la carpeta `htdocs` del sitio, conservando esta estructura:

```text
htdocs/
├── .htaccess
├── .env
├── index.php
├── assets/
├── config/
├── includes/
├── src/
├── tiendas/
├── titulos/
└── editoriales/
```

**No es necesario subir** (y es mejor no hacerlo):

- `.git/`
- `tests/`
- `docs/`
- `database/` (después de importar el SQL)
- `deploy/`
- `docker-compose.yml`
- `Dockerfile`
- `.dockerignore`
- `README.md`

Puedes subir los archivos con el **File Manager** de InfinityFree o por FTP. Los archivos ocultos como `.env` y `.htaccess` deben subirse también.

### Permisos

- Carpetas: `755`.
- Archivos PHP, CSS, JS e imágenes: `644`.
- `.env`: `600` si el panel lo permite (mínimo `644`).

---

## 6. Activar HTTPS

1. En el panel de InfinityFree, activa el certificado SSL gratuito.
2. Espera la propagación.
3. Fuerza HTTPS desde el panel o añadiendo al `.htaccess`:

```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

Comprueba que `APP_URL` use `https://`.

---

## 7. Verificación posterior al despliegue

Abre `https://tu-sitio.infinityfreeapp.com` y comprueba:

- [ ] El dashboard carga sin errores y muestra los indicadores.
- [ ] El listado de tiendas muestra datos.
- [ ] El listado de títulos muestra el selector y los filtros.
- [ ] Se puede crear una tienda y aparece el mensaje de éxito.
- [ ] Se puede editar y eliminar una tienda.
- [ ] Se puede crear un título eligiendo una editorial del selector dinámico.
- [ ] Se puede editar el stock de un título.
- [ ] Los formularios rechazan datos inválidos con mensajes claros.
- [ ] `https://tu-sitio/../config/config.php` devuelve 403.
- [ ] `https://tu-sitio/.env` devuelve 403.
- [ ] La página se ve correctamente en móvil.

> Las capturas reales del hosting deben pegarse en los espacios reservados del informe PDF.

---

## 8. Proteger el panel (muy recomendado)

El proyecto no incluye login por defecto. Antes de publicarlo, protege el panel con autenticación básica de Apache.

### 8.1 Generar el hash de la contraseña

En tu equipo, con el contenedor levantado:

```bash
docker exec bookmanager_app php -r "echo password_hash('TU_CLAVE_SEGURA', PASSWORD_DEFAULT), PHP_EOL;"
```

Copia el resultado (empieza por `$2y$`).

### 8.2 Crear `.htpasswd`

En `htdocs`, crea un archivo `.htpasswd` con:

```text
admin:$2y$10$...hash_generado...
```

### 8.3 Añadir la protección al `.htaccess`

Copia el contenido de `deploy/htaccess-basic-auth.example` al final de `.htaccess` y ajusta `AuthUserFile` con la **ruta absoluta** que muestre InfinityFree, por ejemplo:

```apache
AuthType Basic
AuthName "BookManager - Acceso restringido"
AuthUserFile /home/volXX_X/epizy.com/USUARIO/htdocs/.htpasswd
Require valid-user

<FilesMatch "^\.htpasswd$">
    Require all denied
</FilesMatch>
```

Si InfinityFree ofrece la herramienta **Password Protect Directories**, también puedes usarla desde el panel.

---

## 9. Solución de problemas

### Error 500 al abrir la aplicación

1. Activa temporalmente `APP_DEBUG=true` en `.env`.
2. Recarga y lee el detalle del error.
3. Revisa los logs desde el panel de InfinityFree.
4. Vuelve a `APP_DEBUG=false` cuando termines.

Causas frecuentes:

- Credenciales de base de datos incorrectas.
- `DB_HOST` con `localhost` en lugar del host `sqlXXX`.
- Archivo `.env` no subido o con formato incorrecto.
- PHP inferior a 8.2.

### Error 403 al entrar a `config/` o `database/`

Es el comportamiento esperado: `.htaccess` bloquea esas carpetas. No las desbloquees.

### Error de conexión PDO

Comprueba en phpMyAdmin que la base existe y que el usuario tiene permisos. Verifica que `DB_NAME` y `DB_USER` incluyan el prefijo `ifXXXXXXX_`.

### Acentos o caracteres extraños

- Importa el SQL con codificación UTF-8.
- Verifica que las tablas usen `utf8mb4`.
- No cambies el charset de la conexión PDO (`utf8mb4`).

### La sesión o el token CSRF fallan

- Confirma que las cookies estén habilitadas.
- Verifica que `APP_URL` coincida con el dominio real.
- Si el sitio está en un subdirectorio, ajusta `APP_URL` y la ruta de la cookie.

### El `.htaccess` provoca error 500

Algunos hostings restringen directivas. Comenta `Options -Indexes` y vuelve a probar. Las demás reglas de bloqueo pueden mantenerse.

---

## 10. Checklist final

- [ ] Base de datos importada.
- [ ] `.env` de producción creado y bloqueado.
- [ ] `APP_DEBUG=false`.
- [ ] HTTPS activo.
- [ ] Archivos internos bloqueados (403).
- [ ] CRUD probado en el hosting.
- [ ] Capturas del hosting añadidas al informe.
- [ ] Panel protegido con autenticación básica o login.
- [ ] Respaldo de la base de datos descargado.
