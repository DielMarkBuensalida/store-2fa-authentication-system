# Sari Sari Store Inventory Management System

This is a PHP-based inventory management system for a sari-sari store with OTP login functionality.

## Project Structure

- `multifactorstoreauth/` - Main PHP application files
- `mysql/` - MySQL database server installation
- `php/` - PHP installation (download required)
- `db/` - Database schema and initial data
- `server/` - Directory for server components

## Quick Start

The system is now fully set up and running!

- MySQL server is running
- Database is imported
- PHP is installed
- Web server is running on http://localhost:8000

Open http://localhost:8000 in your browser to access the application.

## Manual Setup Instructions

### 1. Install PHP

Download PHP 8.3 or later for Windows (Non Thread Safe, x64) from https://windows.php.net/download/

Extract the ZIP file into the `php/` folder.

### 2. Start MySQL Server

Navigate to `mysql/bin/` and run:

```
mysqld --console
```

Or install as service using `mysql_installservice.bat` (may require admin privileges).

### 3. Import Database

Use MySQL client to import the schema:

```
mysql -u root -p < db/sari_sari_store.sql
```

### 4. Run the Application

From the `tanginamers2/` directory, start PHP's built-in server:

```
php -S localhost:8000
```

Open http://localhost:8000 in your browser.

## Features

- User authentication with OTP
- Product management
- Sales tracking
- Inventory reports
- Admin dashboard

## Requirements

- Windows 10/11
- MySQL 10.4+
- PHP 8.0+</content>
<parameter name="filePath">c:\Users\ASUS\OneDrive\Desktop\OTP SYSTEM\README.md
