-- FEU Roosevelt CAPE - Users Table Only
-- Created: August 22, 2025

CREATE DATABASE IF NOT EXISTS feu_cape_system;
USE feu_cape_system;

-- Users table for registration and authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    student_id VARCHAR(50) UNIQUE,
    is_admin TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Assessment Questions table
CREATE TABLE assessment_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_text TEXT NOT NULL,
    question_type ENUM('multiple_choice', 'rating', 'text') DEFAULT 'multiple_choice',
    category VARCHAR(100),
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Question Choices table
CREATE TABLE question_choices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    choice_text TEXT NOT NULL,
    choice_value INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (question_id) REFERENCES assessment_questions(id) ON DELETE CASCADE
);

-- Student Assessment Responses table
CREATE TABLE assessment_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    question_id INT NOT NULL,
    choice_id INT,
    response_text TEXT,
    response_value INT,
    assessment_session_id VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES assessment_questions(id) ON DELETE CASCADE,
    FOREIGN KEY (choice_id) REFERENCES question_choices(id) ON DELETE SET NULL
);

-- Create index for email for faster lookups
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_admin ON users(is_admin);
CREATE INDEX idx_questions_active ON assessment_questions(is_active);
CREATE INDEX idx_choices_question ON question_choices(question_id);
CREATE INDEX idx_responses_user ON assessment_responses(user_id);
CREATE INDEX idx_responses_session ON assessment_responses(assessment_session_id);

-- Insert default admin user (password: admin123)
INSERT INTO users (first_name, last_name, email, password, is_admin) 
VALUES ('Admin', 'User', 'admin@feu.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1);

-- Sample assessment questions
INSERT INTO assessment_questions (question_text, category, created_by) VALUES
('I enjoy working with numbers and mathematical concepts', 'Analytical Skills', 1),
('I prefer working in teams rather than alone', 'Social Skills', 1),
('I am comfortable with technology and computer applications', 'Technical Skills', 1),
('I enjoy creative activities like writing, drawing, or designing', 'Creative Skills', 1),
('I like to lead and take charge of projects', 'Leadership Skills', 1);

-- Sample choices for questions
INSERT INTO question_choices (question_id, choice_text, choice_value) VALUES
-- Question 1 choices
(1, 'Strongly Agree', 5),
(1, 'Agree', 4),
(1, 'Neutral', 3),
(1, 'Disagree', 2),
(1, 'Strongly Disagree', 1),
-- Question 2 choices
(2, 'Strongly Agree', 5),
(2, 'Agree', 4),
(2, 'Neutral', 3),
(2, 'Disagree', 2),
(2, 'Strongly Disagree', 1),
-- Question 3 choices
(3, 'Strongly Agree', 5),
(3, 'Agree', 4),
(3, 'Neutral', 3),
(3, 'Disagree', 2),
(3, 'Strongly Disagree', 1),
-- Question 4 choices
(4, 'Strongly Agree', 5),
(4, 'Agree', 4),
(4, 'Neutral', 3),
(4, 'Disagree', 2),
(4, 'Strongly Disagree', 1),
-- Question 5 choices
(5, 'Strongly Agree', 5),
(5, 'Agree', 4),
(5, 'Neutral', 3),
(5, 'Disagree', 2),
(5, 'Strongly Disagree', 1);
