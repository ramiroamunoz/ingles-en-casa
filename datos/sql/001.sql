CREATE TABLE espacios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE usuarios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  espacio_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  usuario VARCHAR(40) NOT NULL UNIQUE,
  clave_hash VARCHAR(255) NOT NULL,
  usa_pin TINYINT(1) NOT NULL DEFAULT 0,
  rol ENUM('admin','editor','estudiante') NOT NULL DEFAULT 'estudiante',
  grupo ENUM('ninos','adolescentes','adultos') NOT NULL DEFAULT 'adultos',
  puede_configurar TINYINT(1) NOT NULL DEFAULT 1,
  idioma ENUM('es','en') NOT NULL DEFAULT 'es',
  perfil_id INT UNSIGNED NULL,
  sello INT UNSIGNED NOT NULL DEFAULT 1,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  ultimo_acceso DATETIME NULL,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (espacio_id) REFERENCES espacios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE intentos_acceso (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario VARCHAR(40) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  momento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (usuario, momento), KEY (ip, momento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE opciones (
  clave VARCHAR(40) PRIMARY KEY,
  grupo VARCHAR(40) NOT NULL,
  etiqueta VARCHAR(120) NOT NULL,
  ayuda VARCHAR(255) NOT NULL DEFAULT '',
  tipo ENUM('nivel','si_no','numero','una','varias') NOT NULL,
  valores TEXT NULL,
  defecto TEXT NOT NULL,
  orden INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE perfiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE perfil_valores (
  perfil_id INT UNSIGNED NOT NULL,
  clave VARCHAR(40) NOT NULL,
  valor TEXT NOT NULL,
  PRIMARY KEY (perfil_id, clave),
  FOREIGN KEY (perfil_id) REFERENCES perfiles(id) ON DELETE CASCADE,
  FOREIGN KEY (clave) REFERENCES opciones(clave) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE perfil_versiones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  perfil_id INT UNSIGNED NOT NULL,
  valores TEXT NOT NULL,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (perfil_id) REFERENCES perfiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE temas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  espacio_id INT UNSIGNED NULL,
  nombre VARCHAR(80) NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (espacio_id) REFERENCES espacios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE textos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  espacio_id INT UNSIGNED NULL,
  tema_id INT UNSIGNED NULL,
  titulo VARCHAR(160) NOT NULL,
  nivel VARCHAR(3) NOT NULL,
  grupo ENUM('ninos','adolescentes','adultos') NOT NULL DEFAULT 'adolescentes',
  tipo VARCHAR(40) NOT NULL DEFAULT 'relato',
  cuerpo MEDIUMTEXT NOT NULL,
  traduccion MEDIUMTEXT NOT NULL,
  glosario TEXT NOT NULL,
  dibujos TEXT NOT NULL,
  palabras INT UNSIGNED NOT NULL DEFAULT 0,
  origen ENUM('propio','importado','ia') NOT NULL DEFAULT 'propio',
  autor VARCHAR(160) NOT NULL DEFAULT '',
  licencia VARCHAR(160) NOT NULL DEFAULT '',
  referencia TEXT NOT NULL,
  estado ENUM('borrador','publicado','archivado') NOT NULL DEFAULT 'borrador',
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  modificado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY (estado, nivel),
  FOREIGN KEY (espacio_id) REFERENCES espacios(id),
  FOREIGN KEY (tema_id) REFERENCES temas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE entradas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  espacio_id INT UNSIGNED NULL,
  tipo ENUM('palabra','phrasal','expresion','conector') NOT NULL DEFAULT 'palabra',
  termino VARCHAR(80) NOT NULL,
  ipa VARCHAR(100) NOT NULL DEFAULT '',
  clase VARCHAR(40) NOT NULL DEFAULT '',
  nivel VARCHAR(3) NOT NULL DEFAULT 'A1',
  formas TEXT NOT NULL,
  sinonimos VARCHAR(255) NOT NULL DEFAULT '',
  antonimos VARCHAR(255) NOT NULL DEFAULT '',
  nota TEXT NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (termino),
  FOREIGN KEY (espacio_id) REFERENCES espacios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE acepciones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entrada_id INT UNSIGNED NOT NULL,
  significado VARCHAR(255) NOT NULL,
  contexto VARCHAR(255) NOT NULL DEFAULT '',
  orden INT NOT NULL DEFAULT 0,
  FOREIGN KEY (entrada_id) REFERENCES entradas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE ejemplos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  acepcion_id INT UNSIGNED NOT NULL,
  ingles VARCHAR(400) NOT NULL,
  espanol VARCHAR(400) NOT NULL DEFAULT '',
  FOREIGN KEY (acepcion_id) REFERENCES acepciones(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE texto_entradas (
  texto_id INT UNSIGNED NOT NULL,
  entrada_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (texto_id, entrada_id),
  FOREIGN KEY (texto_id) REFERENCES textos(id) ON DELETE CASCADE,
  FOREIGN KEY (entrada_id) REFERENCES entradas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE ejercicios (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  texto_id INT UNSIGNED NULL,
  uso ENUM('lectura','diagnostico') NOT NULL DEFAULT 'lectura',
  tipo VARCHAR(20) NOT NULL,
  habilidad VARCHAR(20) NOT NULL,
  nivel VARCHAR(3) NOT NULL DEFAULT 'A1',
  enunciado VARCHAR(500) NOT NULL,
  datos TEXT NOT NULL,
  explicacion TEXT NOT NULL,
  orden INT NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  KEY (texto_id, activo), KEY (uso, nivel),
  FOREIGN KEY (texto_id) REFERENCES textos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE lecturas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  texto_id INT UNSIGNED NULL,
  titulo VARCHAR(160) NOT NULL,
  nivel VARCHAR(3) NOT NULL,
  ejercicios TEXT NOT NULL,
  iniciada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  terminada DATETIME NULL,
  segundos INT UNSIGNED NOT NULL DEFAULT 0,
  aciertos INT UNSIGNED NOT NULL DEFAULT 0,
  total INT UNSIGNED NOT NULL DEFAULT 0,
  KEY (usuario_id, terminada),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (texto_id) REFERENCES textos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE respuestas (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  lectura_id INT UNSIGNED NOT NULL,
  ejercicio_id INT UNSIGNED NULL,
  habilidad VARCHAR(20) NOT NULL,
  enunciado VARCHAR(500) NOT NULL,
  respuesta VARCHAR(400) NOT NULL,
  solucion VARCHAR(400) NOT NULL,
  explicacion TEXT NOT NULL,
  correcta TINYINT(1) NOT NULL,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY una_por_lectura (lectura_id, ejercicio_id),
  KEY (usuario_id, creado),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (lectura_id) REFERENCES lecturas(id) ON DELETE CASCADE,
  FOREIGN KEY (ejercicio_id) REFERENCES ejercicios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE diccionario_personal (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  entrada_id INT UNSIGNED NULL,
  texto_id INT UNSIGNED NULL,
  termino VARCHAR(80) NOT NULL,
  significado VARCHAR(255) NOT NULL DEFAULT '',
  nota VARCHAR(400) NOT NULL DEFAULT '',
  estado ENUM('nueva','aprendiendo','conocida') NOT NULL DEFAULT 'nueva',
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY (usuario_id, termino),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
  FOREIGN KEY (entrada_id) REFERENCES entradas(id) ON DELETE SET NULL,
  FOREIGN KEY (texto_id) REFERENCES textos(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE colecciones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  UNIQUE KEY (usuario_id, nombre),
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE coleccion_palabras (
  coleccion_id INT UNSIGNED NOT NULL,
  palabra_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (coleccion_id, palabra_id),
  FOREIGN KEY (coleccion_id) REFERENCES colecciones(id) ON DELETE CASCADE,
  FOREIGN KEY (palabra_id) REFERENCES diccionario_personal(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
--;
CREATE TABLE diagnosticos (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  nivel VARCHAR(3) NOT NULL,
  detalle TEXT NOT NULL,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
