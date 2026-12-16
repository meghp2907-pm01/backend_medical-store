# medical_backend (PHP + MySQL, for XAMPP)

This folder is the backend the React frontend talks to. It was previously
only present under `C:\xampp\htdocs\medical_backend` and never committed,
which is why a fresh clone could not log in at all.

## Setup (local development)

1. Start **Apache** and **MySQL** in the XAMPP control panel.
2. Copy this whole folder to `C:\xampp\htdocs\medical_backend`
   (overwrite any older copy), keeping `uploads/` writable by Apache.
3. Create the database: in phpMyAdmin open the **Import** tab and run
   `database.sql` (creates database `demo`, all tables, default admin).
   Already have a `demo` database? Just run the `ALTER TABLE contact`
   statement commented at the top of `database.sql`, and set the admin
   password hash:
   ```sql
   UPDATE admins
   SET password = '$2y$10$n/lC5SM6OaXpiv.NT8fYXePT6eGNVhAvW5o/TeOa7fcXadYMarq9m'
   WHERE email = 'admin@shreesai.com';
   ```
4. Run the frontend from the repo root: `npm start`
5. Open the site via **one** hostname consistently:
   - `http://localhost:3000` **or** `http://127.0.0.1:3000`
   The frontend derives the backend URL from the page hostname
   (`<same-host>/medical_backend`), and both origins are CORS-allowed.
   Mixing hosts (site on 127.0.0.1, backend on localhost) breaks the
   `SameSite=Lax` session cookie and login will bounce back to `/admin`.
6. Admin login: `http://localhost:3000/admin`
   - Email: `admin@shreesai.com`
   - Password: `Admin@12345` — **change it after first login** (update the
     hash in `admins.password`; generate a new one with
     `php -r "echo password_hash('NEW_PASSWORD', PASSWORD_DEFAULT);"`)
   - There is also an "Admin Login" link in the site footer.

Sanity check the backend directly:
`http://localhost/medical_backend/index.php` should return
`{"success":true,"message":"Shree Sai Enterprise PHP Backend is running!"}`

## Configuration (db.php / contact.php)

Environment variables, with local XAMPP defaults:

| Variable | Default |
|---|---|
| `DB_HOST` | `localhost` |
| `DB_USER` | `root` |
| `DB_PASSWORD` | `` (empty) |
| `DB_NAME` | `demo` |
| `ALLOWED_ORIGINS` | loopback only (`localhost`/`127.0.0.1`, any port) |

For production, set `ALLOWED_ORIGINS=https://your-site-domain` and make
sure the site and backend are served over the same scheme/host, otherwise
set `REACT_APP_API_BASE_URL` in the frontend's `.env.local` (see
`.env.example` in the repo root).

## Endpoints

| File | Method | Auth | Purpose |
|---|---|---|---|
| `login.php` | POST JSON `{email,password}` | – | sets session cookie |
| `check_session.php` | GET | – | `{loggedIn, name, admin}` |
| `logout.php` | POST | session | destroys session |
| `products.php` | GET / POST | session (401) | list / add / update / delete (JSON `action:"delete"`, or multipart form) |
| `companies.php` | GET / POST | session (401) | same pattern |
| `manage_enquiries.php` | GET / POST | session (401) | list / delete contact enquiries |
| `contact.php` | POST JSON | public | save a website enquiry |

`index.php` is a health check only.
