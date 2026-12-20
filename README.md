# Web Engineering Project - ShopEase (Order Management System)

**ShopEase** is an online store with a full order management back office.
Visitors browse products by category, customers sign up and place orders, employees enter phone/WhatsApp orders, and admins approve orders, manage products and handle dispatch.

Built with **HTML, CSS, JavaScript, PHP (PDO) and MySQL**.

## Features

**Visitors (no login)**
- Home page with banners, shop-by-category, flash deals, featured products and new arrivals
- 6 categories like Daraz: Shoes, Shirts, Clothing, Perfumes, Watches, Bags (31 products with pictures)
- Category pages with price filter and sorting, product search, product detail page
- Shopping cart (works before login, kept after login/signup)

**Customers**
- Sign up and login (username or email)
- Checkout with Cash on Delivery or Advance Payment (receipt upload)
- My Orders page with order status and tracking number

**Employees**
- Enter customer orders with payment method (COD / Partial / Full) and receipt
- Own orders, dashboard and monthly commission (5% of approved sales)

**Admins**
- Dashboard: orders, revenue, pending balance, low stock, staff overview
- Approve or reject orders (online and employee orders); rejecting puts the stock back
- Products: add, edit, hide/show, upload real pictures
- Dispatch: tracking number, dispatched or returned
- Create employee or admin accounts

**Security**
- Passwords stored as bcrypt hashes, sessions with role-based page protection
- Prepared statements everywhere (SQL injection protection)
- Output escaping with `htmlspecialchars` (XSS protection), CSRF tokens on every form
- Receipts visible only to the admin and the order's owner
- Database password kept in `config/db.local.php`, which is never committed to Git

## Project Structure

```
Order-Management-System/
├── config/db.php          Database connection (reads config/db.local.php)
├── includes/              auth.php (session, cart, helpers), header.php, footer.php
├── database.sql           Creates the web_engineering database, tables, accounts and products
├── setup.sh               One-time setup script
├── index.php              Home page
├── products.php, product.php, cart.php, checkout.php, signup.php, login.php, logout.php
├── my-orders.php          Customer orders / employee orders
├── employee-dashboard.php, new-order.php, commission.php
├── admin-dashboard.php, approvals.php, admin-products.php, reports-dispatch.php, receipt.php
├── images/                Category and product pictures
├── css/style.css, js/script.js
└── uploads/               Receipts and uploaded product pictures (not committed to Git)
```

## Setup (Ubuntu)

```bash
# 1. Install PHP and MySQL
sudo apt update
sudo apt install php php-mysql mysql-server

# 2. Get the code
git clone https://github.com/faizannoorani/Web-Engineering-Project.git
cd Web-Engineering-Project/Order-Management-System

# 3. One-time setup: asks for your MySQL username/password, saves them in
#    config/db.local.php (never uploaded to GitHub) and creates the
#    web_engineering database, tables, accounts and products.
bash setup.sh

# 4. Run the app
php -S localhost:8000
```

Open **http://localhost:8000** in your browser.

If you get *Access denied for user 'root'@'localhost'*, root is set to socket login. Fix it once:

```bash
sudo mysql -e "ALTER USER 'root'@'localhost' IDENTIFIED WITH caching_sha2_password BY 'your_password'; FLUSH PRIVILEGES;"
```

## Starter Accounts

| Role     | Username | Password   |
|----------|----------|------------|
| Admin    | faizan   | 123456     |
| Admin    | mateen   | 123456     |
| Admin    | qasim    | 123456     |
| Admin    | daniyal  | 123456     |
| Employee | hamza    | hamza123   |
| Employee | fatima   | fatima123  |
| Customer | ahmed    | 123456     |

New customers can create their own account from **Sign Up**.

> Note: `database.sql` (and `setup.sh`) **resets** the database: all tables are recreated with the starter data. Run it again only when you want a fresh start.

## Database on Another Computer (optional)

1. On the database computer, set `bind-address = 0.0.0.0` in `/etc/mysql/mysql.conf.d/mysqld.cnf` and run `sudo systemctl restart mysql`.
2. Create the user for the app computer's IP (example `192.168.1.15`):
   ```sql
   CREATE USER 'oms_user'@'192.168.1.15' IDENTIFIED BY 'choose_a_password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON web_engineering.* TO 'oms_user'@'192.168.1.15';
   FLUSH PRIVILEGES;
   ```
3. Allow the port only for that computer: `sudo ufw allow from 192.168.1.15 to any port 3306`
4. On the app computer, set `host`, `user` and `pass` in `config/db.local.php` to the database computer's IP and that user's details.

## Credits

Original order-form design based on [mateenarshad5046/Order-Management-System](https://github.com/mateenarshad5046/Order-Management-System).
