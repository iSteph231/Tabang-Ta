# TabangTa — Community Bayanihan Platform
> A student project | Built with PHP, MySQL, HTML/CSS/JS

---

## 📁 Folder Structure

```
tabangta/
├── index.php               ← Main entry point (all views)
├── database.sql            ← Run this first in phpMyAdmin
│
├── includes/
│   └── config.php          ← DB connection, session helpers
│
├── php/
│   ├── auth.php            ← Login / Register / Logout (AJAX)
│   ├── posts.php           ← CRUD for community posts (AJAX)
│   ├── messages.php        ← Inbox & conversations (AJAX)
│   └── admin.php           ← Moderation & analytics (AJAX)
│
├── css/
│   └── style.css           ← Full design system
│
└── js/
    └── app.js              ← All frontend logic
```

---

## 🚀 Setup Instructions (XAMPP)

### 1. Place files
Copy the `tabangta/` folder to:
```
C:\xampp\htdocs\tabangta\
```

### 2. Create the database
1. Open **phpMyAdmin** → `http://localhost/phpmyadmin`
2. Click **Import**
3. Select `tabangta/database.sql`
4. Click **Go**

### 3. Configure DB (if needed)
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // your MySQL user
define('DB_PASS', '');       // your MySQL password
define('DB_NAME', 'tabangta_db');
```

### 4. Open the app
Visit: `http://localhost/tabangta`

---

## 🔐 Default Admin Account
| Field    | Value                  |
|----------|------------------------|
| Email    | admin@tabangta.local   |
| Password | password               |
| Role     | Admin                  |

> ⚠️ Change the admin password immediately after setup!

To update: Log in, go to Profile → Settings (or directly in phpMyAdmin, update the `users` table with a new bcrypt hash).

---

## 👤 User Roles

| Role   | Description                            |
|--------|----------------------------------------|
| Guest  | Read-only feed; prompted to join       |
| Member | Post needs/offers, message, view feed  |
| Admin  | Full moderation, analytics, categories |

---

## 🔧 Key Features

- ✅ Modal-based Login & Register (no page redirect)
- ✅ SweetAlert2 for all notifications and confirmations
- ✅ Community feed with search + category filters
- ✅ Quick Log (+) floating button to post needs/offers
- ✅ Post CRUD (create, edit, delete, resolve)
- ✅ Private messaging / inbox system
- ✅ Admin analytics dashboard
- ✅ Report/flag system
- ✅ User muting & verification
- ✅ Category management
- ✅ Help Points system
- ✅ Responsive layout (mobile-friendly)
- ✅ Auto-refreshing feed (every 60s)

---

## 🛠️ Tech Stack

- **Frontend:** HTML5, CSS3, Vanilla JavaScript
- **Backend:** PHP 8.x
- **Database:** MySQL (via PDO)
- **UI Library:** SweetAlert2
- **Fonts:** Google Fonts (Poppins + Nunito)
- **Server:** XAMPP (Apache + MySQL)

---

## 🗺️ Upcoming / Optional Enhancements

- [ ] Real-time notifications with long-polling or SSE
- [ ] Image upload for posts
- [ ] Email verification
- [ ] Barangay-specific rooms
- [ ] Export analytics to PDF/CSV
- [ ] PWA support (offline-first)

---

## 📝 Notes for Student Developers

- All PHP files use **PDO** with prepared statements to prevent SQL injection.
- Passwords are hashed with **bcrypt** (`password_hash`).
- All user inputs are sanitized with `htmlspecialchars` via the `clean()` helper.
- The `admin.php` handler checks `isAdmin()` on every request.
- JS `State` object holds current user & UI state without page reloads.
- SweetAlert modals replace all native `alert()` / `confirm()` calls.
