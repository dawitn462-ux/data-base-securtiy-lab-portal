UNIVERSITY SECURITY PORTAL — FULL UPDATED XAMPP PACKAGE

THIS PACKAGE IS FOR LOCAL EDUCATIONAL TESTING.
The three labs are safe simulations:
- SQL Injection checks a submitted training string only. It does not execute SQL.
- Cryptographic Failures is a secure password-storage knowledge exercise.
- IDOR demonstrates why client-supplied IDs must not be trusted. It does not fetch another user's data.
Do not expose this starter application to the public internet without a professional security review.

FILES INCLUDED:
- Original portal pages and supplied assets/campus.jpg and assets/style.css
- RBAC: roles, permissions, role_permissions
- ABAC attributes: user_attributes (department and clearance)
- Access policy definitions: access_policies
- Audit records: audit_logs
- Separate labs: labs.php, lab_sqli.php, lab_crypto.php, lab_idor.php
- Admin role/attribute management: admin_users.php

UPGRADE AN EXISTING DATABASE (RECOMMENDED FOR YOUR CURRENT SITE):
1. BACK UP FIRST in phpMyAdmin:
   select university_security > Export > Quick > SQL > Go.
2. Extract this ZIP.
3. Copy all extracted files and folders into:
   C:\xampp\htdocs\university_security_portal\
   Allow replacement of the PHP files and assets/style.css.
   Do not delete your database.
4. Open http://localhost/phpmyadmin
5. Click the existing university_security database in the left sidebar.
6. Click Import.
7. Choose upgrade_existing.sql from the extracted project.
8. Click Go. Wait for the success message.
9. Open config.php in the project folder.
   Default local XAMPP settings are DB_HOST=127.0.0.1, DB_NAME=university_security,
   DB_USER=root, DB_PASS=''. Change DB_PASS if your MySQL root has a password.
10. In XAMPP Control Panel, start Apache and MySQL.
11. Open http://localhost/university_security_portal/

IMPORTANT:
- Do NOT import install.sql into your existing database; use upgrade_existing.sql.
- Do NOT delete or recreate users. The migration preserves existing accounts and gives them default department Unassigned and clearance level 1.
- Existing student, lecturer and admin roles remain. security_analyst is added as a supported role.
- Public registration creates student accounts only.
- An existing administrator receives user role management permission after migration.
- If no admin account exists, first confirm a trusted account and then use phpMyAdmin SQL to assign its role:
  UPDATE users SET role='admin' WHERE user_id=YOUR_TRUSTED_USER_ID;
  Do not make an untrusted account an administrator. Sign out and sign in again after a role change.

TEST:
1. Sign in with an existing user.
2. Open Lab Room from the homepage. If signed out, sign in or create an account; the portal then returns you to the Lab Room.
3. Complete each lab separately.
4. Verify records in phpMyAdmin > university_security > lab_completions.
5. Sign in as admin to access User Access Management.
6. Verify audit records in audit_logs.

LIMITATIONS:
- This is a local starter learning platform, not a production university identity system.
- The ABAC helper currently enforces active-account, department, clearance and optional ownership checks when called. The demo lab routes use active-account and minimum-clearance checks.
- Full course, student-record and support administration modules are not included.
- Splunk is not connected in this package.
- Before deployment, use a least-privilege database account, HTTPS, secrets outside web root, email verification, password reset, rate limiting, backups, and independent security testing.


ROLE DASHBOARDS + GRADEBOOK UPGRADE:
1. Back up university_security in phpMyAdmin (Export > Quick > SQL).
2. Replace the project files in C:\xampp\htdocs\university_security_portal\ with this package.
3. In phpMyAdmin select university_security > Import > upgrade_roles_grades.sql > Go.
4. Sign in as admin and open Manage users and access.
5. Give lecturer a real department and clearance level 2 or higher. Give the student accounts the same department.
6. Give Security Analyst clearance level 2 or higher.
7. Sign out and sign in again after role changes.
8. My Portal routes roles to admin_dashboard.php, lecturer_dashboard.php, student_dashboard.php or analyst_dashboard.php.
9. Lecturer adds/edits grades for students in their department. Student sees only own grades. Analyst reads audit logs only.
10. The first two existing student accounts receive sample SEC101 grades 85 and 92 if absent. No fake user accounts or passwords are created.
11. Each successfully completed lab adds a separate 100% practical grade to that student's record.

RBAC: Admin manages system; Lecturer manages grades; Student views own grades; Analyst views security logs.
ABAC: Lecturer needs clearance >=2 and assigned department; can manage only students in that department. Analyst needs clearance >=2. Student grade queries are scoped to the authenticated user ID.


DATABASE SECURITY CHALLENGE PACK (10 CHALLENGES):
1. Back up university_security first.
2. In phpMyAdmin select university_security > Import > choose database_labs.sql > Go.
3. Sign in with a role that has labs.practice (student, lecturer, analyst or admin).
4. Open Lab Room > Database Security Challenge Room.
5. Each challenge has a short hint, independent page state and solve notification.
6. Solved challenges add a 10-point practical record to the signed-in student's grade list.
7. The database_lab_progress table tracks per-user challenge completion.

The challenge database uses seeded training-only rows in training_accounts, training_documents,
training_assets, training_payments and training_secrets. These are dummy exercise records,
not actual student, payment or credential data. The app does not execute arbitrary SQL submitted
by a learner; answer validation is scoped to the challenge and only queries allowlisted training data.
Do not point the training exercises at real production data.
