# LearnSphere — Modern E-Learning Platform (MVP)

A premium, production-style e-learning platform built with **vanilla PHP**, **MySQL**, **Bootstrap 5**, and a custom CSS theme. No frameworks, no build step.

---

## ✨ Features

- **Beautiful, modern UI** — soft palette, smooth transitions, sticky navbar with search.
- **Authentication** — register, login, logout with `password_hash` + sessions + CSRF protection.
- **Course marketplace** — search & filter by category, with rating stars.
- **Course detail page** — curriculum, instructor, enroll CTA, sticky purchase card.
- **Learning experience** — split layout with video player + lesson sidebar; current lesson highlighted; AJAX "mark as complete".
- **Auto-saved progress** — animated progress bar updates without reload.
- **Personal dashboard** — enrolled courses, continue-learning, bookmarks, stats.
- **Admin panel** — full CRUD for courses and lessons.
- **Toast notifications**, **dark mode toggle** (persists), **bookmarks**, fade-in scroll animations.
- **Responsive** — mobile-first, looks great on every screen size.

---

## 🚀 Setup (5 minutes)

### 1. Place the project in your web root

Drop the `student/` folder into your XAMPP / MAMP / Laragon `htdocs`/`www` directory, e.g.:

```
C:\xampp\htdocs\student\
```

So you can reach it at `http://localhost/student/`.

### 2. Create the database

Open phpMyAdmin (or any MySQL client) and import the included SQL schema:

```bash
mysql -u root -p < database.sql
```

…or in phpMyAdmin: **Import → choose `database.sql` → Go**.

This creates the `elearning` database with all tables and seed courses/lessons.

### 3. Configure DB credentials

If your MySQL setup isn't `root` / no password, edit `includes/db.php`:

```php
const DB_HOST = '127.0.0.1';
const DB_NAME = 'elearning';
const DB_USER = 'root';
const DB_PASS = '';
```

### 4. Seed the demo accounts

Visit **`http://localhost/student/install.php`** once. It will create:

| Role    | Email                  | Password     |
|---------|------------------------|--------------|
| Admin   | `admin@elearn.test`    | `admin123`   |
| Student | `student@elearn.test`  | `student123` |

> ⚠️ Delete `install.php` after running on any public host.

### 5. Open the app

```
http://localhost/student/
```

That's it. Sign in with the admin account to access the admin panel at `/admin/`.

---

## 📂 Project structure

```
student/
├── index.php                 # Home page
├── logout.php
├── install.php               # One-time demo seeder
├── database.sql              # Schema + sample courses & lessons
│
├── includes/
│   ├── config.php            # Session + base URL bootstrap
│   ├── db.php                # PDO connection
│   ├── functions.php         # Helpers (auth, courses, progress)
│   ├── header.php            # Navbar + theme toggle + toasts
│   ├── footer.php
│   └── course_card.php       # Reusable course card partial
│
├── pages/
│   ├── login.php
│   ├── register.php
│   ├── courses.php           # Marketplace (search + filter)
│   ├── course.php            # Course details + enroll
│   ├── learn.php             # Player + lesson sidebar
│   └── dashboard.php         # User dashboard (3 tabs)
│
├── admin/
│   ├── _layout.php           # Shared admin shell
│   ├── _layout_end.php
│   ├── index.php             # Admin overview
│   ├── courses.php           # CRUD courses
│   └── lessons.php           # CRUD lessons
│
├── api/
│   ├── progress.php          # AJAX: toggle lesson complete
│   └── bookmark.php          # AJAX: toggle bookmark
│
└── assets/
    ├── css/style.css         # Custom theme on top of Bootstrap
    └── js/main.js            # Toasts, theme, AJAX, scroll-in
```

---

## 🔐 Security notes

- All passwords are hashed with `password_hash` (bcrypt).
- All POST forms include a CSRF token verified server-side.
- All DB queries use **prepared statements** (PDO).
- All user-supplied output is escaped with `htmlspecialchars`.
- `require_login()` / `require_admin()` guard every protected page.

---

## 🎨 Theme

The custom CSS lives in `assets/css/style.css`. Tweak the CSS variables at the top to re-theme everything:

```css
--brand-600: #4f46e5;   /* primary */
--accent:    #f59e0b;   /* stars / highlights */
--radius:    16px;      /* default corner radius */
```

Dark mode is toggled by setting `data-bs-theme="dark"` on `<html>`. The toggle in the navbar persists the choice in `localStorage`.

---

## 🛠 Known limitations / next steps

- Video upload UI is URL-only (no file upload yet).
- Search is keyword + category only — no fuzzy ranking.
- No payment integration (all courses are free).
- Notes tab in `/learn.php` stores locally; not synced to DB.
- Lesson reordering is by manual `sort_order` field.

---

Built with ❤️ — vanilla PHP, MySQL, Bootstrap 5.
