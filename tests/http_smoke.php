<?php

declare(strict_types=1);

/**
 * Pruebas HTTP de extremo a extremo (formularios, CSRF, XSS, 404, 405).
 * Ejecutar dentro del contenedor:
 *   docker exec bookmanager_app php /var/www/html/tests/http_smoke.php
 */

require_once __DIR__ . '/../includes/bootstrap.php';

$baseUrl = getenv('TEST_BASE_URL') ?: 'http://localhost';
$cookieFile = tempnam(sys_get_temp_dir(), 'bm_cookie_');

if ($cookieFile === false) {
    fwrite(STDERR, "No se pudo crear el archivo de cookies.\n");
    exit(1);
}

$passed = 0;
$failed = 0;
$failures = [];

function test(string $name, callable $callback): void
{
    global $passed, $failed, $failures;

    try {
        $callback();
        $passed++;
        echo "[PASS] {$name}\n";
    } catch (Throwable $exception) {
        $failed++;
        $failures[] = $name . ': ' . $exception->getMessage();
        echo "[FAIL] {$name}\n       {$exception->getMessage()}\n";
    }
}

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/**
 * @param array<string, scalar>|null $data
 * @return array{status: int, body: string, headers: array<string, string>}
 */
function httpRequest(string $method, string $path, ?array $data = null): array
{
    global $baseUrl, $cookieFile;

    $ch = curl_init($baseUrl . $path);

    if ($ch === false) {
        throw new RuntimeException('No se pudo inicializar cURL.');
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml'],
        CURLOPT_USERAGENT => 'BookManager-Test/1.0',
    ];

    if ($method === 'POST') {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($data ?? []);
    }

    curl_setopt_array($ch, $options);
    $raw = curl_exec($ch);

    if ($raw === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Error de red: ' . $error);
    }

    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    $headerText = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);
    $headers = [];

    foreach (preg_split('/\r\n|\n|\r/', $headerText) ?: [] as $line) {
        if (str_contains($line, ':')) {
            [$key, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($key))] = trim($value);
        }
    }

    return ['status' => $status, 'body' => $body, 'headers' => $headers];
}

function csrfFrom(string $html): string
{
    if (!preg_match('/name="_csrf" value="([^"]+)"/', $html, $matches)) {
        throw new RuntimeException('No se encontró el token CSRF en el formulario.');
    }

    return $matches[1];
}

function assertStatus(int $expected, array $response, string $context): void
{
    if ($response['status'] !== $expected) {
        throw new RuntimeException(
            $context . ': esperado HTTP ' . $expected . ', recibido ' . $response['status']
        );
    }
}

function assertContains(string $needle, string $haystack, string $message): void
{
    if (!str_contains($haystack, $needle)) {
        throw new RuntimeException($message . ' (no se encontró: ' . $needle . ')');
    }
}

function assertNotContains(string $needle, string $haystack, string $message): void
{
    if (str_contains($haystack, $needle)) {
        throw new RuntimeException($message . ' (se encontró: ' . $needle . ')');
    }
}

$pdo = db();
$pdo->exec("DELETE FROM titulos WHERE titulo LIKE 'BM_TEST_%'");
$pdo->exec("DELETE FROM tiendas WHERE nombre LIKE 'BM_TEST_%'");

$initialStores = (int) $pdo->query('SELECT COUNT(*) FROM tiendas')->fetchColumn();
$initialTitles = (int) $pdo->query('SELECT COUNT(*) FROM titulos')->fetchColumn();

$suffix = bin2hex(random_bytes(4));
$storeName = 'BM_TEST_HTTP_Tienda_' . $suffix;
$storeUpdated = $storeName . '_editada';
$titleName = 'BM_TEST_HTTP_Titulo_' . $suffix;
$xssName = 'BM_TEST_XSS_<script>alert(1)</script>_' . $suffix;
$publisherId = (int) $pdo->query('SELECT id_pub FROM publicadores ORDER BY id_pub LIMIT 1')->fetchColumn();

$storeId = 0;
$titleId = 0;

try {
    test('Dashboard responde 200 con contenido', function (): void {
        $response = httpRequest('GET', '/');
        assertStatus(200, $response, 'Dashboard');
        assertContains('Panel de control', $response['body'], 'El dashboard debe mostrar su título.');
        assertContains('Títulos recientes', $response['body'], 'El dashboard debe mostrar los títulos recientes.');
    });

    test('Cabeceras de seguridad presentes', function (): void {
        $response = httpRequest('GET', '/');
        check(($response['headers']['x-content-type-options'] ?? '') === 'nosniff', 'Falta X-Content-Type-Options.');
        check(($response['headers']['x-frame-options'] ?? '') === 'SAMEORIGIN', 'Falta X-Frame-Options.');
        check(isset($response['headers']['content-security-policy']), 'Falta Content-Security-Policy.');
        check(str_contains($response['headers']['content-security-policy'] ?? '', "default-src 'self'"), 'La CSP no es la esperada.');
    });

    test('Listados principales responden 200', function (): void {
        foreach (['/tiendas/index.php', '/titulos/index.php', '/editoriales/index.php'] as $path) {
            $response = httpRequest('GET', $path);
            assertStatus(200, $response, $path);
        }
    });

    test('Selector de editoriales se genera desde la base de datos', function () use ($pdo): void {
        $publisher = (string) $pdo->query('SELECT nombre_pub FROM publicadores ORDER BY id_pub LIMIT 1')->fetchColumn();
        $response = httpRequest('GET', '/titulos/create.php');
        assertStatus(200, $response, 'Formulario de título');
        assertContains($publisher, $response['body'], 'El selector debe incluir una editorial de la base de datos.');
    });

    test('Crear tienda con CSRF válido', function () use ($storeName, &$storeId): void {
        $form = httpRequest('GET', '/tiendas/create.php');
        $token = csrfFrom($form['body']);

        $response = httpRequest('POST', '/tiendas/create.php', [
            '_csrf' => $token,
            'nombre' => $storeName,
            'direccion' => 'Av. HTTP 123',
            'telefono' => '+51 900 123 456',
            'email' => 'http-test@bookmanager.test',
        ]);

        assertStatus(302, $response, 'Crear tienda');
        assertContains('/tiendas/index.php', $response['headers']['location'] ?? '', 'Debe redirigir al listado.');

        $list = httpRequest('GET', '/tiendas/index.php?q=' . urlencode($storeName));
        assertStatus(200, $list, 'Listado tras crear');
        assertContains($storeName, $list['body'], 'La tienda creada debe aparecer.');
        assertContains('se registró correctamente', $list['body'], 'Debe mostrarse el mensaje de éxito.');

        $stmt = db()->prepare('SELECT id_tienda FROM tiendas WHERE nombre = :nombre LIMIT 1');
        $stmt->execute([':nombre' => $storeName]);
        $storeId = (int) $stmt->fetchColumn();
        check($storeId > 0, 'La tienda debe existir en la base de datos.');
    });

    test('Editar tienda', function () use (&$storeId, $storeUpdated): void {
        $form = httpRequest('GET', '/tiendas/edit.php?id=' . $storeId);
        assertStatus(200, $form, 'Formulario de edición de tienda');
        $token = csrfFrom($form['body']);

        $response = httpRequest('POST', '/tiendas/edit.php?id=' . $storeId, [
            '_csrf' => $token,
            'nombre' => $storeUpdated,
            'direccion' => 'Av. HTTP Actualizada 456',
            'telefono' => '+51 911 222 333',
            'email' => 'http-editada@bookmanager.test',
        ]);

        assertStatus(302, $response, 'Editar tienda');

        $stmt = db()->prepare('SELECT nombre FROM tiendas WHERE id_tienda = :id');
        $stmt->execute([':id' => $storeId]);
        check($stmt->fetchColumn() === $storeUpdated, 'El nombre editado debe persistir.');
    });

    test('Validación de tienda inválida devuelve 422', function (): void {
        $form = httpRequest('GET', '/tiendas/create.php');
        $token = csrfFrom($form['body']);

        $response = httpRequest('POST', '/tiendas/create.php', [
            '_csrf' => $token,
            'nombre' => '',
            'direccion' => '',
            'telefono' => 'abc',
            'email' => 'correo-invalido',
        ]);

        assertStatus(422, $response, 'Validación de tienda');
        assertContains('El campo nombre es obligatorio.', $response['body'], 'Debe mostrarse el error de nombre.');
        assertContains('Revisa la información del formulario', $response['body'], 'Debe mostrarse el resumen de errores.');
    });

    test('POST sin token CSRF devuelve 403', function (): void {
        $response = httpRequest('POST', '/tiendas/create.php', [
            'nombre' => 'BM_TEST_sin_csrf',
            'direccion' => '',
            'telefono' => '',
            'email' => '',
        ]);

        assertStatus(403, $response, 'CSRF ausente');
        assertContains('Sesión expirada', $response['body'], 'Debe mostrarse el error de sesión.');
    });

    test('Búsqueda no vulnerable a inyección SQL', function (): void {
        $response = httpRequest('GET', '/tiendas/index.php?q=' . urlencode("' OR 1=1 --"));
        assertStatus(200, $response, 'Búsqueda de inyección');
        assertContains('Sin resultados', $response['body'], 'La inyección no debe devolver resultados.');
        assertNotContains('Librería Central', $response['body'], 'No debe listar tiendas existentes.');
    });

    test('El nombre con XSS se muestra escapado', function () use ($xssName): void {
        $form = httpRequest('GET', '/tiendas/create.php');
        $token = csrfFrom($form['body']);

        $create = httpRequest('POST', '/tiendas/create.php', [
            '_csrf' => $token,
            'nombre' => $xssName,
            'direccion' => '',
            'telefono' => '',
            'email' => '',
        ]);
        assertStatus(302, $create, 'Crear tienda XSS');

        $list = httpRequest('GET', '/tiendas/index.php?q=' . urlencode('BM_TEST_XSS_'));
        assertStatus(200, $list, 'Listado XSS');
        assertContains('&lt;script&gt;alert(1)&lt;/script&gt;', $list['body'], 'El nombre debe estar escapado.');
        assertNotContains('<script>alert(1)</script>', $list['body'], 'No debe inyectarse HTML sin escapar.');

        $deleteToken = csrfFrom($list['body']);
        $stmt = db()->prepare('SELECT id_tienda FROM tiendas WHERE nombre = :nombre LIMIT 1');
        $stmt->execute([':nombre' => $xssName]);
        $xssId = (int) $stmt->fetchColumn();
        check($xssId > 0, 'La tienda XSS debe existir para eliminarla.');

        $delete = httpRequest('POST', '/tiendas/delete.php', [
            '_csrf' => $deleteToken,
            'id' => $xssId,
        ]);
        assertStatus(302, $delete, 'Eliminar tienda XSS');
    });

    test('Crear título y actualizar stock', function () use ($titleName, $publisherId, &$titleId): void {
        $form = httpRequest('GET', '/titulos/create.php');
        $token = csrfFrom($form['body']);

        $response = httpRequest('POST', '/titulos/create.php', [
            '_csrf' => $token,
            'titulo' => $titleName,
            'autor' => 'Autor HTTP',
            'id_pub' => $publisherId,
            'precio' => '45,90',
            'stock' => '4',
        ]);

        assertStatus(302, $response, 'Crear título');

        $stmt = db()->prepare('SELECT * FROM titulos WHERE titulo = :titulo LIMIT 1');
        $stmt->execute([':titulo' => $titleName]);
        $title = $stmt->fetch();
        check($title !== false, 'El título debe existir en la base de datos.');
        $titleId = (int) $title['id_titulo'];
        check(abs((float) $title['precio'] - 45.90) < 0.001, 'El precio con coma debe normalizarse.');
        check((int) $title['stock'] === 4, 'El stock inicial debe ser 4.');

        $form = httpRequest('GET', '/titulos/edit.php?id=' . $titleId);
        assertStatus(200, $form, 'Formulario de edición de título');
        $token = csrfFrom($form['body']);

        $update = httpRequest('POST', '/titulos/edit.php?id=' . $titleId, [
            '_csrf' => $token,
            'titulo' => $titleName,
            'autor' => 'Autor HTTP Actualizado',
            'id_pub' => $publisherId,
            'precio' => '39.90',
            'stock' => '1',
        ]);
        assertStatus(302, $update, 'Editar título');

        $stmt = db()->prepare('SELECT stock, autor FROM titulos WHERE id_titulo = :id');
        $stmt->execute([':id' => $titleId]);
        $updated = $stmt->fetch();
        check((int) $updated['stock'] === 1, 'El stock actualizado debe ser 1.');
        check($updated['autor'] === 'Autor HTTP Actualizado', 'El autor actualizado debe persistir.');

        $list = httpRequest('GET', '/titulos/index.php?q=' . urlencode($titleName));
        assertStatus(200, $list, 'Listado de títulos');
        assertContains($titleName, $list['body'], 'El título debe aparecer en el listado.');
        assertContains('1 uds.', $list['body'], 'Debe mostrarse el stock actualizado.');
    });

    test('Validación de editorial inexistente devuelve 422', function (): void {
        $form = httpRequest('GET', '/titulos/create.php');
        $token = csrfFrom($form['body']);

        $response = httpRequest('POST', '/titulos/create.php', [
            '_csrf' => $token,
            'titulo' => 'BM_TEST_Editorial_invalida',
            'autor' => 'Autor',
            'id_pub' => '999999',
            'precio' => '10.00',
            'stock' => '1',
        ]);

        assertStatus(422, $response, 'Editorial inexistente');
        assertContains('La editorial seleccionada no existe.', $response['body'], 'Debe rechazar editorial inexistente.');
    });

    test('Eliminar título', function () use (&$titleId): void {
        $list = httpRequest('GET', '/titulos/index.php?q=' . urlencode('BM_TEST_HTTP_Titulo_'));
        $token = csrfFrom($list['body']);

        $response = httpRequest('POST', '/titulos/delete.php', [
            '_csrf' => $token,
            'id' => $titleId,
        ]);

        assertStatus(302, $response, 'Eliminar título');

        $stmt = db()->prepare('SELECT COUNT(*) FROM titulos WHERE id_titulo = :id');
        $stmt->execute([':id' => $titleId]);
        check((int) $stmt->fetchColumn() === 0, 'El título eliminado no debe existir.');
    });

    test('Eliminar tienda de prueba', function () use (&$storeId): void {
        $list = httpRequest('GET', '/tiendas/index.php?q=' . urlencode('BM_TEST_HTTP_Tienda_'));
        $token = csrfFrom($list['body']);

        $response = httpRequest('POST', '/tiendas/delete.php', [
            '_csrf' => $token,
            'id' => $storeId,
        ]);

        assertStatus(302, $response, 'Eliminar tienda');

        $stmt = db()->prepare('SELECT COUNT(*) FROM tiendas WHERE id_tienda = :id');
        $stmt->execute([':id' => $storeId]);
        check((int) $stmt->fetchColumn() === 0, 'La tienda eliminada no debe existir.');
    });

    test('Registro inexistente devuelve 404', function (): void {
        $tienda = httpRequest('GET', '/tiendas/edit.php?id=999999');
        assertStatus(404, $tienda, 'Tienda 404');
        assertContains('Tienda no encontrada', $tienda['body'], 'Debe mostrar el error 404.');

        $titulo = httpRequest('GET', '/titulos/edit.php?id=999999');
        assertStatus(404, $titulo, 'Título 404');
        assertContains('Título no encontrado', $titulo['body'], 'Debe mostrar el error 404.');
    });

    test('Eliminación por GET devuelve 405', function (): void {
        $response = httpRequest('GET', '/tiendas/delete.php');
        assertStatus(405, $response, 'Método no permitido');
        assertContains('Método no permitido', $response['body'], 'Debe rechazar GET.');
    });

    test('Archivos internos bloqueados por Apache', function (): void {
        foreach (['/config/config.php', '/database/seed.sql', '/.env.example', '/tests/run.php'] as $path) {
            $response = httpRequest('GET', $path);
            assertStatus(403, $response, 'Bloqueo de ' . $path);
        }
    });

    test('Recursos estáticos disponibles', function (): void {
        foreach (['/assets/css/app.css', '/assets/js/app.js', '/assets/vendor/bootstrap/bootstrap.min.css'] as $path) {
            $response = httpRequest('GET', $path);
            assertStatus(200, $response, 'Recurso ' . $path);
        }
    });

    test('Filtros y paginación de títulos', function (): void {
        $response = httpRequest('GET', '/titulos/index.php?orden=precio-desc&id_pub=1&page=1');
        assertStatus(200, $response, 'Filtros de títulos');
        assertContains('Catálogo de títulos', $response['body'], 'La página debe cargar con filtros.');

        $pageTwo = httpRequest('GET', '/titulos/index.php?page=2');
        assertStatus(200, $pageTwo, 'Página 2 de títulos');
    });
} finally {
    try {
        $pdo->exec("DELETE FROM titulos WHERE titulo LIKE 'BM_TEST_%'");
        $pdo->exec("DELETE FROM tiendas WHERE nombre LIKE 'BM_TEST_%'");
    } catch (Throwable $cleanupError) {
        echo "[WARN] No se pudo limpiar por completo: {$cleanupError->getMessage()}\n";
    }

    @unlink($cookieFile);
}

$finalStores = (int) $pdo->query('SELECT COUNT(*) FROM tiendas')->fetchColumn();
$finalTitles = (int) $pdo->query('SELECT COUNT(*) FROM titulos')->fetchColumn();

if ($finalStores !== $initialStores || $finalTitles !== $initialTitles) {
    $failed++;
    $failures[] = 'Los conteos finales no coinciden con los iniciales.';
    echo "[FAIL] Limpieza de datos de prueba\n";
} else {
    $passed++;
    echo "[PASS] Limpieza de datos de prueba\n";
}

echo "\n----------------------------------------\n";
echo "Pruebas HTTP superadas: {$passed}\n";
echo "Pruebas HTTP fallidas:  {$failed}\n";
echo "----------------------------------------\n";

if ($failed > 0) {
    echo "Fallos:\n";
    foreach ($failures as $failure) {
        echo " - {$failure}\n";
    }
    exit(1);
}

echo "Resultado: TODAS LAS PRUEBAS HTTP PASARON\n";
exit(0);
