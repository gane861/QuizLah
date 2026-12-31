<?php
declare(strict_types=1);

require_once __DIR__ . "/quizdb.php";

$queries = [
    "users" => "CREATE TABLE IF NOT EXISTS users (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(150) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('admin', 'student') NOT NULL DEFAULT 'student',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "quizzes" => "CREATE TABLE IF NOT EXISTS quizzes (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        subject VARCHAR(100) NOT NULL,
        difficulty ENUM('easy', 'medium', 'hard') NOT NULL DEFAULT 'medium',
        api_category_id INT UNSIGNED NULL,
        created_by INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_quizzes_user
            FOREIGN KEY (created_by) REFERENCES users(id)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "questions" => "CREATE TABLE IF NOT EXISTS questions (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        quiz_id INT UNSIGNED NOT NULL,
        question_text TEXT NOT NULL,
        option_a VARCHAR(255) NOT NULL,
        option_b VARCHAR(255) NOT NULL,
        option_c VARCHAR(255) NOT NULL,
        option_d VARCHAR(255) NOT NULL,
        correct_option ENUM('A', 'B', 'C', 'D') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_questions_quiz
            FOREIGN KEY (quiz_id) REFERENCES quizzes(id)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "quiz_attempts" => "CREATE TABLE IF NOT EXISTS quiz_attempts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        quiz_id INT UNSIGNED NOT NULL,
        score INT UNSIGNED NOT NULL,
        total_questions INT UNSIGNED NOT NULL,
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_attempts_user
            FOREIGN KEY (user_id) REFERENCES users(id)
            ON DELETE CASCADE,
        CONSTRAINT fk_attempts_quiz
            FOREIGN KEY (quiz_id) REFERENCES quizzes(id)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "materials" => "CREATE TABLE IF NOT EXISTS materials (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(150) NOT NULL,
        topic VARCHAR(100) NOT NULL,
        notes TEXT NOT NULL,
        resource_url VARCHAR(255) NULL,
        created_by INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_materials_user
            FOREIGN KEY (created_by) REFERENCES users(id)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "study_targets" => "CREATE TABLE IF NOT EXISTS study_targets (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        subject VARCHAR(100) NOT NULL,
        target_score INT UNSIGNED NOT NULL,
        current_score INT UNSIGNED NOT NULL DEFAULT 0,
        target_date DATE NOT NULL,
        status ENUM('pending', 'in_progress', 'completed') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_targets_user
            FOREIGN KEY (user_id) REFERENCES users(id)
            ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

$allOk = true;

foreach ($queries as $table => $sql) {
    if (mysqli_query($conn, $sql)) {
        echo "Table `" . htmlspecialchars($table, ENT_QUOTES, "UTF-8") . "` ready.<br>";
    } else {
        $allOk = false;
        echo "Error creating `" . htmlspecialchars($table, ENT_QUOTES, "UTF-8") . "`: "
            . htmlspecialchars(mysqli_error($conn), ENT_QUOTES, "UTF-8") . "<br>";
    }
}

mysqli_close($conn);

if ($allOk) {
    echo "<br>All QuizLah tables created successfully.";
}