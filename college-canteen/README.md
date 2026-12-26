# CampusBite — College Canteen Management System

A complete, responsive, beginner-friendly **College Canteen Management System** built for a **BCA 4th Semester** academic project using **HTML5, CSS3, Vanilla JavaScript, PHP 8+, and MySQL** (100% compatible with **XAMPP**).

---

## Features

### Student Module
- **Registration & Login** — Secure signup/login with `password_hash()`, `password_verify()`, and session protection.
- **Student Dashboard** — Active orders count, total orders, items in cart, total spent, quick links, and recent orders.
- **Browse & Search Food Menu** — Modern food cards with studio photos, category filter pills, and instant JavaScript live search.
- **Shopping Cart** — Add dishes, adjust quantities with `+`/`-` buttons, remove items, clear cart, and add special instructions.
- **Place Orders** — Transactional checkout (`orders` + `order_items`) that calculates prices safely from MySQL on the server.
- **Order History & Live Status Tracker** — Filter orders by status and view a visual step-by-step tracker (`Pending → Preparing → Ready → Completed`).

### Admin Module
- **Admin Login & Dashboard** — Role-protected console with Total Sales, Pending Orders, Menu Items, Registered Students, and Recent Orders.
- **Manage Categories** — Add, edit, and safely delete food categories (blocks deletion if dishes still belong to that category).
- **Manage Food Items** — Add, edit, delete dishes, upload validated photos (`JPG`, `PNG`, `WEBP` up to 2 MB), mark items Featured, and toggle Available / Out of Stock in one click.
- **View & Update Student Orders** — Filter orders by status and update order status inline (`Pending`, `Preparing`, `Ready`, `Completed`, `Cancelled`).
- **Sales Reports** — All-time sales, today's sales, monthly sales, average order value, 7-day revenue bar chart, top-selling dishes table, completed orders ledger, and **Print Report** button.

---

## Demo Login Accounts

| Role | Email | Password |
| --- | --- | --- |
| **Admin** | `admin@campusbite.edu` | `admin123` |
| **Student** | `student@campusbite.edu` | `student123` |
| **Student** | `sita@campusbite.edu` | `student123` |

---

## How to Run Locally on XAMPP (Step by Step)

1. **Copy the project folder into XAMPP's `htdocs` folder:**
   - Windows: `C:\xampp\htdocs\college-canteen\`
   - macOS: `/Applications/XAMPP/htdocs/college-canteen/`
   - Linux: `/opt/lampp/htdocs/college-canteen/`

2. **Start Apache and MySQL:**
   - Open the **XAMPP Control Panel**.
   - Click **Start** next to **Apache** and **Start** next to **MySQL**.

3. **Import the MySQL Database into phpMyAdmin:**
   - Open your browser and visit `http://localhost/phpmyadmin`.
   - Click the **Import** tab at the top.
   - Click **Choose File** and select `college-canteen/database/college_canteen.sql`.
   - Scroll down and click **Import** (or **Go**).
   - You will see a new database named **`college_canteen_db`** with 5 tables and sample data.

4. **Check database settings (`config/db.php`):**
   - By default, XAMPP uses:
     - Host: `localhost`
     - Username: `root`
     - Password: `""` (empty)
     - Database: `college_canteen_db`
   - If you changed your MySQL password in XAMPP, update `$dbPass` inside `config/db.php`.

5. **Open the Website:**
   - Visit `http://localhost/college-canteen/` in your browser!
   - Sign in with the **Student** or **Admin** demo account listed above (or register a brand-new student).

---

## Project Folder Structure

```text
college-canteen/
├── index.php                  # Home / landing page with hero & featured dishes
├── menu.php                   # Full food menu with live JS search & category filter
├── register.php               # Student registration page
├── login.php                  # Unified login page (Students & Admin)
├── logout.php                 # Destroys session safely
├── student_dashboard.php      # Student dashboard & stats
├── cart.php                   # Shopping cart & checkout summary
├── cart_action.php            # Server handler for cart add/update/remove/clear
├── place_order.php            # Transactional order placement into MySQL
├── my_orders.php              # Student order history with status filter
├── track_order.php            # Visual order progress tracker & receipt
│
├── admin/
│   ├── dashboard.php          # Admin dashboard KPIs & recent orders
│   ├── categories.php         # Add, edit & delete food categories
│   ├── foods.php              # List foods, toggle stock, edit & delete links
│   ├── add_food.php           # Add new food item + image upload
│   ├── edit_food.php          # Edit food item + optional image replace
│   ├── delete_food.php        # Safely delete food item (POST + CSRF)
│   ├── orders.php             # View student orders & update status inline
│   └── sales.php              # Sales reports, 7-day chart & top dishes
│
├── config/
│   └── db.php                 # Single mysqli connection file (XAMPP-ready)
│
├── includes/
│   ├── auth.php               # Sessions, CSRF, XSS escape, role guards, uploads
│   ├── header.php             # Public/Student HTML head & responsive navbar
│   ├── footer.php             # Public/Student footer + script loader
│   ├── admin_header.php       # Admin sidebar & topbar shell
│   └── admin_footer.php       # Admin layout closer + script loader
│
├── assets/
│   ├── css/style.css          # Complete responsive stylesheet (no frameworks)
│   ├── js/script.js           # Live search, mobile nav, alerts, qty controls
│   └── images/foods/          # Optimized food photos + fallback SVG
│
├── database/
│   └── college_canteen.sql    # phpMyAdmin-ready SQL schema + sample data
│
└── README.md                  # Setup guide & file explanation
```

---

## Security & Good Practices (Great Points for Your Viva!)
1. **Password Hashing:** Passwords are never saved in plain text — we use `password_hash()` and `password_verify()`.
2. **SQL Injection Protection:** Every query with user input uses **prepared statements** (`$conn->prepare()` + `bind_param()`).
3. **XSS Protection:** All dynamic output goes through `e()` (`htmlspecialchars()`).
4. **CSRF Protection:** State-changing POST forms validate a per-session `csrf_token`.
5. **Server-Side Pricing:** `place_order.php` reads real prices directly from MySQL — a user cannot tamper with prices from the browser.
6. **Historical Snapshots:** `order_items` stores `food_name` and `unit_price` so past sales reports remain accurate even if menu prices change or dishes are deleted later.
7. **Database Transactions:** Order placement wraps `orders` + `order_items` inside `begin_transaction()` / `commit()` / `rollback()` so partial orders can never happen.
