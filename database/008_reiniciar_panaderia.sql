-- El docente decide si sus alumnos pueden reiniciar la panadería. No modifica partidas.
-- Se importa una sola vez; por defecto queda habilitado, como hasta ahora.
ALTER TABLE bt_class_settings ADD COLUMN reset_enabled TINYINT(1) NOT NULL DEFAULT 1;
