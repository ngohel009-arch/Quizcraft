<<<<<<< HEAD
# Quizcraft
=======
# QuizCraft — updated website

This version routes student registration to the assigned class teacher and restricts quizzes to their creator and the exact student class, department and college. Administrators retain oversight.

## XAMPP installation

1. Back up your existing project and export the current database in phpMyAdmin.
2. Extract the package. For your existing setup, copy the contents of `quizcraft-final` into `C:\xampp\htdocs\quizcraft\`; keep your existing `.env` and uploaded files.
3. Start Apache and MySQL.
4. Choose ONE database option below. Do not import multiple full SQL files into the same database.
5. Verify `.env`: database `quizcraft`, host `localhost`, port `3306`, user `root`, and your MySQL password (usually blank in local XAMPP).
6. Open `http://localhost/quizcraft/`. Keep `QC_BASE_URL` in `.env` aligned with the folder name.
7. Sign in as admin at `login.php?portal=superadmin` using your existing account.
8. Import `database/migrate_exam_security.sql` into the `quizcraft` database after the main database import.
9. Assign class teachers and correct incomplete older quiz audiences as described below.

Requirements: PHP 8.1+ with mysqli, mbstring, curl, fileinfo, GD and openssl; MySQL 8 or MariaDB 10.4+. Verify the PHP extensions and database version in your local XAMPP installation before use.

## Database options

| File | Purpose |
|---|---|
| `database/quizcraft.sql` | Recommended restored installation: 61 required tables and records from your supplied SQL. Import into an EMPTY database. |
| `database/quizcraft_schema.sql` | Fresh installation with reference/institution lists but no user accounts or quizzes. Create the first admin using `C:\xampp\php\php.exe tools\create_admin.php`. |
| `database/upgrade_class_access.sql` | One-time, non-destructive upgrade for the exact schema in your supplied `quizcraft (3).sql`. Export a backup first. |

The corrected database uses the same database name, `quizcraft`. To use the restored file, select an empty database in phpMyAdmin; do not import it over existing tables. Alternatively use the one-time upgrade against your supplied schema.

The original SQL has 62 tables. The corrected base installation omits the old unused `exam_security_events` table and `peer_explanations`; the new `class_teachers` table brings the base total to 61. The examination-security migration creates a separate `quiz_exam_security_events` table for attempt-linked browser activity, bringing the migrated base total to 62. Legacy upgrade installations can retain their old `exam_security_events` table and history without a name collision. Login/session, learning, competitions, certificates, rewards and payment tables remain because the corresponding features use them.

The class-access upgrade preserves the two old tables and their history, so it has 63 tables before examination-security migration; the additional `quiz_exam_security_events` table brings that upgrade path to 64. It does not destructively delete old records. The original upload remains the source for historical rows in omitted tables. Do not apply obsolete table-reduction scripts from earlier versions: `user_sessions` is required for login.

## First admin setup — required

1. Confirm college and department records.
2. Approve teachers in Pending Faculty. Ensure each teacher has the correct college and department in User Directory.
3. Open Classes & Sections and create the actual class/section labels, for example `Sem 5 - A`.
4. Under **Class teacher assignments**, select the class and its teacher. The teacher's college and department determine the enrollment queue.
5. There is one class teacher per college + department + class. Assigning another teacher replaces that mapping and routes pending requests to the newly assigned teacher.

Students select college, department and class when registering. Only classes with an approved, active class teacher are selectable. The assigned teacher receives an in-app notification and sees the request in Pending Approvals. Other teachers cannot list or approve the request, including by changing its ID. Admin can oversee and review requests.

Approval preserves the student's chosen password, requested class, college, department and profile, and requires a unique enrollment number. Students use the same registered password after approval. New Google users also complete the class/department form before approval.

## Correct incomplete older data — required

The uploaded database has 10 quizzes: seven have no class, two use `All`, and one has `Sem 1`. One quiz has no creator. One student account has no class. The intended class cannot safely be guessed.

- Admin → **Quiz Audiences**: select the correct creator and target class for each older quiz. The creator defines the college/department. Saving the audience makes the quiz a draft; review it and publish from All Quizzes. Recorded scores remain intact. Changes are blocked during an active attempt.
- Admin → **User Directory**: set the missing student class.
- Admin → **Pending Students**: assign a missing class to an incomplete older request and route it to its teacher.

Incomplete quiz audiences remain private until corrected. Missing college/department values are restored from a known teacher owner only. No class-teacher mapping is guessed.

## Teacher and student workflow

1. Teacher → My Quizzes → Create. Select the exact target class; college and department come from the teacher account.
2. Choose optional start/end times in India time. Scheduling does not override the class/section.
3. New quizzes are drafts. Use **Add questions** to open the Question Bank and add questions.
4. **Preview quiz** shows only the creator/admin preview and does not create a student attempt.
5. Publish from My Quizzes after questions and audience are complete.
6. Only the creator can access the quiz, questions and submissions. Same-department and other-department teachers are excluded. Admin retains oversight.
7. Only students in the exact class + department + college can access it; schedule and attempt limits are enforced on the server.
8. Answers are saved, graded and finalized server-side. Teachers release solutions when appropriate.

Battles use explicitly released, unscheduled practice quizzes so they cannot bypass a scheduled assessment. Bookmarks and learning routes also enforce quiz access and answer-release rules.

## Email, OTP and integrations

Your existing `.env` configuration is retained in this private package. Keep this file private. Existing passwords remain unchanged; use Forgot Password if you do not remember one.

Real login/reset OTP delivery requires valid SMTP credentials. Use `QC_MAIL_MODE=smtp` and your actual email configuration. No real email was sent during testing.

For local testing only, set `QC_ENV=development` and `QC_MAIL_MODE=log`. OTP emails are written to `storage/mail/`; open the newest file locally to read the code. They are not emailed or shown on the login screen.

AI generation and Google login need valid provider credentials. These external integrations were not live-tested. Core registration, teacher approval, manual quizzes and grading do not require AI.

Bootstrap, its JavaScript and Bootstrap Icons are bundled locally. Optional online web fonts and Font Awesome may require internet; core layout and navigation work with local assets.

## Mobile access and troubleshooting

Use the same Wi-Fi as the XAMPP laptop and set `QC_BASE_URL` to its reachable local IP if opening from a phone. `localhost` on a phone means the phone, not your laptop. Allow Apache through the laptop firewall for your private network.

If classes are missing during registration, assign a class teacher. If a quiz is missing, check creator, target class/department/college, publication status and time window. If an existing device lock prevents login, use Admin → User Directory → Reset device. Restored SQL clears stale device tokens.

Database error references are recorded in `storage/logs/php-error.log`. Check `.env` and confirm the intended SQL file was imported. See VERIFICATION.md for the checks and limitations.


## Examination security

The existing quiz attempt engine now supports per-quiz one-question display, persistent per-attempt question randomization, answer-option shuffling, browser tab/focus event logging, a visible attempt watermark and an examination policy notice. Teacher and Super Admin quiz forms contain the new settings; the **Exam Security Events** page provides authorized event review. Apply `database/migrate_exam_security.sql` after the main database import. Read [EXAM_SECURITY.md](EXAM_SECURITY.md) for the full installation, changed-file list, testing checklist and browser limitations.
>>>>>>> e67b48a (final commit)
