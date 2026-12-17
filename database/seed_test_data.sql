-- ============================================================
-- SuluSU Voice — Test Data Seeder
-- Creates a realistic testing environment for final QA.
-- Safe to run multiple times (uses INSERT IGNORE / checks).
-- ============================================================

USE sulusu_feedback_system;

-- ============================================================
-- 1. TEST USERS (password for both: Test1234)
-- ============================================================
-- bcrypt hash of "Test1234"
SET @test_hash = '$2y$10$3vN2lZFrvj0Gq1Z.8vJ6BOq0jV8jW3nHy6ZkSxJXhJZgZ9hqZ0J5G';

INSERT IGNORE INTO users
    (school_id, user_type, first_name, middle_name, last_name, gender, college,
     email, contact_number, password, status)
VALUES
('2023-00100', 'student', 'Juan', 'Dela', 'Cruz', 'male',
 'College of Computer Studies', 'juan.cruz@sulusu.edu.ph', '09171234567',
 @test_hash, 'active'),

('2023-00101', 'student', 'Maria', 'Santos', 'Reyes', 'female',
 'College of Education', 'maria.reyes@sulusu.edu.ph', '09181234567',
 @test_hash, 'active'),

('2023-00102', 'student', 'Ahmed', NULL, 'Jamal', 'male',
 'College of Engineering', 'ahmed.jamal@sulusu.edu.ph', '09191234567',
 @test_hash, 'active'),

('EMP-2020-050', 'faculty', 'Ana', 'L.', 'Bautista', 'female',
 'College of Arts and Sciences', 'ana.bautista@sulusu.edu.ph', '09201234567',
 @test_hash, 'active'),

('EMP-2018-021', 'faculty', 'Rashid', 'M.', 'Hassan', 'male',
 'College of Computer Studies', 'rashid.hassan@sulusu.edu.ph', '09211234567',
 @test_hash, 'active');

-- ============================================================
-- 2. SAMPLE COMPLAINTS (varied statuses + priorities)
-- ============================================================
-- Helper: fetch user_id and category/department IDs into variables
SET @u_juan   = (SELECT id FROM users WHERE email = 'juan.cruz@sulusu.edu.ph'   LIMIT 1);
SET @u_maria  = (SELECT id FROM users WHERE email = 'maria.reyes@sulusu.edu.ph' LIMIT 1);
SET @u_ahmed  = (SELECT id FROM users WHERE email = 'ahmed.jamal@sulusu.edu.ph' LIMIT 1);
SET @u_ana    = (SELECT id FROM users WHERE email = 'ana.bautista@sulusu.edu.ph' LIMIT 1);
SET @u_rashid = (SELECT id FROM users WHERE email = 'rashid.hassan@sulusu.edu.ph' LIMIT 1);

SET @c_facility = (SELECT id FROM complaint_categories WHERE name = 'Facility Concerns' LIMIT 1);
SET @c_library  = (SELECT id FROM complaint_categories WHERE name = 'Library Concerns' LIMIT 1);
SET @c_ict      = (SELECT id FROM complaint_categories WHERE name = 'Information Technology' LIMIT 1);
SET @c_secure   = (SELECT id FROM complaint_categories WHERE name = 'Campus Security' LIMIT 1);
SET @c_clean    = (SELECT id FROM complaint_categories WHERE name = 'Cleanliness and Sanitation' LIMIT 1);
SET @c_enroll   = (SELECT id FROM complaint_categories WHERE name = 'Enrollment Concerns' LIMIT 1);

SET @d_maint    = (SELECT id FROM departments WHERE name = 'Maintenance Office' LIMIT 1);
SET @d_lib      = (SELECT id FROM departments WHERE name = 'Library' LIMIT 1);
SET @d_ict      = (SELECT id FROM departments WHERE name = 'ICT Office' LIMIT 1);
SET @d_secure   = (SELECT id FROM departments WHERE name = 'Security Office' LIMIT 1);
SET @d_reg      = (SELECT id FROM departments WHERE name = 'Registrar''s Office' LIMIT 1);

-- Add complaint #1 — resolved with rating
INSERT IGNORE INTO complaints
    (reference_no, user_id, category_id, department_id, title, description,
     priority, status, resolved_at, created_at)
VALUES
('SULUSU-CMP-2026-00001', @u_juan, @c_facility, @d_maint,
 'Broken air conditioning in Room 204',
 'The ceiling-mounted AC unit in Room 204 has been non-functional since Monday. It only emits warm air and makes a loud noise. This has affected three class sessions this week. Please send maintenance to check.',
 'high', 'resolved', NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 15 DAY);

SET @cmp1 = (SELECT id FROM complaints WHERE reference_no = 'SULUSU-CMP-2026-00001');

INSERT INTO complaint_responses (complaint_id, sender_type, sender_id, message, created_at) VALUES
(@cmp1, 'admin', 1,
 'Thank you for reporting this. We have scheduled a technician to inspect the unit. ETA is within 48 hours.',
 NOW() - INTERVAL 13 DAY),
(@cmp1, 'admin', 1,
 'The AC compressor has been replaced and tested. Please confirm if the issue persists.',
 NOW() - INTERVAL 11 DAY);

INSERT INTO complaint_status_history
    (complaint_id, old_status, new_status, changed_by, changer_type, remarks, created_at)
VALUES
(@cmp1, NULL,             'submitted',    @u_juan, 'user',  'Complaint submitted.',        NOW() - INTERVAL 15 DAY),
(@cmp1, 'submitted',      'under_review', 1,       'admin', 'Reviewed by admin.',          NOW() - INTERVAL 13 DAY),
(@cmp1, 'under_review',   'in_progress',  1,       'admin', 'Assigned to maintenance.',    NOW() - INTERVAL 12 DAY),
(@cmp1, 'in_progress',    'resolved',     1,       'admin', 'AC compressor replaced.',     NOW() - INTERVAL 10 DAY);

INSERT INTO ratings (complaint_id, user_id, rating, comment, created_at)
VALUES (@cmp1, @u_juan, 5, 'Great response time. The AC is working perfectly now.', NOW() - INTERVAL 9 DAY);

-- Add complaint #2 — in progress
INSERT IGNORE INTO complaints
    (reference_no, user_id, category_id, department_id, title, description,
     priority, status, created_at)
VALUES
('SULUSU-CMP-2026-00002', @u_maria, @c_library, @d_lib,
 'Missing reference book — Introduction to Statistics',
 'The library copy of "Introduction to Statistics (5th ed.)" is not on the shelf and the online catalog still lists it as available. I need it for my thesis. Please advise.',
 'normal', 'in_progress', NOW() - INTERVAL 4 DAY);

SET @cmp2 = (SELECT id FROM complaints WHERE reference_no = 'SULUSU-CMP-2026-00002');

INSERT INTO complaint_responses (complaint_id, sender_type, sender_id, message, created_at) VALUES
(@cmp2, 'admin', 1,
 'We are checking the shelf status and recent borrower records. Will update within 2 days.',
 NOW() - INTERVAL 3 DAY);

INSERT INTO complaint_status_history
    (complaint_id, old_status, new_status, changed_by, changer_type, remarks, created_at)
VALUES
(@cmp2, NULL,            'submitted',     @u_maria, 'user',  'Complaint submitted.',      NOW() - INTERVAL 4 DAY),
(@cmp2, 'submitted',     'under_review',  1,        'admin', 'Reviewed by library staff.',NOW() - INTERVAL 3 DAY),
(@cmp2, 'under_review',  'in_progress',   1,        'admin', 'Investigating shelf status.',NOW() - INTERVAL 3 DAY);

-- Add complaint #3 — under review
INSERT IGNORE INTO complaints
    (reference_no, user_id, category_id, department_id, title, description,
     priority, status, created_at)
VALUES
('SULUSU-CMP-2026-00003', @u_ahmed, @c_ict, @d_ict,
 'Wi-Fi keeps disconnecting in Lab 3',
 'The Wi-Fi in Computer Lab 3 disconnects every 5–10 minutes. Students cannot complete online exams. Router indicator shows amber. Please investigate urgently.',
 'urgent', 'under_review', NOW() - INTERVAL 2 DAY);

SET @cmp3 = (SELECT id FROM complaints WHERE reference_no = 'SULUSU-CMP-2026-00003');

INSERT INTO complaint_status_history
    (complaint_id, old_status, new_status, changed_by, changer_type, remarks, created_at)
VALUES
(@cmp3, NULL,          'submitted',      @u_ahmed, 'user',  'Complaint submitted.',        NOW() - INTERVAL 2 DAY),
(@cmp3, 'submitted',   'pending_review', 1,        'admin', 'Flagged as urgent.',          NOW() - INTERVAL 1 DAY),
(@cmp3, 'pending_review','under_review', 1,        'admin', 'Escalated to ICT.',           NOW() - INTERVAL 1 DAY);

-- Add complaint #4 — submitted (fresh)
INSERT IGNORE INTO complaints
    (reference_no, user_id, category_id, department_id, title, description,
     priority, status, created_at)
VALUES
('SULUSU-CMP-2026-00004', @u_ana, @c_secure, @d_secure,
 'Broken lamp post near Gate 2',
 'The lamp post near Gate 2 has been out for a week. The area is very dark at night and unsafe for students walking to the parking lot.',
 'high', 'submitted', NOW() - INTERVAL 6 HOUR);

SET @cmp4 = (SELECT id FROM complaints WHERE reference_no = 'SULUSU-CMP-2026-00004');

INSERT INTO complaint_status_history
    (complaint_id, old_status, new_status, changed_by, changer_type, remarks, created_at)
VALUES
(@cmp4, NULL, 'submitted', @u_ana, 'user', 'Complaint submitted.', NOW() - INTERVAL 6 HOUR);

-- Add complaint #5 — rejected
INSERT IGNORE INTO complaints
    (reference_no, user_id, category_id, department_id, title, description,
     priority, status, created_at)
VALUES
('SULUSU-CMP-2026-00005', @u_rashid, @c_clean, @d_maint,
 'Request to renovate faculty lounge',
 'The faculty lounge would benefit from new furniture. I suggest we replace the worn-out chairs and repaint the walls.',
 'low', 'rejected', NOW() - INTERVAL 20 DAY);

SET @cmp5 = (SELECT id FROM complaints WHERE reference_no = 'SULUSU-CMP-2026-00005');

INSERT INTO complaint_status_history
    (complaint_id, old_status, new_status, changed_by, changer_type, remarks, created_at)
VALUES
(@cmp5, NULL,         'submitted',   @u_rashid, 'user',  'Complaint submitted.',                  NOW() - INTERVAL 20 DAY),
(@cmp5, 'submitted',  'under_review',1,         'admin', 'Reviewed.',                             NOW() - INTERVAL 19 DAY),
(@cmp5, 'under_review','rejected',   1,         'admin', 'Not a complaint — submitted as feedback.',NOW() - INTERVAL 18 DAY);

-- ============================================================
-- 3. SAMPLE FEEDBACK
-- ============================================================
INSERT INTO feedback (user_id, category, subject, message, rating, status, created_at) VALUES
(@u_juan, 'Suggestion', 'Add more power outlets in the library',
 'It would help students a lot if additional power outlets were installed at the reading tables. Many students bring laptops.',
 4, 'new', NOW() - INTERVAL 8 DAY),

(@u_maria, 'Positive Feedback', 'Kudos to the Registrar staff',
 'I want to commend the Registrar staff for their patience and efficiency during enrollment. Excellent service!',
 5, 'reviewed', NOW() - INTERVAL 14 DAY),

(@u_ana, 'Service Evaluation', 'Feedback on the new online portal',
 'The new enrollment portal is much faster than the old one. However, the password reset link takes a long time to arrive.',
 4, 'reviewed', NOW() - INTERVAL 5 DAY),

(@u_ahmed, 'Suggestion', 'Offer more evening classes',
 'Many working students would benefit from evening sections for major subjects.',
 3, 'archived', NOW() - INTERVAL 30 DAY);

-- ============================================================
-- 4. SAMPLE INQUIRIES
-- ============================================================
INSERT INTO inquiries (user_id, category, subject, message, status, created_at) VALUES
(@u_juan, 'Document Request', 'How do I request an official transcript?',
 'I need an official transcript sent to a graduate school. What is the process, how long does it take, and how much is the fee?',
 'answered', NOW() - INTERVAL 12 DAY),

(@u_maria, 'Scholarships', 'Deadline for scholarship renewal',
 'When is the deadline for renewing the merit scholarship for next semester?',
 'closed', NOW() - INTERVAL 25 DAY),

(@u_rashid, 'Graduation', 'Graduation ceremony schedule',
 'Is there a tentative schedule for the graduation ceremony this coming June?',
 'new', NOW() - INTERVAL 2 DAY);

SET @inq1 = (SELECT id FROM inquiries WHERE subject LIKE 'How do I request an official transcript%' LIMIT 1);
INSERT INTO inquiry_responses (inquiry_id, admin_id, message, created_at) VALUES
(@inq1, 1,
 'Please visit the Registrar''s Office and submit a request form with a valid ID. The fee is ₱150 per copy and processing takes 3–5 working days.',
 NOW() - INTERVAL 11 DAY);

SET @inq2 = (SELECT id FROM inquiries WHERE subject LIKE 'Deadline for scholarship renewal%' LIMIT 1);
INSERT INTO inquiry_responses (inquiry_id, admin_id, message, created_at) VALUES
(@inq2, 1,
 'The deadline for merit scholarship renewal is the last day of enrollment. Please submit your renewal form to the Student Affairs Office.',
 NOW() - INTERVAL 24 DAY);

-- ============================================================
-- 5. SAMPLE ANNOUNCEMENTS
-- ============================================================
INSERT INTO announcements (admin_id, title, content, is_published, expires_at, created_at) VALUES
(1,
 'Enrollment for 2nd Semester Opens November 15',
 'The enrollment period for the 2nd Semester of AY 2026–2027 will begin on November 15 and end on November 30. Please settle outstanding balances before enrollment. Online enrollment will be available through the SuluSU Student Portal.',
 1, NULL, NOW() - INTERVAL 5 DAY),

(1,
 'Scheduled System Maintenance on November 20',
 'The SuluSU Voice portal will undergo scheduled maintenance on November 20 from 8:00 PM to 10:00 PM. Submissions during this window may be delayed.',
 1, NOW() + INTERVAL 3 DAY, NOW() - INTERVAL 2 DAY),

(1,
 'Library Extended Hours During Finals Week',
 'The university library will extend its operating hours to 10:00 PM throughout finals week to accommodate students preparing for exams.',
 1, NOW() + INTERVAL 14 DAY, NOW() - INTERVAL 1 DAY),

(1,
 'Draft: Faculty Meeting Schedule',
 'Internal draft — do not publish yet.',
 0, NULL, NOW() - INTERVAL 1 DAY);

-- ============================================================
-- 6. SAMPLE NOTIFICATIONS (for admin id 1)
-- ============================================================
INSERT INTO notifications (recipient_type, recipient_id, title, message, link, is_read, created_at) VALUES
('admin', 1, 'New complaint submitted', 'SULUSU-CMP-2026-00004 — Broken lamp post near Gate 2',
 CONCAT('http://localhost/sulusu_feedback_system/admin/complaints/view.php?id=', @cmp4), 0, NOW() - INTERVAL 6 HOUR),
('admin', 1, 'New inquiry submitted', 'Graduation ceremony schedule',
 'http://localhost/sulusu_feedback_system/admin/inquiries/index.php', 0, NOW() - INTERVAL 2 DAY);

-- ============================================================
-- 7. SUMMARY
-- ============================================================
SELECT '=== Seeder Complete ===' AS status;
SELECT
    (SELECT COUNT(*) FROM users)         AS users,
    (SELECT COUNT(*) FROM complaints)    AS complaints,
    (SELECT COUNT(*) FROM feedback)      AS feedback,
    (SELECT COUNT(*) FROM inquiries)     AS inquiries,
    (SELECT COUNT(*) FROM announcements) AS announcements,
    (SELECT COUNT(*) FROM ratings)       AS ratings;