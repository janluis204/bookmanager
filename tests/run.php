<?php

declare(strict_types=1);

/**
 * Pruebas de integración de modelos, validaciones y seguridad básica.
 * Ejecutar dentro del contenedor:
 *   docker exec bookmanager_app php /var/www/html/tests/run.php
 */

require_once __DIR__ . '/../includes/bootstrap.php';

use App\Models\Publicador;
use App\Models\Tienda;
use App\Models\Titulo;
use App\Support\Validator;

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

function checkSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(
            $message . ' (esperado: ' . var_export($expected, true) . ', obtenido: ' . var_export($actual, true) . ')'
        );
    }
}

$pdo = db();
$tiendaModel = new Tienda($pdo);
$tituloModel = new Titulo($pdo);
$publicadorModel = new Publicador($pdo);
$suffix = bin2hex(random_bytes(4));
$storeName = 'BM_TEST_Tienda_' . $suffix;
$storeUpdated = $storeName . '_editada';
$titleName = 'BM_TEST_Titulo_' . $suffix;

$initialStores = $tiendaModel->countAll();
$initialTitles = $tituloModel->countAll();
$initialPublishers = $publicadorModel->countAll();

$pdo->beginTransaction();

try {
    test('Conexión PDO reutilizable', function (): void {
        check(db() === db(), 'db() debe devolver la misma conexión PDO.');
    });

    test('Datos iniciales de editoriales disponibles', function () use ($publicadorModel): void {
        check($publicadorModel->countAll() >= 6, 'Se esperaban al menos 6 editoriales iniciales.');
        check($publicadorModel->exists(1), 'La editorial con id 1 debe existir.');
    });

    test('Validador: campos obligatorios', function (): void {
        $validator = new Validator(['nombre' => ''], ['nombre' => 'nombre']);
        $validator->required('nombre');
        check($validator->fails(), 'Un nombre vacío debe fallar.');
        checkSame('El campo nombre es obligatorio.', $validator->error('nombre'), 'Mensaje de obligatorio.');
    });

    test('Validador: correo y teléfono inválidos', function (): void {
        $validator = new Validator(
            ['email' => 'no-es-correo', 'telefono' => 'abc'],
            ['email' => 'correo electrónico', 'telefono' => 'teléfono']
        );
        $validator->email('email')->phone('telefono');
        check($validator->fails(), 'Los datos inválidos deben fallar.');
        check($validator->error('email') !== null, 'Debe existir error de correo.');
        check($validator->error('telefono') !== null, 'Debe existir error de teléfono.');
    });

    test('Validador: precio con coma y stock negativo', function (): void {
        $validator = new Validator(['precio' => '12,50', 'stock' => '-3']);
        $validator->decimal('precio', 0, 100)->integer('stock', 0, 100);
        check($validator->error('precio') === null, 'El precio 12,50 debe ser válido.');
        check($validator->error('stock') !== null, 'El stock negativo debe fallar.');
    });

    test('Validador: longitud máxima', function (): void {
        $validator = new Validator(['nombre' => str_repeat('a', 101)]);
        $validator->maxLength('nombre', 100);
        check($validator->fails(), 'Un texto de 101 caracteres debe fallar con máximo 100.');
    });

    test('Helper e() escapa XSS', function (): void {
        checkSame(
            '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;',
            e('<script>alert("x")</script>'),
            'El helper e() debe escapar etiquetas y comillas.'
        );
    });

    test('Tienda: crear y buscar', function () use ($tiendaModel, $storeName): void {
        $id = $tiendaModel->create([
            'nombre' => $storeName,
            'direccion' => 'Av. de Prueba 123',
            'telefono' => '+51 900 000 000',
            'email' => 'test@bookmanager.test',
        ]);

        check($id > 0, 'El ID de la tienda debe ser positivo.');
        $store = $tiendaModel->find($id);
        check($store !== null, 'La tienda creada debe encontrarse.');
        checkSame($storeName, $store['nombre'], 'El nombre debe coincidir.');

        $page = $tiendaModel->paginate($storeName, 1, 8);
        checkSame(1, $page['total'], 'La búsqueda debe encontrar una tienda.');
    });

    test('Tienda: actualizar', function () use ($tiendaModel, $storeName, $storeUpdated): void {
        $page = $tiendaModel->paginate($storeName, 1, 8);
        $id = (int) $page['items'][0]['id_tienda'];

        $tiendaModel->update($id, [
            'nombre' => $storeUpdated,
            'direccion' => 'Av. Actualizada 456',
            'telefono' => '+51 911 111 111',
            'email' => 'editada@bookmanager.test',
        ]);

        $store = $tiendaModel->find($id);
        checkSame($storeUpdated, $store['nombre'], 'El nombre actualizado debe persistir.');
    });

    test('Tienda: eliminar', function () use ($tiendaModel, $storeUpdated): void {
        $page = $tiendaModel->paginate($storeUpdated, 1, 8);
        $id = (int) $page['items'][0]['id_tienda'];
        check($tiendaModel->delete($id), 'La eliminación debe devolver true.');
        check($tiendaModel->find($id) === null, 'La tienda eliminada no debe existir.');
    });

    test('Título: crear, consultar y actualizar', function () use ($tituloModel, $publicadorModel, $titleName): void {
        $publisher = $publicadorModel->all()[0] ?? null;
        check($publisher !== null, 'Debe existir una editorial para la prueba.');
        $idPub = (int) $publisher['id_pub'];

        $id = $tituloModel->create([
            'titulo' => $titleName,
            'autor' => 'Autor de Prueba',
            'id_pub' => $idPub,
            'precio' => 19.99,
            'stock' => 7,
        ]);

        check($id > 0, 'El ID del título debe ser positivo.');
        $title = $tituloModel->find($id);
        check($title !== null, 'El título creado debe encontrarse.');
        checkSame($titleName, $title['titulo'], 'El título debe coincidir.');
        check($title['nombre_pub'] !== '', 'La consulta debe incluir la editorial.');

        $page = $tituloModel->paginate($titleName, null, 'titulo', 'asc', 1, 8);
        checkSame(1, $page['total'], 'La búsqueda debe encontrar el título.');

        $tituloModel->update($id, [
            'titulo' => $titleName,
            'autor' => 'Autor Actualizado',
            'id_pub' => $idPub,
            'precio' => 24.50,
            'stock' => 2,
        ]);

        $title = $tituloModel->find($id);
        checkSame(2, (int) $title['stock'], 'El stock actualizado debe persistir.');
        checkSame('Autor Actualizado', $title['autor'], 'El autor actualizado debe persistir.');

        $lowStock = array_column($tituloModel->lowStock(5, 20), 'id_titulo');
        check(in_array($id, array_map('intval', $lowStock), true), 'El título debe aparecer en stock bajo.');

        check($tituloModel->delete($id), 'La eliminación del título debe devolver true.');
        check($tituloModel->find($id) === null, 'El título eliminado no debe existir.');
    });

    test('Búsqueda resistente a inyección SQL', function () use ($tiendaModel): void {
        $injection = "' OR 1=1 --";
        checkSame(0, $tiendaModel->countFiltered($injection), 'La cadena de inyección no debe devolver registros.');
        $page = $tiendaModel->paginate($injection, 1, 8);
        checkSame([], $page['items'], 'La búsqueda de inyección no debe listar tiendas.');
    });

    test('Agregados del panel', function () use ($tituloModel): void {
        check($tituloModel->totalStock() >= 0, 'El stock total no puede ser negativo.');
        check($tituloModel->inventoryValue() >= 0, 'El valor del inventario no puede ser negativo.');
        check(count($tituloModel->recent(3)) <= 3, 'La consulta reciente debe respetar el límite.');
    });

    test('Rollback de pruebas', function () use ($pdo): void {
        check($pdo->inTransaction(), 'Debe existir una transacción activa.');
        $pdo->rollBack();
        check(!$pdo->inTransaction(), 'La transacción debe cerrarse.');
    });

    test('Los datos originales no se modificaron', function () use ($tiendaModel, $tituloModel, $publicadorModel, $initialStores, $initialTitles, $initialPublishers): void {
        checkSame($initialStores, $tiendaModel->countAll(), 'El número de tiendas debe mantenerse.');
        checkSame($initialTitles, $tituloModel->countAll(), 'El número de títulos debe mantenerse.');
        checkSame($initialPublishers, $publicadorModel->countAll(), 'El número de editoriales debe mantenerse.');
    });
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $failed++;
    $failures[] = 'Error inesperado: ' . $exception->getMessage();
    echo "[FAIL] Error inesperado\n       {$exception->getMessage()}\n";
}

echo "\n----------------------------------------\n";
echo "Pruebas superadas: {$passed}\n";
echo "Pruebas fallidas:  {$failed}\n";
echo "----------------------------------------\n";

if ($failed > 0) {
    echo "Fallos:\n";
    foreach ($failures as $failure) {
        echo " - {$failure}\n";
    }
    exit(1);
}

echo "Resultado: TODAS LAS PRUEBAS PASARON\n";
exit(0);
