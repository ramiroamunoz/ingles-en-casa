CREATE TABLE IF NOT EXISTS ajustes (
  clave VARCHAR(40) PRIMARY KEY,
  valor VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE IF NOT EXISTS contenidos_instalados (
  archivo VARCHAR(80) PRIMARY KEY,
  instalado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
ALTER TABLE textos MODIFY origen ENUM('propio','importado','ia','clasico','adaptado') NOT NULL DEFAULT 'propio';
