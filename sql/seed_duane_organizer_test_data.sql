-- Dummy setup data for system testing.
-- Organizer login:
--   Email: duanerondancel@gmail.com
--   Password: Organizer@123
--
-- Judge logins:
--   alyssa.mendoza.judge@example.com / JudgeA@123
--   marco.reyes.judge@example.com / JudgeB@123
--   bianca.santos.judge@example.com / JudgeC@123
--   gabriel.cruz.judge@example.com / JudgeD@123
--
-- This seed creates 3 unscored pageants with contestants, judges, rounds, and criteria.

START TRANSACTION;

SET @organizer_email = 'duanerondancel@gmail.com';

INSERT INTO users (username, email, role, password, is_verified, is_active, temporary_password_required, created_at)
VALUES (
  'Duane Rondancel',
  @organizer_email,
  'organizer',
  '$2y$10$JyulAB57nwgUqkY2nQvdcOl2m8KzvlyKVi4k/HhQAL9KUFZgi.q5O',
  1,
  1,
  0,
  NOW()
)
ON DUPLICATE KEY UPDATE
  username = VALUES(username),
  role = 'organizer',
  password = VALUES(password),
  is_verified = 1,
  is_active = 1,
  temporary_password_required = 0;

SELECT id INTO @organizer_id FROM users WHERE email = @organizer_email LIMIT 1;

INSERT INTO users (username, email, role, password, is_verified, is_active, temporary_password_required, created_at)
VALUES
  ('Alyssa Mendoza', 'alyssa.mendoza.judge@example.com', 'judge', '$2y$10$oHrHoXjcF8YaqcDox/K1TOI7qr.7W2QBlBaBLr8E4rnkx.yb2ZTIG', 1, 1, 0, NOW()),
  ('Marco Reyes', 'marco.reyes.judge@example.com', 'judge', '$2y$10$UqhJguKHeFknFixQFXxNbuRVpLHFDhw6QJLHuHaTVMAMygbdopA4i', 1, 1, 0, NOW()),
  ('Bianca Santos', 'bianca.santos.judge@example.com', 'judge', '$2y$10$3boqyn8xcqpmgX/d5H7yuOe0SsIMqem8.Ra24FIczgHqqe/yR18aC', 1, 1, 0, NOW()),
  ('Gabriel Cruz', 'gabriel.cruz.judge@example.com', 'judge', '$2y$10$kDNG3kpTmMKPoSd7IvTnC.MgvN9jOqEw6noPujiOqHT1efRRXrG/u', 1, 1, 0, NOW())
ON DUPLICATE KEY UPDATE
  username = VALUES(username),
  role = 'judge',
  password = VALUES(password),
  is_verified = 1,
  is_active = 1,
  temporary_password_required = 0;

SELECT id INTO @judge_alyssa FROM users WHERE email = 'alyssa.mendoza.judge@example.com' LIMIT 1;
SELECT id INTO @judge_marco FROM users WHERE email = 'marco.reyes.judge@example.com' LIMIT 1;
SELECT id INTO @judge_bianca FROM users WHERE email = 'bianca.santos.judge@example.com' LIMIT 1;
SELECT id INTO @judge_gabriel FROM users WHERE email = 'gabriel.cruz.judge@example.com' LIMIT 1;

-- Remove only the test pageants owned by this organizer so the seed can be re-run cleanly.
DELETE js FROM judge_scores js
INNER JOIN pageants p ON p.id = js.pageant_id
WHERE p.organizer_id = @organizer_id
  AND p.title IN ('Festival Queen 2026', 'Campus Ambassador 2026', 'Barangay Eco Queen 2026');

DELETE rr FROM round_results rr
INNER JOIN pageants p ON p.id = rr.pageant_id
WHERE p.organizer_id = @organizer_id
  AND p.title IN ('Festival Queen 2026', 'Campus Ambassador 2026', 'Barangay Eco Queen 2026');

DELETE fr FROM final_results fr
INNER JOIN pageants p ON p.id = fr.pageant_id
WHERE p.organizer_id = @organizer_id
  AND p.title IN ('Festival Queen 2026', 'Campus Ambassador 2026', 'Barangay Eco Queen 2026');

DELETE ps FROM pageant_status ps
INNER JOIN pageants p ON p.id = ps.pageant_id
WHERE p.organizer_id = @organizer_id
  AND p.title IN ('Festival Queen 2026', 'Campus Ambassador 2026', 'Barangay Eco Queen 2026');

DELETE ja FROM judge_assignments ja
INNER JOIN pageants p ON p.id = ja.pageant_id
WHERE p.organizer_id = @organizer_id
  AND p.title IN ('Festival Queen 2026', 'Campus Ambassador 2026', 'Barangay Eco Queen 2026');

DELETE c FROM contestants c
INNER JOIN pageants p ON p.id = c.pageant_id
WHERE p.organizer_id = @organizer_id
  AND p.title IN ('Festival Queen 2026', 'Campus Ambassador 2026', 'Barangay Eco Queen 2026');

DELETE r FROM rounds r
INNER JOIN pageants p ON p.id = r.pageant_id
WHERE p.organizer_id = @organizer_id
  AND p.title IN ('Festival Queen 2026', 'Campus Ambassador 2026', 'Barangay Eco Queen 2026');

DELETE FROM pageants
WHERE organizer_id = @organizer_id
  AND title IN ('Festival Queen 2026', 'Campus Ambassador 2026', 'Barangay Eco Queen 2026');

INSERT INTO pageants (title, event_date, event_time, location, description, organizer_id, results_published, archived, qualified_count)
VALUES
  ('Festival Queen 2026', '2026-05-18', '18:00:00', 'City Cultural Center', 'A community pageant celebrating confidence, culture, talent, and public service.', @organizer_id, 0, 0, 5),
  ('Campus Ambassador 2026', '2026-06-08', '14:00:00', 'University Grand Auditorium', 'A school-based search for student ambassadors with leadership and advocacy.', @organizer_id, 0, 0, 4),
  ('Barangay Eco Queen 2026', '2026-07-12', '17:30:00', 'Barangay Covered Court', 'A local pageant highlighting environmental awareness and community involvement.', @organizer_id, 0, 0, 5);

SELECT id INTO @pageant_festival FROM pageants WHERE organizer_id = @organizer_id AND title = 'Festival Queen 2026' LIMIT 1;
SELECT id INTO @pageant_campus FROM pageants WHERE organizer_id = @organizer_id AND title = 'Campus Ambassador 2026' LIMIT 1;
SELECT id INTO @pageant_eco FROM pageants WHERE organizer_id = @organizer_id AND title = 'Barangay Eco Queen 2026' LIMIT 1;

INSERT INTO pageant_status (pageant_id, status, current_round_id)
VALUES
  (@pageant_festival, 'setup', NULL),
  (@pageant_campus, 'setup', NULL),
  (@pageant_eco, 'setup', NULL);

INSERT INTO judge_assignments (judge_id, pageant_id)
VALUES
  (@judge_alyssa, @pageant_festival),
  (@judge_marco, @pageant_festival),
  (@judge_bianca, @pageant_festival),
  (@judge_gabriel, @pageant_festival),
  (@judge_alyssa, @pageant_campus),
  (@judge_marco, @pageant_campus),
  (@judge_bianca, @pageant_campus),
  (@judge_alyssa, @pageant_eco),
  (@judge_marco, @pageant_eco),
  (@judge_bianca, @pageant_eco),
  (@judge_gabriel, @pageant_eco);

INSERT INTO contestants (pageant_id, contestant_number, full_name, nickname, age, representing, hometown, talent, advocacy, biography)
VALUES
  (@pageant_festival, 1, 'Mikaela Torres', 'Mika', 21, 'District 1', 'San Isidro', 'Contemporary Dance', 'Youth literacy programs', 'Mikaela is a student volunteer who organizes weekend reading sessions for children.'),
  (@pageant_festival, 2, 'Sofia Ramirez', 'Sofia', 22, 'District 2', 'Santa Maria', 'Vocal Performance', 'Mental health awareness', 'Sofia uses music and campus talks to encourage open conversations about wellness.'),
  (@pageant_festival, 3, 'Andrea Lim', 'Andie', 20, 'District 3', 'Poblacion', 'Spoken Word Poetry', 'Women in leadership', 'Andrea mentors young girls in public speaking and community participation.'),
  (@pageant_festival, 4, 'Nicole Bautista', 'Coleen', 23, 'District 4', 'Maligaya', 'Folk Dance', 'Heritage preservation', 'Nicole promotes local cultural dances through youth workshops.'),
  (@pageant_festival, 5, 'Jasmine Cruz', 'Jas', 19, 'District 5', 'Bagong Silang', 'Guitar and Songwriting', 'Clean water access', 'Jasmine supports donation drives for water filters in remote communities.'),
  (@pageant_festival, 6, 'Patricia Gomez', 'Pat', 24, 'District 6', 'Mabini', 'Monologue Acting', 'Anti-bullying campaigns', 'Patricia works with student leaders to build safer school environments.'),
  (@pageant_festival, 7, 'Rhea Santos', 'Rhea', 21, 'District 7', 'Riverside', 'Jazz Dance', 'Community fitness', 'Rhea leads free weekend movement classes for families in her neighborhood.'),

  (@pageant_campus, 1, 'Lara Villanueva', 'Lara', 20, 'College of Education', 'Iloilo City', 'Storytelling', 'Accessible education', 'Lara advocates for tutorial programs for first-generation students.'),
  (@pageant_campus, 2, 'Erika Navarro', 'Eri', 21, 'College of Nursing', 'Bacolod City', 'Classical Singing', 'Public health literacy', 'Erika creates simple health guides for campus and community outreach.'),
  (@pageant_campus, 3, 'Camille Reyes', 'Cam', 19, 'College of Engineering', 'Cebu City', 'Violin', 'Women in STEM', 'Camille encourages high school learners to explore science and engineering.'),
  (@pageant_campus, 4, 'Dianne Mercado', 'Dianne', 22, 'College of Business', 'Davao City', 'Modern Dance', 'Student entrepreneurship', 'Dianne helps student sellers learn budgeting and ethical marketing.'),
  (@pageant_campus, 5, 'Angelica Flores', 'Angel', 20, 'College of Arts', 'Quezon City', 'Painting Demonstration', 'Creative mental wellness', 'Angelica uses art sessions as a safe space for student expression.'),
  (@pageant_campus, 6, 'Trisha Aquino', 'Trish', 23, 'College of IT', 'Makati City', 'Digital Poster Design', 'Digital safety', 'Trisha leads peer talks about online privacy and responsible social media use.'),

  (@pageant_eco, 1, 'Maureen Delgado', 'Mau', 22, 'Zone 1', 'Greenfield', 'Environmental Rap', 'Plastic-free markets', 'Maureen coordinates with vendors to reduce single-use plastic packaging.'),
  (@pageant_eco, 2, 'Kiara Mendoza', 'Kia', 20, 'Zone 2', 'Hilltop', 'Ethnic Dance', 'Tree growing projects', 'Kiara organizes seedling care teams for long-term barangay greening.'),
  (@pageant_eco, 3, 'Faith Soriano', 'Faith', 21, 'Zone 3', 'Lakeside', 'Acoustic Singing', 'Lake cleanup drives', 'Faith mobilizes youth groups for monthly waterway cleanup activities.'),
  (@pageant_eco, 4, 'Bea Castillo', 'Bea', 19, 'Zone 4', 'Eastwood', 'Declamation', 'Waste segregation', 'Bea teaches households practical sorting habits through community demos.'),
  (@pageant_eco, 5, 'Hannah Dela Cruz', 'Hannah', 23, 'Zone 5', 'West Park', 'Ballroom Dance', 'Urban gardening', 'Hannah helps families build container gardens in small spaces.'),
  (@pageant_eco, 6, 'Alexa Fernandez', 'Lex', 24, 'Zone 6', 'Northview', 'Theater Skit', 'Disaster preparedness', 'Alexa volunteers with local preparedness and evacuation training programs.'),
  (@pageant_eco, 7, 'Christine Yap', 'Tin', 20, 'Zone 7', 'South Bay', 'Kundiman Singing', 'Energy conservation', 'Christine promotes simple household practices to reduce electricity waste.');

INSERT INTO rounds (pageant_id, name, round_order, has_award, award_name, qualified_count)
VALUES
  (@pageant_festival, 'Production Number', 1, 0, NULL, 5),
  (@pageant_festival, 'Talent and Advocacy', 2, 1, 'Best in Talent', 3),
  (@pageant_festival, 'Final Question', 3, 0, NULL, NULL),
  (@pageant_campus, 'Introduction and Uniform', 1, 0, NULL, 4),
  (@pageant_campus, 'Advocacy Pitch', 2, 1, 'Best Advocacy Pitch', NULL),
  (@pageant_eco, 'Eco Wear', 1, 1, 'Best in Eco Wear', 5),
  (@pageant_eco, 'Talent and Platform', 2, 0, NULL, 3),
  (@pageant_eco, 'Final Environmental Question', 3, 0, NULL, NULL);

SELECT id INTO @festival_r1 FROM rounds WHERE pageant_id = @pageant_festival AND round_order = 1 LIMIT 1;
SELECT id INTO @festival_r2 FROM rounds WHERE pageant_id = @pageant_festival AND round_order = 2 LIMIT 1;
SELECT id INTO @festival_r3 FROM rounds WHERE pageant_id = @pageant_festival AND round_order = 3 LIMIT 1;
SELECT id INTO @campus_r1 FROM rounds WHERE pageant_id = @pageant_campus AND round_order = 1 LIMIT 1;
SELECT id INTO @campus_r2 FROM rounds WHERE pageant_id = @pageant_campus AND round_order = 2 LIMIT 1;
SELECT id INTO @eco_r1 FROM rounds WHERE pageant_id = @pageant_eco AND round_order = 1 LIMIT 1;
SELECT id INTO @eco_r2 FROM rounds WHERE pageant_id = @pageant_eco AND round_order = 2 LIMIT 1;
SELECT id INTO @eco_r3 FROM rounds WHERE pageant_id = @pageant_eco AND round_order = 3 LIMIT 1;

INSERT INTO criteria (round_id, criteria_name, percentage)
VALUES
  (@festival_r1, 'Stage Presence', 35.00),
  (@festival_r1, 'Choreography and Coordination', 35.00),
  (@festival_r1, 'Confidence and Energy', 30.00),
  (@festival_r2, 'Talent Execution', 40.00),
  (@festival_r2, 'Originality', 25.00),
  (@festival_r2, 'Advocacy Relevance', 25.00),
  (@festival_r2, 'Audience Impact', 10.00),
  (@festival_r3, 'Content of Answer', 45.00),
  (@festival_r3, 'Confidence and Delivery', 35.00),
  (@festival_r3, 'Clarity and Composure', 20.00),

  (@campus_r1, 'Poise and Projection', 30.00),
  (@campus_r1, 'Uniform Presentation', 25.00),
  (@campus_r1, 'Communication Skills', 25.00),
  (@campus_r1, 'Overall Impression', 20.00),
  (@campus_r2, 'Advocacy Substance', 40.00),
  (@campus_r2, 'Feasibility of Project', 25.00),
  (@campus_r2, 'Public Speaking', 25.00),
  (@campus_r2, 'Time Management', 10.00),

  (@eco_r1, 'Eco Wear Creativity', 35.00),
  (@eco_r1, 'Use of Recycled Materials', 30.00),
  (@eco_r1, 'Runway Presentation', 25.00),
  (@eco_r1, 'Environmental Message', 10.00),
  (@eco_r2, 'Talent Performance', 35.00),
  (@eco_r2, 'Environmental Platform', 35.00),
  (@eco_r2, 'Confidence', 20.00),
  (@eco_r2, 'Audience Connection', 10.00),
  (@eco_r3, 'Answer Quality', 45.00),
  (@eco_r3, 'Environmental Understanding', 30.00),
  (@eco_r3, 'Delivery and Composure', 25.00);

COMMIT;
