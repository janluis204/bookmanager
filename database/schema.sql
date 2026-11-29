-- =====================================================================
-- BookManager · Esquema de base de datos (MySQL 8 / MariaDB)
-- Este script es no destructivo: crea las tablas si no existen.
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tiendas (
    id_tienda INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    direccion VARCHAR(255) NULL,
    telefono VARCHAR(20) NULL,
    email VARCHAR(120) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tiendas_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS publicadores (
    id_pub INT AUTO_INCREMENT PRIMARY KEY,
    nombre_pub VARCHAR(150) NOT NULL,
    contacto VARCHAR(100) NULL,
    INDEX idx_publicadores_nombre (nombre_pub)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS titulos (
    id_titulo INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(200) NOT NULL,
    autor VARCHAR(150) NOT NULL,
    id_pub INT NOT NULL,
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_titulos_titulo (titulo),
    INDEX idx_titulos_autor (autor),
    INDEX idx_titulos_publicador (id_pub),
    CONSTRAINT fk_titulo_publicador
        FOREIGN KEY (id_pub)
        REFERENCES publicadores (id_pub)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
