-- Enlace adicional con EduMeg; no modifica ni elimina cuentas ni partidas anteriores.
CREATE TABLE IF NOT EXISTS bt_edumeg_courses (
    edumeg_course_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    classroom_id BIGINT UNSIGNED NOT NULL UNIQUE,
    course_name VARCHAR(191) NOT NULL,
    CONSTRAINT bt_edumeg_course_class_fk FOREIGN KEY (classroom_id) REFERENCES bt_classrooms(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bt_edumeg_students (
    edumeg_student_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    edumeg_course_id BIGINT UNSIGNED NOT NULL,
    classroom_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(255) NOT NULL,
    full_name VARCHAR(191) NOT NULL,
    student_id BIGINT UNSIGNED NULL UNIQUE,
    CONSTRAINT bt_edumeg_student_course_fk FOREIGN KEY (edumeg_course_id) REFERENCES bt_edumeg_courses(edumeg_course_id),
    CONSTRAINT bt_edumeg_student_class_fk FOREIGN KEY (classroom_id) REFERENCES bt_classrooms(id),
    CONSTRAINT bt_edumeg_student_game_fk FOREIGN KEY (student_id) REFERENCES bt_students(id),
    UNIQUE KEY bt_edumeg_course_email (edumeg_course_id,email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
