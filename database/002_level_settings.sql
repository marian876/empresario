-- Agrega la configuración docente sin borrar grupos ni partidas existentes.
CREATE TABLE IF NOT EXISTS bt_class_settings (
    classroom_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    level2_enabled TINYINT(1) NOT NULL DEFAULT 0,
    bakery_running TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT bt_class_settings_fk FOREIGN KEY (classroom_id) REFERENCES bt_classrooms(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
