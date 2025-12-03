# SUU Forms PHP/SQL Flow

## What changed
- Page 3 now posts to `AttendingSUUPage4.php`, which inserts the Page 3 answers into `student_page3_submissions` (linked by `p2id`).
- Page 4 reads its labels from `user_inputs_for_all_pages`, shows defaults from the latest Page 4 row, and lists all saved Page 4 submissions (with text_for_display and hashed secret code).
- Student info pulls every page in the chain (Page 1–4), attempts to recover missing IDs, and reports the values plus the GET URL/query for screenshots.

## How to use the pages
1) Submit Page 1 (`AttendingSUU.php`).  
2) Page 2 (`AttendingSUUMoreInfo.php`) saves to `student_page2_submissions`.  
3) Page 3 (`AttendingSUUEvenMore.php`) now forwards to Page 4 with `p1id`/`p2id` hidden fields.  
4) Page 4 inserts Page 3 rows when it loads, then you submit Page 4 to see everything in `AttendingSUUStudentInfo.php`.  
5) On Page 4 you will see the “Saved Page 4 Entries” box update after multiple inserts—use this for the required screenshot.

## Database setup in phpMyAdmin
- Host: `127.0.0.1`, Port: `53308`, DB: `testdb`, User: `suu_user`, Pass: `Suu!2025` (matches `db.php`).
- Run these DDL statements:
```sql
CREATE DATABASE IF NOT EXISTS testdb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'suu_user'@'localhost' IDENTIFIED BY 'Suu!2025';
GRANT ALL ON testdb.* TO 'suu_user'@'localhost';
USE testdb;

CREATE TABLE IF NOT EXISTS user_inputs_for_all_pages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  page TINYINT NOT NULL,
  variable_name VARCHAR(80) NOT NULL,
  text_for_display VARCHAR(255) NOT NULL,
  html_input_selector VARCHAR(30) NOT NULL,
  page_order SMALLINT NOT NULL
);

CREATE TABLE IF NOT EXISTS info_for_select_and_radio_input (
  id INT AUTO_INCREMENT PRIMARY KEY,
  selector VARCHAR(80) NOT NULL,
  `option` VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS student_page1_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(80),
  last_name VARCHAR(80),
  move_in_date DATE,
  major VARCHAR(120),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS student_page2_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_page1_id INT NOT NULL,
  completed_registration TINYINT(1) DEFAULT 0,
  found_dorm_room TINYINT(1) DEFAULT 0,
  found_cafeteria TINYINT(1) DEFAULT 0,
  made_a_friend TINYINT(1) DEFAULT 0,
  paid_tuition TINYINT(1) DEFAULT 0,
  degree_selected VARCHAR(255),
  hogwarts_house VARCHAR(120),
  favorite_hp_character VARCHAR(120),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (student_page1_id)
);

CREATE TABLE IF NOT EXISTS student_page3_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_page2_id INT NOT NULL,
  birthday_as_week_year VARCHAR(10),
  color_enjoyed CHAR(7),
  favorite_day_this_month INT,
  school_email VARCHAR(255),
  personal_email VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (student_page2_id)
);

CREATE TABLE IF NOT EXISTS student_page4_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_page3_id INT NOT NULL,
  secret_code VARCHAR(255),
  secret_code_verification VARCHAR(255),
  suu_website_rating TINYINT,
  prefered_time_to_meet_advisor TIME,
  favorite_webpage VARCHAR(255),
  favorite_week_of_year VARCHAR(10),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (student_page3_id)
);
```

- Seed your metadata so labels come from SQL:
```sql
INSERT INTO user_inputs_for_all_pages (page, variable_name, text_for_display, html_input_selector, page_order) VALUES
 (2,'completed_registration','Completed registration','checkbox',1),
 (2,'found_dorm_room','Found Dorm room','checkbox',2),
 (2,'found_cafeteria','Found cafeteria','checkbox',3),
 (2,'made_a_friend','Made a friend','checkbox',4),
 (2,'paid_tuition','Paid tuition','checkbox',5),
 (2,'degree_selected','Degree Selected:','radio',6),
 (2,'hogwarts_house','Hogwarts House','select',7),
 (2,'favorite_harry_potter_character','Favorite Harry Potter Character:','radio',8),
 (3,'birthday_as_week_year','Birthday (month/year):','month',1),
 (3,'color_enjoyed','Select a color you enjoy:','color',2),
 (3,'favorite_day_this_month','What day was your favorite this month?','number',3),
 (3,'school_email','Enter your school email (.edu):','email',4),
 (3,'personal_email','Enter your personal email (not .edu):','email',5),
 (4,'secret_code','Secret Code:','password',1),
 (4,'secret_code_verification','Verify Secret Code:','password',2),
 (4,'suu_website_rating','Website Rating:','range',3),
 (4,'prefered_time_to_meet_advisor','Time to meet an advisor:','time',4),
 (4,'favorite_webpage','Favorite Webpage:','url',5),
 (4,'favorite_week_of_year','Favorite week of the year:','week',6);

INSERT INTO info_for_select_and_radio_input (selector, `option`) VALUES
 ('major','Computer Science'),('major','Cybersecurity'),('major','Software Engineering'),
 ('degree_selected','BS in Computer Science'),('degree_selected','BS in Cybersecurity'),
 ('degree_selected','Computer Science Certificate'),('degree_selected','Cybersecurity Masters'),
 ('degree_selected','My degree is not listed'),
 ('hogwarts_house','Gryffindor'),('hogwarts_house','Hufflepuff'),('hogwarts_house','Ravenclaw'),('hogwarts_house','Slytherin'),
 ('favorite_harry_potter_character','Harry'),('favorite_harry_potter_character','Hermione'),
 ('favorite_harry_potter_character','Ron'),('favorite_harry_potter_character','Luna'),
 ('favorite_harry_potter_character','Snape');
```

## Screenshots to capture
- Page 4 after several submissions so the “Saved Page 4 Entries” section shows multiple rows.
- The GET request URL/query (use the textareas on Page 4 or Student Info).
- W3C validation: paste a page’s HTML into https://validator.w3.org/#validate_by_input, run “Check”, and screenshot the “Document checking completed. No errors or warnings to show.” line.

## Quick testing checklist
- Submit Page 1 → Page 2 → Page 3 → Page 4; verify the saved entries box updates.
- From Page 4 submit to `AttendingSUUStudentInfo.php` and confirm all values (Pages 1–4) appear with the correct IDs.
- If metadata changes, re-run the seed inserts so labels match what’s displayed.
