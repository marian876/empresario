-- Vínculos creados individualmente después de autenticarse en EduMeg.
CREATE TABLE IF NOT EXISTS bt_edumeg_direct_students (
    edumeg_student_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    classroom_id BIGINT UNSIGNED NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    full_name VARCHAR(191) NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL UNIQUE,
    CONSTRAINT bt_edu_direct_class_fk FOREIGN KEY (classroom_id) REFERENCES bt_classrooms(id),
    CONSTRAINT bt_edu_direct_student_fk FOREIGN KEY (student_id) REFERENCES bt_students(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
