# Antigravity — Zero-Gravity Spatial Social Platform

A full-stack spatial social media web application built with **Semantic HTML5**, **Pure Modern CSS3**, **Vanilla JavaScript (ES6+)**, **Core PHP 8+ (PDO)**, and **MySQL / MariaDB**.

## Directory Structure

```text
├── api/
│   ├── anchor.php          # Toggle post bookmark ("Orbit Dock")
│   ├── boost.php           # Toggle upvote & increment/decrement gravity score
│   ├── create_post.php     # Async post creation + validated image upload
│   └── tether.php          # GET/POST threaded replies
├── assets/
│   ├── css/style.css       # Deep Space Minimal glassmorphic UI
│   └── js/
│       ├── physics.js      # 2D zero-gravity physics engine (drag inertia, hover repulsion, boost thrust)
│       └── app.js          # View switcher, live filtering, modals, and fetch() handlers
├── config/
│   └── db.php              # Secure PDO database connection
├── includes/
│   └── functions.php       # Session security, CSRF helpers, vibe metadata, feed queries
├── partials/
│   ├── header.php          # Navigation bar & cosmos backdrop
│   ├── modals.php          # Launch Thought modal, Tether slide-over drawer, toasts
│   └── post_card.php       # Reusable thought card renderer
├── uploads/posts/          # Uploaded post images (with script execution disabled)
├── database.sql            # Complete schema + 4 demo users + 10 sample posts
├── index.php               # Dual-mode feed (Orbit View & Stream View)
├── login.php               # Glassmorphic sign-in page
├── register.php            # Registration with auto-assigned orbital avatar ring
├── profile.php             # Personal Orbit (stats, launched, anchored, edit bio)
└── logout.php              # Session teardown
```

## Quick Setup (XAMPP / WAMP / LAMP)

1. Copy the project folder into your web root (e.g., `C:\xampp\htdocs\antigravity`).
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), go to **Import**, and import `database.sql`.
   - This creates the `antigravity` database, all 5 relational tables (`users`, `posts`, `boosts`, `anchors`, `tethers`), and 10 sample posts.
4. Check `config/db.php` if your MySQL user/password differs from the default (`root` with empty password).
5. Visit `http://localhost/antigravity/index.php` in your browser.
6. Register a new account at `register.php`, or sign in with the demo seeded account:
   - **Username:** `nova_orbit`
   - **Password:** `password`
