-- Importar en la base MySQL/MariaDB creada desde hPanel.
-- No borra tablas ni datos existentes. No contiene credenciales.
CREATE TABLE IF NOT EXISTS bt_schema_version (
    version INT NOT NULL PRIMARY KEY,
    installed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bt_classrooms (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(8) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    name VARCHAR(40) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY bt_classrooms_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bt_students (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    classroom_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(40) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    game LONGBLOB NOT NULL,
    summary LONGTEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY bt_students_class_name (classroom_id, name),
    CONSTRAINT bt_students_class_fk FOREIGN KEY (classroom_id) REFERENCES bt_classrooms(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO bt_schema_version(version) VALUES (1);

CREATE TABLE IF NOT EXISTS bt_class_settings (
    classroom_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    level2_enabled TINYINT(1) NOT NULL DEFAULT 0,
    bakery_running TINYINT(1) NOT NULL DEFAULT 0,
    reset_enabled TINYINT(1) NOT NULL DEFAULT 1,
    shared_city TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT bt_class_settings_fk FOREIGN KEY (classroom_id) REFERENCES bt_classrooms(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Enlace adicional con EduMeg; no modifica ni elimina cuentas ni partidas anteriores.
CREATE TABLE IF NOT EXISTS bt_edumeg_courses (
    edumeg_course_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    classroom_id BIGINT UNSIGNED NOT NULL,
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

-- Cuentas locales escolares; no se comparten contraseñas con EduMeg.
CREATE TABLE IF NOT EXISTS bt_school_accounts (
    student_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    first_name VARCHAR(191) NOT NULL,
    last_name VARCHAR(191) NOT NULL,
    full_name VARCHAR(191) NOT NULL,
    CONSTRAINT bt_school_account_student_fk FOREIGN KEY (student_id) REFERENCES bt_students(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bt_school_login_attempts (
    attempt_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    attempts INT NOT NULL,
    started_at BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bt_staff_users (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,email VARCHAR(255) NOT NULL UNIQUE,name VARCHAR(191) NOT NULL,role VARCHAR(20) NOT NULL,password_hash VARCHAR(255) NOT NULL,active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bt_staff_courses (staff_id BIGINT UNSIGNED NOT NULL,classroom_id BIGINT UNSIGNED NOT NULL,PRIMARY KEY(staff_id,classroom_id),FOREIGN KEY(staff_id) REFERENCES bt_staff_users(id),FOREIGN KEY(classroom_id) REFERENCES bt_classrooms(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bt_password_resets (student_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,requested_at BIGINT NOT NULL,code_hash VARCHAR(255) NULL,expires_at BIGINT NULL,attempts INT NOT NULL DEFAULT 0,FOREIGN KEY(student_id) REFERENCES bt_students(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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

-- Compañeros visibles en la ciudad y fila en las tiendas. No modifica cuentas ni partidas.
-- Guarda solo la última posición de cada alumno conectado.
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
CREATE TABLE IF NOT EXISTS bt_gestures (
    student_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    classroom_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(12) NOT NULL,
    made_at DOUBLE NOT NULL,
    KEY bt_gestures_class (classroom_id, made_at),
    CONSTRAINT bt_gestures_student_fk FOREIGN KEY (student_id) REFERENCES bt_students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
