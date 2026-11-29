-- =====================================================================
-- BookManager · Datos iniciales
-- Editoriales de prueba + tiendas y títulos de demostración.
-- Es no destructivo: usa ON DUPLICATE KEY UPDATE con identificadores fijos.
-- =====================================================================

SET NAMES utf8mb4;

INSERT INTO publicadores (id_pub, nombre_pub, contacto) VALUES
    (1, 'Penguin Random House Grupo Editorial', 'ventas@prhgrupo.com'),
    (2, 'Editorial Planeta', 'contacto@planeta.com'),
    (3, 'Fondo de Cultura Económica', 'info@fce.com'),
    (4, 'Editorial Anagrama', 'info@anagrama-ed.es'),
    (5, 'Santillana', 'atencion@santillana.com'),
    (6, 'Editorial Norma', 'servicio@norma.com')
ON DUPLICATE KEY UPDATE
    nombre_pub = VALUES(nombre_pub),
    contacto = VALUES(contacto);

INSERT INTO tiendas (id_tienda, nombre, direccion, telefono, email) VALUES
    (1, 'Librería Central', 'Av. Principal 123, Lima', '+51 999 111 222', 'central@bookmanager.test'),
    (2, 'Librería El Faro', 'Jr. Comercio 456, Cusco', '+51 984 222 333', 'elfaro@bookmanager.test'),
    (3, 'Librería Horizonte', 'Calle Los Libros 789, Arequipa', '+51 959 333 444', 'horizonte@bookmanager.test'),
    (4, 'Librería del Sur', 'Av. Cultura 321, Trujillo', '+51 944 444 555', 'delsur@bookmanager.test'),
    (5, 'Librería La Pluma', 'Jr. Amazonas 654, Piura', '+51 973 555 666', 'lapluma@bookmanager.test')
ON DUPLICATE KEY UPDATE
    nombre = VALUES(nombre),
    direccion = VALUES(direccion),
    telefono = VALUES(telefono),
    email = VALUES(email);

INSERT INTO titulos (id_titulo, titulo, autor, id_pub, precio, stock) VALUES
    (1, 'Cien años de soledad', 'Gabriel García Márquez', 1, 59.90, 12),
    (2, 'La ciudad y los perros', 'Mario Vargas Llosa', 1, 49.90, 7),
    (3, 'Rayuela', 'Julio Cortázar', 1, 54.50, 4),
    (4, 'El amor en los tiempos del cólera', 'Gabriel García Márquez', 1, 52.00, 9),
    (5, 'La casa de los espíritus', 'Isabel Allende', 2, 48.90, 6),
    (6, 'Como agua para chocolate', 'Laura Esquivel', 2, 42.00, 3),
    (7, 'Pedro Páramo', 'Juan Rulfo', 3, 35.00, 15),
    (8, 'El laberinto de la soledad', 'Octavio Paz', 3, 39.50, 5),
    (9, '2666', 'Roberto Bolaño', 4, 89.90, 2),
    (10, 'Los detectives salvajes', 'Roberto Bolaño', 4, 75.00, 8),
    (11, 'La sombra del viento', 'Carlos Ruiz Zafón', 5, 62.00, 0),
    (12, 'El principito', 'Antoine de Saint-Exupéry', 5, 29.90, 20)
ON DUPLICATE KEY UPDATE
    titulo = VALUES(titulo),
    autor = VALUES(autor),
    id_pub = VALUES(id_pub),
    precio = VALUES(precio),
    stock = VALUES(stock);
