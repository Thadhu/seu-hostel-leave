# SEU Hostel Leave Request System

A web app where hostel students apply for leave online and the warden approves or rejects each request. Built for South Eastern University hostels with plain **HTML, CSS, JavaScript, PHP and MySQL**, with no frameworks.

Each leave is shown as a **gate pass** with a status stamp (Pending, Approved, Rejected), and approved passes can be printed for the hostel gate.

<!-- Add screenshots here, for example: ![My leaves](docs/my-leaves.png) -->

## Features

**Students**
- Sign up and log in with their **university student ID number**, which the warden verifies before the first leave
- Apply for leave: leave type, From date, To date, destination, phone number during leave and reason
- Request approval for early arrival or departure before 6:00 a.m. and late arrival or departure after 7:00 p.m.
- My leaves page with All / Pending / Approved / Rejected tabs and counts
- Track decisions and cancel pending special-hours requests
- Cancel a request while it is still pending
- Print an approved gate pass

**Warden**
- Dashboard with requests waiting, students away today and student IDs to verify
- Request list with search by student ID, name or room
- Separate queue to approve or reject special-hours requests with a note
- Approve or reject each request with a note (a reason is required when rejecting)
- Students page to verify or remove verification of student IDs

**Rules built in**
- The leave date cannot be in the past, and the return date cannot be before it
- One request covers at most 30 days
- Dates cannot overlap a pending or approved leave
- Students must be verified by the warden before they can apply

## Tech stack

| Layer    | Technology |
|----------|------------|
| Frontend | HTML, CSS, vanilla JavaScript |
| Backend  | PHP 8.1 or newer (PDO) |
| Database | MySQL 5.7+ or MariaDB 10.4+ |

## Getting started

### 1. Requirements
- XAMPP, WAMP or Laragon (or any Apache + PHP 8.1+ + MySQL setup)

### 2. Install
1. Clone or download this repository into your web root:
   - XAMPP: `C:\xampp\htdocs\seu-hostel-leave`
   - WAMP / Laragon: the `www` folder
2. Start **Apache** and **MySQL**.
3. Open phpMyAdmin, choose **Import**, and import `database.sql`. This creates the `seu_hostel` database, tables and the warden account. To add the special-hours table to an existing installation, import the updated `database.sql` again.
4. Check the database settings at the top of `config.php`. The XAMPP defaults already work:
   ```php
   const DB_HOST = 'localhost';
   const DB_NAME = 'seu_hostel';
   const DB_USER = 'root';
   const DB_PASS = '';
   ```
5. Open `http://localhost/seu-hostel-leave/`.

### 3. Warden login
| Student ID field | Password   |
|------------------|------------|
| `WARDEN`         | `password` |

**Change this password before putting the app on a real server.** Create a new hash and update the account in phpMyAdmin:

```bash
php -r "echo password_hash('YourNewPassword', PASSWORD_DEFAULT);"
```
```sql
UPDATE users SET password_hash = 'PASTE_HASH_HERE' WHERE student_id = 'WARDEN';
```

## How it works

1. A student signs up with their student ID, faculty, batch, hostel block, room and phone numbers.
2. The warden opens **Students**, checks the ID against the hostel register and clicks **Verify ID**.
3. The student applies for leave. The request is **Pending**.
4. The warden opens **Leave requests** and approves or rejects it with a note.
5. The student sees the result under **My leaves** and can print an approved gate pass.
6. For movement before 6:00 a.m. or after 7:00 p.m., the student submits a dated special-hours request; the warden reviews it from **Special hours**.

## Customise

Edit the constants in `config.php`:

| Constant | What it controls |
|----------|------------------|
| `HOSTEL_BLOCKS` | Blocks shown on the signup form |
| `FACULTIES` | Faculties shown on the signup form |
| `LEAVE_TYPES` | Options in the leave form |
| `SPECIAL_MOVEMENT_TYPES` | Early/late hostel arrival and departure request options |
| `MAX_LEAVE_DAYS` | Longest leave one request can cover |
| `STUDENT_ID_PATTERN` | Allowed student ID format (regex). Tighten it to match your real ID numbers |

Colours and fonts are CSS variables at the top of `assets/css/style.css`.

## Project structure

```
seu-hostel-leave/
├── index.php            Landing page
├── login.php            Student and warden login
├── signup.php           Student registration (with student ID)
├── logout.php
├── config.php           Database, settings and helper functions
├── database.sql         Tables and the default warden account
├── includes/
│   └── layout.php       Shared header, footer and gate-pass card
├── student/
│   ├── my_leaves.php    Pending / Approved / Rejected list
│   ├── apply.php        Leave application form
│   ├── cancel.php       Cancel a pending leave request
│   └── special_hours.php Early/late movement requests
├── warden/
│   ├── index.php        Requests list with Approve / Reject
│   ├── action.php       Saves the warden's decision
│   ├── special_hours.php Special-hours approval queue
│   ├── movement_action.php Saves a special-hours decision
│   └── students.php     Verify student IDs
└── assets/
    ├── css/style.css
    └── js/app.js
```

## Security notes

- Passwords are stored with `password_hash()` (bcrypt)
- All database queries use PDO prepared statements
- Every form has a CSRF token
- The session ID is regenerated on login
- Login is locked for 60 seconds after 5 wrong attempts in the same session
- Output is escaped with `htmlspecialchars`

Before going live, also serve the site over HTTPS and use a dedicated database user instead of `root`.

## Ideas for later

- Email or SMS to the student and guardian when a decision is made
- Check student IDs against an official student list
- Warden password change page and multiple warden accounts
- Export leave reports to CSV

## License

Add a license of your choice (for example MIT) before publishing.
