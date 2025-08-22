# FEU Roosevelt CAPE - Installation Instructions

## Setup Instructions:

### 1. Database Setup
1. Open your MySQL database manager (phpMyAdmin, MySQL Workbench, etc.)
2. Import the `database.sql` file to create the database and users table
3. Or run the SQL commands manually:
   ```sql
   CREATE DATABASE IF NOT EXISTS feu_cape_system;
   USE feu_cape_system;
   -- Then run the rest of the SQL from database.sql
   ```

### 2. Configuration
1. Edit `config.php` if needed to match your database settings:
   - DB_HOST (default: localhost)
   - DB_NAME (default: feu_cape_system)
   - DB_USER (default: root)
   - DB_PASS (default: empty)

### 3. Logo Image
1. Place your FEU Roosevelt logo image in `assets/images/`
2. Name it exactly: `feu.png`
3. Recommended size: 60x60 pixels or larger (square format)

### 4. Access the Application
1. Start your local server (XAMPP, Laragon, WAMP, etc.)
2. Navigate to: `http://localhost/feu-cape_career-alignment-system/`
3. Register a new account or login

## Features:
- ✅ User Registration (auto-login after registration)
- ✅ User Login/Logout
- ✅ Session Management
- ✅ Responsive Design
- ✅ Dashboard for logged-in users
- ✅ Exact design match with provided image
- ✅ Secure password hashing
- ✅ Form validation
- ✅ Error handling

## File Structure:
```
feu-cape_career-alignment-system/
├── assets/
│   └── images/
│       ├── feu.png (place your logo here)
│       └── README.md
├── config.php
├── database.sql
├── index.php (landing page with login)
├── register.php
├── register_process.php
├── login_process.php
├── dashboard.php
├── logout.php
└── README.md
```

## Default Admin Credentials:
None created yet - register your first account to get started.

## Security Features:
- Password hashing with PHP's password_hash()
- SQL injection prevention with prepared statements
- Session management
- Input validation and sanitization
- CSRF protection ready for implementation
