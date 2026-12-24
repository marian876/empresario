-- Acciones de los personajes (saludar, aplaudir, festejar, bailar) que ven los compañeros.
-- Solo agrega una tabla: no modifica cuentas ni partidas. Se puede importar más de una vez.
-- Sin este paso el juego funciona igual, pero cada alumno ve solo sus propias acciones.
CREATE TABLE IF NOT EXISTS bt_gestures (
    student_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    classroom_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(12) NOT NULL,
    made_at DOUBLE NOT NULL,
    KEY bt_gestures_class (classroom_id, made_at),
    CONSTRAINT bt_gestures_student_fk FOREIGN KEY (student_id) REFERENCES bt_students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
