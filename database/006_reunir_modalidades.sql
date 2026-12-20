-- Ejecutar una sola vez sobre instalaciones anteriores a esta actualización.
-- Sustituye el índice único por uno normal sin borrar datos ni la clave foránea.
ALTER TABLE bt_edumeg_courses ADD INDEX bt_edumeg_class_idx (classroom_id), DROP INDEX classroom_id;
