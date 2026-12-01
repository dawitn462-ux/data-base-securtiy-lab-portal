AUREL IDOR CTF — HARD MODE / LOCAL XAMPP

INSTALL:
1. Extract folder into C:\xampp\htdocs\
2. Start Apache and MySQL in XAMPP.
3. Open http://localhost/phpmyadmin and import database.sql.
4. Visit http://localhost/aurel_idor_ctf/

DATABASE: config.php defaults to host 127.0.0.1, user root, blank password, DB aurel_idor.

PLAYER LOGIN:
Username: nora
Password: NoraLab!2026

GOAL:
You are Nora. Retrieve Maya Chen's restricted finance record and locate the CTF flag.
The UI intentionally does not disclose the solution.

HARD-MODE INVESTIGATION:
- Review your own workspace and assigned records.
- Investigate how the team directory data is loaded.
- Inspect Developer Tools > Network, or visit /api/directory.php while logged in.
- The directory response includes a vault_ref. Identify Maya Chen's reference.
- The document viewer accepts a ref parameter. Test the discovered reference there.
- The viewer checks that you are logged in, but intentionally does not check document ownership.

VULNERABILITIES:
1. IDOR / Broken Object-Level Authorization in document.php.
2. Excessive data exposure in api/directory.php reveals document references.

Reset by importing database.sql again.
For localhost or isolated CTF use only. Never expose this intentionally vulnerable app publicly.
