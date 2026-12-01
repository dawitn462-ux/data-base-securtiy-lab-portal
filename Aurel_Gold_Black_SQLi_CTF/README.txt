AUREL GOLD & BLACK SQL INJECTION CTF — LOCAL XAMPP

REQUIREMENTS
- XAMPP with Apache and MySQL/MariaDB
- PHP with mysqli enabled
- Use only on localhost or an isolated CTF network.

INSTALL
1. Extract the goldblack_sql_ctf folder into:
   C:\xampp\htdocs\
2. Open XAMPP Control Panel and start Apache and MySQL.
3. Visit http://localhost/phpmyadmin
4. Choose Import, select database.sql from this folder, and import it.
5. Open http://localhost/goldblack_sql_ctf/

DATABASE
config.php uses the common XAMPP defaults:
host 127.0.0.1, user root, empty password, database aurel_ctf.
Edit config.php if yours differ.

CTF NOTES
- The login endpoint intentionally concatenates submitted input into a SQL query.
- The page does not disclose hints or the solution.
- A successful login redirects to dashboard.php and shows the completion toast.
- Reset the challenge by importing database.sql again (it recreates the users table).

SAFETY
This app is intentionally vulnerable. Do not deploy it to Render, a public server,
or any internet-accessible host. Do not reuse authenticate.php in a real project.
For a real application, use prepared statements, password_hash/password_verify,
CSRF protections, rate limiting, secure cookie settings, and server-side authorization.
