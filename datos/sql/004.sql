CREATE TABLE IF NOT EXISTS categorias (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  espacio_id INT UNSIGNED NULL,
  nombre VARCHAR(80) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (espacio_id) REFERENCES espacios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
ALTER TABLE ejercicios ADD COLUMN categoria_id INT UNSIGNED NULL;
--;
ALTER TABLE ejercicios ADD COLUMN espacio_id INT UNSIGNED NULL;
--;
ALTER TABLE ejercicios MODIFY uso ENUM('lectura','diagnostico','practica') NOT NULL DEFAULT 'lectura';
--;
ALTER TABLE lecturas ADD COLUMN clase ENUM('lectura','practica') NOT NULL DEFAULT 'lectura';
--;
CREATE TABLE IF NOT EXISTS plantillas_sesion (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  ajustes TEXT NOT NULL,
  UNIQUE KEY (usuario_id, nombre),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE IF NOT EXISTS sesiones_estudio (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  pasos TEXT NOT NULL,
  iniciada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  terminada DATETIME NULL,
  KEY (usuario_id, terminada),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
