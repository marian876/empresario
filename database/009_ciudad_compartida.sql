-- Compañeros visibles en la ciudad y fila en las tiendas. No modifica cuentas ni partidas.
-- Se importa una sola vez. Guarda solo la última posición de cada alumno conectado.
-- El docente decide si su curso comparte la ciudad; por defecto, sí.
ALTER TABLE bt_class_settings ADD COLUMN shared_city TINYINT(1) NOT NULL DEFAULT 1;
CREATE TABLE IF NOT EXISTS bt_presence (
    student_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    classroom_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(191) NOT NULL,
    place VARCHAR(20) NOT NULL,
    x DOUBLE NOT NULL,
    z DOUBLE NOT NULL,
    yaw DOUBLE NOT NULL,
    seen_at DOUBLE NOT NULL,
    queue_place VARCHAR(20) NULL,
    queue_at DOUBLE NULL,
    turn_at DOUBLE NULL,
    KEY bt_presence_class (classroom_id, seen_at),
    CONSTRAINT bt_presence_student_fk FOREIGN KEY (student_id) REFERENCES bt_students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
