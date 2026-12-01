University Database Security Lab Portal

An educational web-based platform for learning and practicing database security, access control, and common database vulnerabilities.

Built with PHP, MySQL, HTML, CSS, and JavaScript. The platform provides role-based dashboards, attribute-based access control, practical security labs, and database security challenges.

Purpose: Cybersecurity education and authorized security testing.

---

Features

1. User Authentication and Access Control

- Secure user authentication.
- Role-Based Access Control (RBAC).
- Attribute-Based Access Control (ABAC).
- Department-based access restrictions.
- Clearance-level authorization.
- User and permission management.

2. Role-Based Dashboards

Role| Permissions
Admin| Manage users, roles, and system access
Lecturer| Manage grades within assigned departments
Student| View personal grades and complete security labs
Security Analyst| Review security audit logs

3. Database Security Labs

The platform includes practical learning exercises covering:

- SQL Injection
- Cryptographic Failures
- Insecure Direct Object References (IDOR)

These labs use controlled training scenarios rather than executing arbitrary learner-submitted SQL against application databases.

4. Database Security Challenge Room

Includes 10 practical database security challenges using isolated training data.

Topics include:

- Database access control
- SQL Injection concepts
- Data confidentiality
- Authentication weaknesses
- Database authorization
- Secure data handling

Successful completion is recorded in the user's practical progress and grading records.

5. Database Security

- Role and permission management.
- Department-based access restrictions.
- Clearance-level enforcement.
- Audit logging.
- Password hashing.
- User-specific data access.

---

Technology Stack

Technology| Purpose
PHP| Backend development
MySQL| Database management
HTML5| Web structure
CSS3| Interface design
JavaScript| Client-side functionality
XAMPP| Local development environment
phpMyAdmin| Database administration

---

Project Structure

data-base-securtiy-lab-portal/
│
├── Aurel_Gold_Black_SQLi_CTF/
├── Aurel_IDOR_Hard_CTF/
├── assets/
├── nqat_ctf/
│
├── admin_dashboard.php
├── admin_policies.php
├── admin_support.php
├── about.php
│
├── README.md
└── .gitignore

Additional PHP pages and SQL installation and migration scripts are included in the repository.

---

Installation

Requirements

- Windows, Linux, or macOS
- XAMPP
- PHP
- MySQL or MariaDB
- Web browser

Step 1: Clone the Repository

git clone https://github.com/dawitn462-ux/data-base-securtiy-lab-portal.git

Step 2: Move into the Project Directory

For XAMPP on Windows:

C:\xampp\htdocs\

Place the cloned project inside the "htdocs" directory.

Step 3: Start XAMPP

Start:

- Apache
- MySQL

Step 4: Configure the Database

1. Open phpMyAdmin:
   
   http://localhost/phpmyadmin

2. Create or select the database:
   
   "university_security"

3. For a new installation, import the appropriate installation SQL file.

4. For an existing installation, back up your database first and use the provided migration scripts in the documented order.

Important: Do not import "install.sql" into an existing database. Use "upgrade_existing.sql" instead.

Additional upgrades:

- "upgrade_roles_grades.sql" – role dashboards and gradebook.
- "database_labs.sql" – database security challenge data.

Step 5: Configure Database Connection

Configure your local database credentials in "config.php".

Use your own local database settings. Never publish database passwords, API keys, or production credentials.

Step 6: Run the Application

Open:

http://localhost/university_security_portal/

Register an account and sign in to explore the available features.

---

Database Security Architecture

RBAC – Role-Based Access Control

Controls what users can do based on their assigned roles.

ABAC – Attribute-Based Access Control

Controls access using attributes such as:

- Department
- Clearance level
- Account status
- Resource ownership

Audit Logging

Records relevant security activities to support monitoring and accountability.

---

Security Notice

This repository is intended for educational purposes and authorized local testing.

- Do not use real student, financial, or institutional data in training labs.
- Do not expose the application publicly without a professional security assessment.
- Use HTTPS in deployed environments.
- Use strong password hashing.
- Apply prepared statements for database queries.
- Configure least-privilege database accounts.
- Keep credentials and secrets outside public source control.
- Enable appropriate session security and CSRF protection.
- Implement rate limiting and account protection.
- Review authorization checks on every sensitive endpoint.
- Back up databases regularly.

The included security challenges use simulated training data. They are not intended to attack real databases or systems.

Important: The presence of security features does not automatically make the application production-ready. Independent security testing is required before deployment.

---

Educational Use

This project is designed for:

- Cybersecurity students
- Database security learners
- Web application security training
- University security demonstrations
- Authorized penetration-testing practice

---

Author

Dawit Nigus (cyber security student )
Cybersecurity Student | Web Security Enthusiast

- GitHub: https://github.com/dawitn462-ux

---
