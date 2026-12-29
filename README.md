QuizCraft – Online Quiz & Learning Management System
QuizCraft is a web-based platform for creating quizzes, conducting online exams, managing students and teachers, and supporting students with learning tools.
This README explains the project in simple language so that another developer (or you after several months) can understand what the project does, how to run it, and where to find its main features.
---
1. What does QuizCraft do?
QuizCraft has three main user roles:
Role	What they can do
Super Admin	Manage the institution, teachers, students, classes, quizzes, reports and platform settings.
Teacher	Manage assigned classes, create quizzes, add questions, review results and support students.
Student	Take available quizzes, view results, use learning tools and participate in activities.
The project also includes a shared Learning Workspace that provides learning and classroom-related tools.
2. Main Features
Account and user management
Separate login areas for students, teachers and Super Admin.
Student registration and approval workflow.
Teacher/faculty approval.
Profile and account management.
Optional Google sign-in and email OTP login.
Role-based permissions.
Quiz and examination
Teachers and administrators can create and manage quizzes.
Add questions to quizzes using the question bank.
Set quiz duration, passing percentage and availability period.
Target quizzes to the appropriate class.
Students can attempt published quizzes.
Answers are saved while the student is taking the quiz.
The server checks and calculates submitted answers.
Teachers can manage results and decide when answers or solutions are available.
Exam security
Depending on the quiz settings, the system can:
Display one question at a time.
Shuffle questions and answer options.
Show a student/attempt watermark and exam policy notice.
Record tab switching and window-focus events.
Use optional webcam and screen-sharing features.
Save exam security events and screenshots for authorized review.
Note: Webcam and screen-sharing features need browser permission and a secure HTTPS connection in production. They can be tested on localhost.
AI learning tools
When Gemini API settings are configured, the project can provide:
AI Study Tutor.
AI-generated quiz questions.
Question explanations.
AI-generated cosmetic items.
Some AI features require an API key. The basic quiz system does not require AI to be configured.
Learning Workspace
The workspace includes tools for:
Study plans and reminders.
Learning resources.
Student doubts and teacher support.
Live classroom rooms.
Result review requests.
Student learning portfolios and reports.
Account security.
Question quality tools for staff.
Competitions and student engagement
Student-versus-student quiz battles.
Quiz tournaments.
Leaderboards.
XP, levels, streaks and achievements.
Cosmetic shop and student inventory.
Coin/payment request features.
Results and certificates
Quiz results and performance reports.
Student performance and weak-topic reports.
PDF reports.
Certificates with QR-based verification.
Announcements, notifications and feedback.
---
3. Technologies Used
Part	Technology
Backend	PHP 8.1 or later
Database	MySQL / MariaDB
Database connection	PHP MySQLi
Frontend	HTML, CSS, JavaScript
UI	Bootstrap / Bootstrap Icons and custom CSS
Local server	XAMPP (Apache + MySQL)
Optional AI	Google Gemini API
Optional sign-in	Google OAuth
Optional email	SMTP, Gmail relay or Brevo
The project does not require Composer or a Node.js build process for its normal setup.
4. Project Folder Structure
Use this section as a map when you return to the code.
```text
quizcraft-final/
│
├── admin/             # Legacy admin routes
├── superadmin/        # Super Admin pages
├── teacher/           # Teacher pages
├── student/           # Student dashboard and pages
├── learning/          # Shared Learning Workspace
│   └── views/         # Individual workspace screens
│
├── api/               # JSON API endpoints
├── ajax/              # Background requests used by the quiz
├── certificate/       # Public certificate verification
│
├── assets/
│   ├── css/           # Stylesheets and responsive styles
│   ├── js/            # JavaScript functionality
│   └── images/        # Project images (if present)
│
├── config/            # Application and database configuration
├── includes/          # Shared PHP functions and security helpers
├── database/          # SQL database file
├── storage/           # Logs and private generated files
├── uploads/           # User-uploaded files
│
├── .env               # Local configuration – do not upload
├── .env.infinityfree.example
├── .htaccess          # Apache rules
└── README.md          # Project documentation
```
Where should I look in the code?
If you want to understand or change…	Start here
Database connection	`config/db.php`
Application configuration	`config/app.php`
Login and session handling	`includes/auth.php`
Permission checks	`includes/permissions.php`
Quiz access rules	`includes/quiz_access.php`
Quiz security settings	`includes/exam_security.php`
Quiz autosave	`ajax/save_answers.php`
Exam event logging	`ajax/log_exam_event.php`
Main styles	`assets/css/`
Frontend JavaScript	`assets/js/`
Super Admin features	`superadmin/`
Teacher features	`teacher/`
Student features	`student/`
Learning Workspace	`learning/`
---
5. How the Project Works
A simplified view of how a page request is handled:
```text
User opens a page
       |
       v
PHP page loads
       |
       v
Authentication checks the session
       |
       v
Role and permission checks
       |
       v
Shared PHP functions run
       |
       v
Database is read or updated
       |
       v
Page is displayed to the user
```
Important parts
`config/` contains application and database configuration.
`includes/` contains shared code used by multiple pages, such as authentication, permissions, quiz rules and notifications.
Role folders contain the pages for each type of user.
`api/` and `ajax/` handle requests made in the background by JavaScript.
`assets/` contains the CSS and JavaScript used by the website.
`storage/` is used for runtime files such as logs and private reports.
---
6. How to Run the Project on Your Computer
The easiest way to run QuizCraft locally is with XAMPP.
Requirements
Windows, macOS or Linux.
XAMPP with Apache and MySQL.
PHP 8.1 or later.
A web browser.
Step 1 – Install and start XAMPP
Install XAMPP.
Open XAMPP Control Panel.
Start Apache.
Start MySQL.
Step 2 – Put the project in the web folder
Extract or clone the project into:
```text
C:\xampp\htdocs\quizcraft-final
```
Your project should be accessible from:
```text
http://localhost/quizcraft-final/
```
If you use a different folder name, use that name in the URL and in `QC_BASE_URL`.
Step 3 – Create the database
Open `http://localhost/phpmyadmin/`.
Click New.
Create a database named:
```text
quiz_db
```
Select the new database.
Open the Import tab.
Select the SQL file in the project's `database/` folder.
Click Import or Go and wait for the import to finish.
The SQL file included with this project is named `quiz_db (18).sql`. If you rename it, select the new filename during import.
Step 4 – Configure the environment
In the project root, copy `.env.infinityfree.example`.
Rename the copy to `.env`.
Open `.env` in a text editor.
Set the local database details.
Example for a standard XAMPP installation:
```env
QC_DB_HOST=localhost
QC_DB_PORT=3306
QC_DB_NAME=quiz_db
QC_DB_USER=root
QC_DB_PASS=

QC_BASE_URL=http://localhost/quizcraft-final
QC_TIMEZONE=Asia/Kolkata
QC_ENV=development
QC_PRIVATE_PATH=

QC_LOGIN_OTP=0
```
If your MySQL root account has a password, enter it as `QC_DB_PASS`.
Keep `.env` private. Do not commit it to GitHub.
Step 5 – Open QuizCraft
Open this address in your browser:
```text
http://localhost/quizcraft-final/
```
You should now reach the application.
Step 6 – Initial setup
For a new/empty database, the Super Admin should configure the institution before normal use:
Add the college or institution.
Add departments.
Set up academic sessions and semesters.
Add subjects.
Create classes or sections.
Approve teacher accounts.
Assign teachers to the appropriate classes and subjects.
Review student registration requests.
The exact first login credentials are not documented here. Use the credentials supplied with your project or the account setup process; do not assume a default username or password.
---
7. How to Use Each Portal
Super Admin
Login page:
```text
http://localhost/quizcraft-final/login.php?portal=superadmin
```
The Super Admin manages the overall platform, including:
Colleges, departments, subjects and classes.
Academic sessions and semesters.
Teacher assignments and approvals.
Student accounts and registration approvals.
Quizzes and question banks.
Tournaments and battles.
Results, reports and certificates.
Payments, announcements and platform settings.
Security events and audit logs.
Main code folder: `superadmin/`
Teacher
Login page:
```text
http://localhost/quizcraft-final/login.php?portal=teacher
```
Teachers can use the features allowed by their assigned permissions, including:
Manage assigned classes and subjects.
Create and edit quizzes.
Add questions.
Use the AI quiz generator when configured.
Review student submissions and results.
View student performance reports.
Handle assigned student registration requests.
Participate in learning and classroom activities.
Main code folder: `teacher/`
Student
Login page:
```text
http://localhost/quizcraft-final/login.php?portal=student
```
Students can use the features available to their accounts, including:
View available quizzes.
Attempt quizzes and submit answers.
View results and reports when released.
Use AI learning tools when configured.
Join quiz battles and tournaments.
View achievements and leaderboards.
Use the learning workspace.
View announcements and notifications.
Access certificates when issued.
Main code folder: `student/` and student-facing PHP pages in the project root.
---
8. Main Quiz Process
This is the normal quiz process from creation to result.
```text
Teacher/Admin creates a quiz
          |
          v
Adds questions to the quiz
          |
          v
Sets class, time and quiz options
          |
          v
Publishes the quiz
          |
          v
Eligible student opens the quiz
          |
          v
Student answers questions
          |
          v
Answers are autosaved
          |
          v
Student submits the quiz
          |
          v
Server checks and grades answers
          |
          v
Result is stored and displayed
```
Important quiz files
File	Purpose
`teacher/quizzes.php`	Teacher quiz management
`teacher/questions.php`	Teacher question bank
`superadmin/admin_quizzes.php`	Admin quiz management
`superadmin/questions.php`	Admin question bank
`quiz.php`	Student quiz attempt page
`submit_quiz.php`	Quiz submission and grading
`result.php`	Result page
`ajax/save_answers.php`	Saves answers during an attempt
`ajax/log_exam_event.php`	Records exam security events
---
9. Database
The project uses MySQL/MariaDB.
The SQL file is stored in:
```text
database/quiz_db (18).sql
```
The database supports these main areas:
User accounts, roles and permissions.
Colleges, departments, classes and academic sessions.
Quizzes, questions, attempts, answers and results.
Exam security events and audit logs.
Learning resources, doubts and live rooms.
AI chat and usage records.
Battles and tournaments.
Achievements, inventory and payment requests.
Certificates, announcements, notifications and feedback.
Use phpMyAdmin to view the tables and records. Do not publish a database dump containing real student details or other private information.
---
10. API and AJAX
These folders contain PHP endpoints used by the frontend.
`api/`
Used for application features that need structured data, such as quiz data, battle status, tournament status and notification counts.
Some important files:
`api/quizzes.php`
`api/battle_status.php`
`api/tournament_match_status.php`
`api/notifications_count.php`
`api/ai_cosmetic.php`
`ajax/`
Used for background actions during a quiz:
`ajax/save_answers.php` – saves answers without reloading the page.
`ajax/log_exam_event.php` – records supported exam events.
`ajax/save_screenshot.php` – handles exam screenshot uploads.
Do not remove or rename these endpoints without checking the JavaScript and PHP pages that call them.
---
11. Optional Services
Some features need external service credentials. The main quiz and account features can be used without configuring every integration.
Service	Used for	Configuration
Google Gemini	AI tutor and AI-generated content	`QC_AI_KEY` and related AI settings
Google OAuth	Google sign-in	Google client ID and secret
Email provider	OTP and email delivery	SMTP, Gmail relay or Brevo settings
UPI	Payment requests	`QC_UPI_PAYMENT_ID`
Keep all API keys, passwords and private URLs in `.env`, not in PHP source code or public documentation.
---
12. Deploying the Project
For InfinityFree/shared hosting, follow the separate guide included in the project:
`INFINITYFREE_DEPLOY_GUIDE.md`
In general, deployment requires:
Create a hosting account and database.
Upload the project files.
Import the SQL database.
Create and configure the server's `.env` file.
Update the base URL and database credentials.
Enable HTTPS.
Test login, quizzes, results and file permissions.
Hosting providers may have different PHP versions, extension support and restrictions. Check that the host supports the requirements in this README before deployment.
---
13. Common Problems
Problem	Things to check
Database connection error	MySQL is running; database name, username and password in `.env` are correct.
Page not found	Project folder name and URL match.
Blank page or HTTP 500	Check `storage/logs/php-error.log` and the Apache error log.
CSS or JavaScript not loading	Check the browser console and `QC_BASE_URL`.
Login or OTP issue	Check account approval, OTP setting and email configuration.
AI feature not working	Check the Gemini API key and AI settings.
Webcam/screen share unavailable	Use localhost or HTTPS and allow browser permissions.
Quiz not visible to a student	Check publication status, class targeting, availability dates and attempt rules.
---
14. Before Uploading to GitHub
Never upload private credentials or real user information.
Create a `.gitignore` file in the project root:
```gitignore
# Private environment configuration
.env
.env.*
!.env.infinityfree.example

# Runtime files
storage/logs/*.log
storage/mail/*
storage/private/audit.key
storage/private/quiz-reports/*
storage/private/quiz-screenshots/*

# User uploads
uploads/avatars/*
uploads/photos/*
```
Before pushing:
Check that `.env` is not staged.
Remove real user uploads and private reports.
Check the SQL file for real student/user records. Replace it with a schema-only or anonymized demo database if needed.
Do not include passwords, API keys, email credentials or private tokens.
Review the files shown by `git status`.
Upload to GitHub
Run these commands from the project folder:
```bash
git init
git add .
git status
git commit -m "Initial QuizCraft project"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/YOUR_REPOSITORY.git
git push -u origin main
```
Replace `YOUR_USERNAME` and `YOUR_REPOSITORY` with your GitHub details.
If a secret has already been pushed, changing `.gitignore` is not enough. Revoke or rotate the exposed credential.
---
15. Quick Reminder for Returning Developers
When you come back to this project after a long time:
Start Apache and MySQL in XAMPP.
Open the project folder in your code editor.
Check `.env` for database and base URL settings.
Open phpMyAdmin and confirm that `quiz_db` exists.
Visit `http://localhost/quizcraft-final/`.
Use the folder map in this README to locate the feature you want to change.
Check both the PHP page and its related files in `includes/`, `api/`, `ajax/` and `assets/` before changing functionality.
Recommended starting points: `config/db.php`, `includes/auth.php`, `teacher/`, `student/`, `superadmin/` and `learning/`.
---
Project Status
This repository contains the QuizCraft PHP application and its supporting database/setup files. Review the configuration and deployment requirements in this README before running it in a new environment.
