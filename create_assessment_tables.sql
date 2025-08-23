-- Assessment Tables for FEU Roosevelt CAPE System
-- Run this SQL code to create the assessment tables

-- Drop existing tables if they exist (to start fresh)
DROP TABLE IF EXISTS assessment_responses;
DROP TABLE IF EXISTS question_choices;
DROP TABLE IF EXISTS assessment_questions;

-- 1. Assessment Questions Table
CREATE TABLE assessment_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_text TEXT NOT NULL,
    question_type ENUM('multiple_choice', 'rating', 'text') DEFAULT 'multiple_choice',
    category VARCHAR(100) NULL,
    is_active BOOLEAN DEFAULT TRUE,
    correct_choice_id INT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- 2. Question Choices Table
CREATE TABLE question_choices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    choice_text TEXT NOT NULL,
    choice_value INT DEFAULT 1,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (question_id) REFERENCES assessment_questions(id) ON DELETE CASCADE
);

-- 3. Assessment Responses Table
CREATE TABLE assessment_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    question_id INT NOT NULL,
    choice_id INT NULL,
    response_text TEXT NULL,
    response_value INT NULL,
    assessment_session_id VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (question_id) REFERENCES assessment_questions(id) ON DELETE CASCADE,
    FOREIGN KEY (choice_id) REFERENCES question_choices(id) ON DELETE SET NULL
);

-- Add foreign key constraint for correct_choice_id after question_choices table is created
ALTER TABLE assessment_questions 
ADD CONSTRAINT fk_correct_choice 
FOREIGN KEY (correct_choice_id) REFERENCES question_choices(id) ON DELETE SET NULL;

-- Create indexes for better performance
CREATE INDEX idx_questions_active ON assessment_questions(is_active);
CREATE INDEX idx_questions_category ON assessment_questions(category);
CREATE INDEX idx_choices_question ON question_choices(question_id);
CREATE INDEX idx_choices_active ON question_choices(is_active);
CREATE INDEX idx_responses_user ON assessment_responses(user_id);
CREATE INDEX idx_responses_session ON assessment_responses(assessment_session_id);
CREATE INDEX idx_responses_question ON assessment_responses(question_id);

-- Insert sample data (optional - you can remove this if you don't want sample data)
/*
INSERT INTO assessment_questions (question_text, category, created_by) VALUES
('I enjoy working with numbers and solving mathematical problems', 'Analytical Skills', 1),
('I prefer working in teams rather than working alone', 'Social Skills', 1),
('I am comfortable using technology and computer applications', 'Technical Skills', 1);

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
(3, 'Strongly Disagree', 1);
*/
