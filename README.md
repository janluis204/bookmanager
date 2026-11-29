# BookManager

Sistema web de gestión de librería desarrollado con **PHP 8.2 orientado a objetos**, **MySQL 8**, **PDO** y **Bootstrap 5**. Permite administrar tiendas, títulos y editoriales desde un panel moderno, responsive y seguro.

![Dashboard de BookManager](docs/capturas/local-dashboard.jpg)

---

## Funcionalidades

- **Dashboard administrativo** con indicadores de tiendas, títulos, editoriales, stock, valor del inventario, títulos recientes, alertas de stock bajo y distribución por editorial.
- **CRUD completo de tiendas**: listar, buscar, paginar, crear, editar y eliminar con confirmación.
- **CRUD completo de títulos**: listar, buscar, filtrar por editorial, ordenar, paginar, crear, editar y eliminar.
- **Selector dinámico de editoriales** cargado desde la tabla `publicadores`.
- **Formularios de creación y edición** con validación en servidor y conservación de datos ante errores.
- **Mensajes flash** de éxito y error.
- **Diseño responsive** con Bootstrap 5, iconografía local de Bootstrap Icons y estilos propios.
- **Directorio de editoriales** con participación de cada sello en el catálogo.
- **Manejo amigable de errores** 400, 403, 404, 405 y 500.

## Seguridad implementada

- Consultas **PDO preparadas** en todos los modelos; sin concatenación de datos del usuario.
- **Escape de salida** con `e()` (`htmlspecialchars`) para prevenir XSS.
- **Tokens CSRF** en todos los formularios POST, verificados de forma global.
- **Validación y normalización** de todos los datos de entrada.
- **Sesiones** con cookie `HttpOnly` y `SameSite=Lax`.
- Cabeceras `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` y `Content-Security-Policy`.
- Credenciales fuera del repositorio mediante variables de entorno / `.env`.
- `.htaccess` bloquea `.env`, `config/`, `src/`, `database/`, `tests/`, `docs/` y `deploy/`.
- Mensajes de error internos solo visibles con `APP_DEBUG=true`.

## Tecnologías

| Componente | Versión / uso |
|---|---|
| PHP | 8.2 con PDO MySQL |
| MySQL | 8.0 |
| Servidor | Apache 2.4 |
| Frontend | Bootstrap 5.3.3 + Bootstrap Icons (locales) |
| Contenedores | Docker Compose |
| Producción | InfinityFree (preparado) |

## Estructura del proyecto

```text
bookmanager/
├── assets/                 CSS, JS, imágenes y librerías locales
├── config/
│   ├── config.php          Carga de entorno y constantes
│   ├── database.php        Clase Database (PDO reutilizable)
│   └── helpers.php         Funciones de apoyo (e, url, flash, etc.)
├── src/
│   ├── Models/             Model, Tienda, Titulo, Publicador
│   └── Support/            Validator, Security
├── includes/               Bootstrap, header, footer, flash, paginación
├── tiendas/                CRUD de tiendas
├── titulos/                CRUD de títulos
├── editoriales/            Directorio de editoriales
├── database/
│   ├── schema.sql          Estructura de tablas
│   ├── seed.sql            Editoriales y datos de demostración
│   ├── dblibreria.sql      Reconstrucción completa local
│   └── infinityfree.sql    Importación para InfinityFree
├── tests/
│   ├── run.php             Pruebas de modelos y validaciones
│   └── http_smoke.php      Pruebas HTTP de extremo a extremo
├── docs/                   Informe PDF y capturas
├── deploy/                 Guía y ejemplo de autenticación básica
├── index.php               Dashboard
├── docker-compose.yml
└── Dockerfile
```

## Inicio rápido con Docker

Requisito: Docker Desktop en ejecución.

```bash
docker compose up -d --build
```

Servicios:

- Aplicación: <http://localhost:8080>
- phpMyAdmin: <http://localhost:8081>
- MySQL: `localhost:3307`

La base `dblibreria` y los datos iniciales se cargan con:

```bash
# Windows PowerShell / CMD
cmd /c "docker exec -i bookmanager_db mysql -ubookmanager -pbookmanager123 dblibreria < database\schema.sql"
cmd /c "docker exec -i bookmanager_db mysql -ubookmanager -pbookmanager123 dblibreria < database\seed.sql"
```

También puedes importar `database/dblibreria.sql` desde phpMyAdmin.

> Los scripts son no destructivos: usan `CREATE TABLE IF NOT EXISTS` e `INSERT ... ON DUPLICATE KEY UPDATE`.

### Variables de entorno locales

Docker Compose ya define las variables necesarias. Para ejecutar sin Docker:

```bash
cp .env.example .env
```

Edita `.env` con tus datos. El archivo `.env` está excluido por `.gitignore`.

## Pruebas

Ejecutar dentro del contenedor:

```bash
docker exec bookmanager_app php /var/www/html/tests/run.php
docker exec bookmanager_app php /var/www/html/tests/http_smoke.php
```

Resultados de la última ejecución:

- **Modelos, validaciones y seguridad:** 15/15 pruebas superadas.
- **HTTP de extremo a extremo:** 20/20 pruebas superadas.
- **Sintaxis PHP:** todos los archivos sin errores (`php -l`).

Las pruebas HTTP verifican creación, edición y eliminación real de tiendas y títulos, validaciones, CSRF, escape XSS, resistencia a inyección SQL, 404, 405 y bloqueo de archivos internos. Los datos de prueba se eliminan al finalizar y se comprueba que los conteos originales no cambien.

## Despliegue en InfinityFree

La guía completa está en [`deploy/INFINITYFREE.md`](deploy/INFINITYFREE.md). Resumen:

1. Crear la base de datos MySQL en InfinityFree.
2. Importar `database/infinityfree.sql` desde phpMyAdmin.
3. Crear un `.env` de producción con las credenciales reales y `APP_DEBUG=false`.
4. Subir la aplicación a `htdocs` (sin `tests/`, `docs/`, `database/`, Docker ni `.git`).
5. Activar HTTPS.
6. Opcional pero recomendado: proteger el panel con autenticación básica usando `deploy/htaccess-basic-auth.example`.

## Documentación académica

El informe de 3 páginas está en:

- **PDF:** [`docs/BookManager_Informe.pdf`](docs/BookManager_Informe.pdf)
- **Fuente HTML:** [`docs/informe.html`](docs/informe.html)

Incluye descripción, arquitectura POO, funcionalidades, seguridad, evidencias locales y espacios reservados para las capturas reales del hosting.

## Notas

- El panel no incluye autenticación de usuarios por defecto, porque no formaba parte del alcance solicitado. Antes de publicarlo, activa la autenticación básica descrita en la guía de despliegue o implementa un módulo de login.
- No se deben subir credenciales reales ni el archivo `.env` a GitHub.
