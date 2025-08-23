-- Course and Skills Management Tables
-- Run this SQL code to create the course recommendation system

-- 1. Courses Table (BSIT, BSCS, CPE, BSIS, etc.)
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(10) NOT NULL UNIQUE,
    course_name VARCHAR(255) NOT NULL,
    course_description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Skills Table (Problem Solving, Technical Skills, etc.)
CREATE TABLE skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    skill_name VARCHAR(255) NOT NULL,
    skill_description TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 3. Course Skills Mapping (Which skills are required for which courses)
CREATE TABLE course_skills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    skill_id INT NOT NULL,
    skill_weight DECIMAL(3,2) DEFAULT 1.00, -- How important this skill is for the course (0.1 to 3.0)
    minimum_score DECIMAL(3,2) DEFAULT 3.00, -- Minimum score needed in this skill for course recommendation
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE CASCADE,
    UNIQUE KEY unique_course_skill (course_id, skill_id)
);

-- 4. Update assessment_questions table to link with skills instead of free text category
ALTER TABLE assessment_questions 
ADD COLUMN skill_id INT NULL,
ADD FOREIGN KEY (skill_id) REFERENCES skills(id) ON DELETE SET NULL;

-- Note: We'll keep the category column for backward compatibility but use skill_id going forward

-- 5. Course Recommendations Table (to store and track recommendations)
CREATE TABLE course_recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT NOT NULL,
    assessment_session_id VARCHAR(100) NOT NULL,
    recommendation_score DECIMAL(5,2) NOT NULL, -- Calculated score for this course
    skill_match_percentage DECIMAL(5,2) NOT NULL, -- Percentage of skills that meet minimum requirements
    overall_average DECIMAL(3,2) NOT NULL, -- User's overall average score
    recommended_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_user_session (user_id, assessment_session_id),
    INDEX idx_recommendation_score (recommendation_score DESC)
);

-- Create indexes for better performance
CREATE INDEX idx_courses_active ON courses(is_active);
CREATE INDEX idx_skills_active ON skills(is_active);
CREATE INDEX idx_course_skills_course ON course_skills(course_id);
CREATE INDEX idx_course_skills_skill ON course_skills(skill_id);
CREATE INDEX idx_questions_skill ON assessment_questions(skill_id);

-- Views for easier data retrieval
CREATE VIEW v_course_skill_details AS
SELECT 
    c.id as course_id,
    c.course_code,
    c.course_name,
    s.id as skill_id,
    s.skill_name,
    cs.skill_weight,
    cs.minimum_score
FROM courses c
JOIN course_skills cs ON c.id = cs.course_id
JOIN skills s ON cs.skill_id = s.id
WHERE c.is_active = 1 AND s.is_active = 1;

CREATE VIEW v_user_skill_scores AS
SELECT 
    ar.user_id,
    ar.assessment_session_id,
    q.skill_id,
    s.skill_name,
    AVG(ar.response_value) as avg_score,
    COUNT(*) as question_count
FROM assessment_responses ar
JOIN assessment_questions q ON ar.question_id = q.id
JOIN skills s ON q.skill_id = s.id
WHERE q.skill_id IS NOT NULL
GROUP BY ar.user_id, ar.assessment_session_id, q.skill_id;
