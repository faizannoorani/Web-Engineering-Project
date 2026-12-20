# Web Engineering Project - Order Management System

A web application where **employees** submit customer orders with payment details, and an **administrator** reviews, approves or rejects them, tracks payments, commission and dispatch.

Built with **HTML, CSS, JavaScript, PHP (PDO) and MySQL**.

## Features

**Employee**
- Secure login (passwords stored as bcrypt hashes)
- Submit new orders: customer details, order amount, payment method (COD / Partial / Full), received amount and payment receipt upload
- Client-side **and** server-side validation (Pakistani phone format `03XXXXXXXXX`, amounts, required receipt)
- View own orders with live status and tracking number
- Dashboard and monthly commission (5% of approved order amount)

**Administrator**
- Dashboard with live totals: orders, payments received, pending approvals, balance, commission
- Approve or reject pending orders, view uploaded receipts
- Dispatch management: enter tracking number, mark dispatched or returned
- Employee overview and **create new employee accounts**

**Security**
- Sessions with role-based page protection
- Prepared statements everywhere (SQL injection protection)
- Output escaping with `htmlspecialchars` (XSS protection)
- CSRF tokens on every form
- Receipts are only visible to the admin and the employee who uploaded them
- Database password is kept in `config/db.local.php`, which is never committed to Git

## Project Structure

```
Order-Management-System/
├── config/db.php          Database connection (reads config/db.local.php)
├── includes/              auth.php (session + helpers), header.php, footer.php
├── database.sql           Creates the web_engineering database, tables and starter accounts
├── index.php, login.php, logout.php
├── employee-dashboard.php, new-order.php, my-orders.php, commission.php
├── admin-dashboard.php, approvals.php, reports-dispatch.php, receipt.php
├── css/style.css, js/script.js
└── uploads/               Payment receipts (not committed to Git)
```

## Setup (Ubuntu)

```bash
# 1. Install PHP and MySQL
sudo apt update
sudo apt install php php-mysql mysql-server

# 2. Get the code
git clone https://github.com/faizannoorani/Web-Engineering-Project.git
cd Web-Engineering-Project/Order-Management-System

# 3. Create the web_engineering database, tables and starter users
#    (asks for your MySQL root password; safe to run again, data is kept)
mysql -u root -p < database.sql

# 4. Put your MySQL password in a local config file (not uploaded to GitHub)
cp config/db.local.example.php config/db.local.php
nano config/db.local.php      # set 'pass' => 'your MySQL root password'

# 5. Run the app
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
| Admin    | admin    | admin123   |
| Employee | hamza    | hamza123   |
| Employee | fatima   | fatima123  |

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

Original front-end design based on [mateenarshad5046/Order-Management-System](https://github.com/mateenarshad5046/Order-Management-System).
