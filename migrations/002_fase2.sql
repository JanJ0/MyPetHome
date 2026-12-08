-- Ejecutar una vez después de database.sql y antes de 003_especie_otro.sql.
-- Las sentencias CREATE son idempotentes. Los ALTER de mascotas se ejecutan una sola vez.

CREATE TABLE IF NOT EXISTS refugios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120) NOT NULL,
    ubicacion VARCHAR(160) NOT NULL DEFAULT '',
    email_publico VARCHAR(190) NOT NULL DEFAULT '',
    telefono_publico VARCHAR(32) NOT NULL DEFAULT '',
    nota_visitas TEXT NOT NULL,
    fecha_creacion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_refugios_nombre (nombre)
) ENGINE=InnoDB;

ALTER TABLE mascotas
    ADD COLUMN historia TEXT NULL,
    ADD COLUMN color VARCHAR(80) NULL,
    ADD COLUMN tipo_pelo VARCHAR(80) NULL,
    ADD COLUMN personalidad VARCHAR(255) NULL,
    ADD COLUMN educado_en_casa TINYINT UNSIGNED NULL,
    ADD COLUMN esterilizado TINYINT UNSIGNED NULL,
    ADD COLUMN vacunado TINYINT UNSIGNED NULL,
    ADD COLUMN microchip TINYINT UNSIGNED NULL,
    ADD COLUMN compatible_ninos TINYINT UNSIGNED NULL,
    ADD COLUMN compatible_perros TINYINT UNSIGNED NULL,
    ADD COLUMN compatible_gatos TINYINT UNSIGNED NULL,
    ADD COLUMN compatible_otros_animales TINYINT UNSIGNED NULL,
    ADD COLUMN refugio_id INT UNSIGNED NULL;

CREATE TABLE IF NOT EXISTS mascota_fotos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    mascota_id INT UNSIGNED NOT NULL,
    imagen VARCHAR(255) NOT NULL,
    texto_alternativo VARCHAR(255) NOT NULL DEFAULT '',
    orden SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_fotos_mascota FOREIGN KEY (mascota_id) REFERENCES mascotas(id) ON DELETE CASCADE,
    INDEX idx_fotos_mascota (mascota_id, orden)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS solicitudes_adopcion (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    mascota_id INT UNSIGNED NULL,
    mascota_id_original INT UNSIGNED NOT NULL,
    mascota_nombre VARCHAR(100) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    telefono VARCHAR(32) NULL,
    vivienda VARCHAR(20) NOT NULL,
    mensaje TEXT NULL,
    fecha_solicitud TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_solicitudes_mascota FOREIGN KEY (mascota_id) REFERENCES mascotas(id) ON DELETE SET NULL,
    INDEX idx_solicitudes_email_mascota (mascota_id, email, fecha_solicitud),
    INDEX idx_solicitudes_fecha (fecha_solicitud)
) ENGINE=InnoDB;

-- Añadir las relaciones solo si no existen en la instalación.
ALTER TABLE mascotas ADD CONSTRAINT fk_mascotas_refugio FOREIGN KEY (refugio_id) REFERENCES refugios(id) ON DELETE SET NULL;
