#!/usr/bin/env bash
# ---------------------------------------------------------
# One-time setup for the Order Management System
#   1. Asks for your MySQL username and password
#   2. Writes config/db.local.php (kept off GitHub by .gitignore)
#   3. Creates the web_engineering database, tables and starter accounts
# Run from the Order-Management-System folder:   bash setup.sh
# ---------------------------------------------------------
set -e
cd "$(dirname "$0")"

read -r -p "MySQL username [root]: " DB_USER
DB_USER=${DB_USER:-root}
read -r -s -p "MySQL password for $DB_USER: " DB_PASS
echo

# Escape \ and ' so the password is safe inside a PHP string
PHP_PASS=$(printf '%s' "$DB_PASS" | sed -e "s/\\\\/\\\\\\\\/g" -e "s/'/\\\\'/g")
PHP_USER=$(printf '%s' "$DB_USER" | sed -e "s/\\\\/\\\\\\\\/g" -e "s/'/\\\\'/g")

cat > config/db.local.php <<EOF
<?php
// Created by setup.sh - not uploaded to GitHub.
return [
    'host' => 'localhost',
    'name' => 'web_engineering',
    'user' => '$PHP_USER',
    'pass' => '$PHP_PASS',
];
EOF
chmod 600 config/db.local.php
echo "Saved config/db.local.php"

echo "Creating database and tables..."
MYSQL_PWD="$DB_PASS" mysql -u "$DB_USER" < database.sql
echo "Database ready."

mkdir -p uploads
echo
echo "Setup complete. Start the app with:"
echo "    php -S localhost:8000"
echo "Then open http://localhost:8000  (admin / admin123, hamza / hamza123)"
