CREATE TABLE IF NOT EXISTS Courses (
    CourseID INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    CourseTitle VARCHAR(150) NOT NULL,
    CourseDescription TEXT NOT NULL,
    CourseImage VARCHAR(500) NULL,
    ImageAlt VARCHAR(255) NOT NULL DEFAULT '',
    CategoryName VARCHAR(80) NOT NULL,
    CourseLevel VARCHAR(40) NOT NULL,
    DurationWeeks TINYINT UNSIGNED NOT NULL,
    CourseLink VARCHAR(500) NOT NULL,
    CreatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_courses_title (CourseTitle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO Courses
    (CourseTitle, CourseDescription, CourseImage, ImageAlt, CategoryName, CourseLevel, DurationWeeks, CourseLink)
VALUES
    ('Web Development', 'Build your foundation with HTML, CSS and the web.', 'https://images.unsplash.com/photo-1515879218367-8466d910aaa4?auto=format&fit=crop&w=700&q=80', 'Code displayed on a computer screen', 'Development', 'Beginner', 6, 'https://developer.mozilla.org/en-US/docs/Learn'),
    ('Python Programming', 'Practice problem-solving with a beginner-friendly language.', 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=700&q=80', 'Computer circuit board representing technology and computing', 'Programming', 'Beginner', 7, 'https://docs.python.org/3/tutorial/'),
    ('Database Basics', 'Understand tables, relationships and SQL queries.', 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=700&q=80', 'Laptop showing a software development workspace', 'Data', 'Intermediate', 6, 'https://www.w3schools.com/sql/');
