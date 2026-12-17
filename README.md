# BANGLA BITES – Authentic Bangladeshi Restaurant in Indonesia

*BANGLA BITES* is a database-driven restaurant website and management system developed as my Web Programming course final project. It provides a platform for customers to explore Bangladeshi cuisine, browse food menus, place orders, and interact with the restaurant.

The application also includes a secure administrative dashboard for managing restaurant operations, including food items, categories, customer orders, customer accounts, reviews, contact messages, and restaurant settings.

The project is developed using PHP, MySQL, PDO, Bootstrap 5, HTML5, CSS3, and vanilla JavaScript. It is designed to run locally using Laragon or XAMPP.

---

# 1. Project Overview

BANGLA BITES aims to provide a practical restaurant management solution that combines customer-facing functionality with administrative operations.

# Main Features

*Customer Features*
- Browse the restaurant homepage and featured food items.
- Explore food menus by category.
- View food descriptions, prices, and images.
- Register and log in to a customer account.
- Add food items to a shopping cart.
- Update item quantities and manage cart contents.
- Place food orders using Cash on Delivery (COD).
- View personal order history and order details.
- Submit restaurant reviews.
- Send inquiries through the contact form.
- View restaurant location and operating hours.

*Administrative Features*
- Secure administrator authentication.
- Access a centralized admin dashboard.
- Manage food categories.
- Add, edit, and delete food items.
- Manage food availability and featured items.
- View and manage customer orders.
- Update order statuses.
- View registered customer information.
- Manage and moderate customer reviews.
- View and manage contact messages.
- Configure restaurant information and contact details.
- Manage restaurant location, map information, and operating hours.

---

# 2. Technologies Used

| Technology | Purpose |
|---|---|
| PHP 8.0+ | Backend development and application logic |
| MySQL / MariaDB | Relational database management |
| PDO | Secure database connectivity |
| HTML5 | Website structure |
| CSS3 | Styling and responsive design |
| Bootstrap 5 | Responsive frontend framework |
| JavaScript | Client-side interactions |
| Font Awesome | Icons and visual elements |
| Apache | Local web server |
| Laragon | Local development environment |

---

# 3. System Requirements

Before installing the project, ensure that your development environment meets the following requirements:

- **Operating System:** Windows 10 or Windows 11.
- **PHP:** Version 8.0 or later.
- **PHP Extensions:**
  - `pdo_mysql`
  - `fileinfo`
  - `mbstring`
- **Database:** MySQL 5.7+ or MariaDB 10.4+.
- **Web Server:** Apache.
- **Local Development Environment:** Laragon or XAMPP.
- **Browser:** Google Chrome, Microsoft Edge, Mozilla Firefox, or another modern browser.

---

# 4. Installation and Setup

# 4.1 Install Laragon

1. Download and install Laragon.
2. Open the Laragon application.
3. Ensure that PHP, Apache, and MySQL or MariaDB are available.
4. Click *Start All* to start the required services.

# 4.2 Place the Project in the Web Root

1. Locate your Laragon installation directory.
2. Open the `www` folder.
3. Extract or copy the `bangla-bites` project folder into it.

The project directory should be:

```text
C:\laragon\www\bangla-bites\
```

Make sure that `index.php` is directly inside the `bangla-bites` folder.

# 4.3 Start the Local Server

1. Open Laragon.
2. Click *Start All*.
3. Confirm that Apache and MySQL or MariaDB are running.
4. Keep Laragon running while using the application.

# 4.4 Create and Import the Database

1. Open phpMyAdmin or HeidiSQL.
2. Connect to your local MySQL or MariaDB server.
3. Open the database import interface.
4. Select the SQL file:

```text
database/bangla_bites_db.sql
```

5. Execute the import.

The SQL script is designed to create the following database:

```text
bangla_bites_db
```

It also creates the required database tables and initial data defined in the SQL file.

*Note:* If phpMyAdmin is not available in your Laragon installation, you can use HeidiSQL or another compatible MySQL client.

# 4.5 Configure the Database Connection

Open:

```text
config/database.php
```

Check the database connection settings and update them according to your local MySQL or MariaDB configuration.

A typical Laragon configuration uses:

```php
$host = '127.0.0.1';
$dbName = 'bangla_bites_db';
$username = 'root';
$password = '';
```

*Important:* The default Laragon MySQL credentials are commonly `root` with an empty password, but your actual credentials and port may differ. Use the settings configured in your Laragon environment.

# 4.6 Open the Website

After completing the database configuration, open your browser and visit:

*Customer Website:*

```text
http://localhost/bangla-bites/
```

If the application loads successfully, the installation is ready for the next step.

---

# 5. Initial Account Setup

# 5.1 Customer Registration

New customers can create an account using:

```text
http://localhost/bangla-bites/register.php
```

After registration, customers can sign in using:

```text
http://localhost/bangla-bites/login.php
```

# 5.2 Administrator Account Setup

The project does not include a predefined administrator username or password in the SQL database.

To create the first administrator account:

1. Open:

```text
http://localhost/bangla-bites/setup-admin.php
```

2. Enter the required administrator information.
3. Create the administrator account.
4. Open the administrator login page:

```text
http://localhost/bangla-bites/admin/login.php
```

5. Sign in using the credentials created during setup.

The administrator setup page is designed to become unavailable after an administrator account has been created.

*Security recommendation:* After successfully creating the first administrator account, delete `setup-admin.php` from the project directory.

### 5.3 Administrator Dashboard

After successful authentication, access the dashboard at:

```text
http://localhost/bangla-bites/admin/
```

Only authenticated administrators should be able to access protected administrative pages.

---

## 6. Application URLs

| Page | URL |
|---|---|
| Homepage | `/` |
| About Us | `/about.php` |
| Food Menu | `/menu.php` |
| Customer Reviews | `/reviews.php` |
| Contact | `/contact.php` |
| Restaurant Location | `/location.php` |
| Customer Login | `/login.php` |
| Customer Registration | `/register.php` |
| Shopping Cart | `/cart.php` |
| Checkout | `/checkout.php` |
| Order History | `/order-history.php` |
| Customer Logout | `/logout.php` |
| Administrator Setup | `/setup-admin.php` |
| Administrator Login | `/admin/login.php` |
| Administrator Dashboard | `/admin/` |

**Base URL:**

```text
http://localhost/bangla-bites/
```

---

# 7. Restaurant Configuration

After signing in as an administrator, navigate to:

**Admin Dashboard → Settings**

Configure the restaurant information, including:

- Restaurant name.
- Restaurant description.
- Full restaurant address.
- Contact phone number.
- Official email address.
- Map embed URL.
- Opening and closing hours.
- Other available restaurant settings.

Make sure the restaurant information is accurate before presenting the website as a completed restaurant platform.

Until the address is configured, the location page is designed to display an appropriate message indicating that the restaurant address has not yet been supplied.

---

# 8. Database Structure

The application uses a relational MySQL database to manage restaurant information and operations.

The database is named:

```text
bangla_bites_db
```

The main database tables include:

| Table | Description |
|---|---|
| `admins` | Administrator accounts |
| `customers` | Registered customer accounts |
| `categories` | Food menu categories |
| `foods` | Food items and their information |
| `orders` | Customer order records |
| `order_items` | Individual food items associated with orders |
| `reviews` | Customer reviews and ratings |
| `restaurant_settings` | Restaurant configuration and information |
| `operating_hours` | Restaurant opening and closing hours |
| `contact_messages` | Customer inquiries and contact submissions |

The database schema and initial data are provided in:

```text
database/bangla_bites_db.sql
```

---

## 9. Project Directory Structure

The BANGLA BITES project follows a modular directory structure to keep the source code organized, maintainable, and easy to navigate. The main directories and files are arranged as follows:

```text
bangla-bites/
│
├── admin/
│   ├── _init.php
│   ├── categories.php
│   ├── customers.php
│   ├── foods.php
│   ├── index.php
│   ├── login.php
│   ├── logout.php
│   ├── loyalty.php
│   ├── messages.php
│   ├── orders.php
│   ├── reviews.php
│   └── settings.php
│
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── config/
│   └── database.php
│
├── database/
│   └── bangla_bites_db.sql
│
├── includes/
│   ├── footer.php
│   ├── functions.php
│   └── header.php
│
├── .htaccess
├── about.php
├── cart.php
├── checkout.php
├── contact.php
├── index.php
├── location.php
├── login.php
├── logout.php
├── menu.php
├── order-history.php
├── README.md
├── register.php
├── reviews.php
└── setup-admin.php
```

**Directory Overview**

- **admin/** – Contains the administrative dashboard and management modules for categories, customers, food items, orders, reviews, messages, loyalty settings, and restaurant configuration.
- **assets/** – Stores the website's frontend resources, including CSS stylesheets, JavaScript files, and images.
- **config/** – Contains the database connection configuration.
- **database/** – Contains the SQL file used to create and initialize the project database.
- **includes/** – Contains reusable PHP files, including common functions, the website header, and footer.
- **Root PHP files** – Implement the main customer-facing website, including the homepage, menu, shopping cart, checkout, registration, login, order history, reviews, and contact pages.
---

# 10. Security and Data Protection

Security measures are incorporated into the application to reduce common web application vulnerabilities.

# Implemented Security Measures

- Password Hashing: User passwords are stored using PHP's `password_hash()` function.
- Prepared Statements: PDO prepared statements are used for database queries involving user input.
- CSRF Protection: Forms use Cross-Site Request Forgery (CSRF) tokens.
- Server-Side Validation: User-submitted information is validated on the server.
- File Upload Validation: Uploaded images are checked using MIME type and file extension validation.
- Randomized Filenames: Uploaded files use randomized filenames to reduce filename conflicts and predictable file paths.
- Session-Based Authentication: Customer and administrator sessions are separated through role-based authentication checks.
- Access Control: Protected administrative pages require administrator authentication.

# Production Deployment Recommendations

This project is intended primarily for educational and local development purposes.

Before deploying it to a public production server:

1. Enable HTTPS and configure secure session cookies.
2. Create a dedicated database user with restricted privileges.
3. Configure production database credentials securely.
4. Remove installation and setup scripts.
5. Implement SMTP-based password recovery.
6. Configure regular database and file backups.
7. Restrict file upload types, sizes, and execution permissions at the server level.
8. Apply appropriate file and directory permissions.
9. Disable detailed PHP error reporting in production.
10. Review authentication, authorization, session handling, and input validation.

---

# 11. Payment Method

The application uses **Cash on Delivery (COD)** as its sample payment method.
Customers can place orders without requiring an online payment gateway.
No simulated or fake online payment processing is included in the project.

---

# 12. Testing and Verification

After installation, use the following checklist to verify the main application functionalities.

# Database and Installation

   Laragon services start successfully.
   Database SQL file imports successfully.
   Database connection works correctly.
   Homepage loads without PHP errors.
   Navigation links work correctly.

# Customer Functionality

   New customer registration works.
   Customer login and logout work.
   Food categories display correctly.
   Food items and prices display correctly.
   Add-to-cart functionality works.
   Cart quantity updates work correctly.
   Cart item removal works correctly.
   Checkout processes COD orders successfully.
   Order history displays the customer's orders.

# Administrator Functionality

   First administrator account can be created.
   Administrator login and logout work.
   Unauthorized users cannot access protected admin pages.
   Dashboard displays the available management information.
   Food categories can be managed.
   Food items can be added, edited, and deleted.
   Food availability and featured status can be updated.
   Customer orders can be viewed and managed.
   Order statuses can be updated.
   Customer reviews can be approved or rejected.
   Contact messages can be viewed and managed.
   Restaurant settings can be updated.

# Responsive Design and Compatibility

   Website displays correctly on desktop screens.
   Website displays correctly on tablet screens.
   Website displays correctly on mobile screens.
   Forms and navigation remain usable on smaller screens.
   No significant layout or visual errors appear across supported browsers.

---

# 13. Known Limitations

The current project is designed as an educational restaurant management application.

The following limitations should be considered:

- Cash on Delivery is the sample payment method.
- No real online payment gateway is integrated.
- Email-based notifications and password recovery require additional SMTP configuration and implementation.
- The application requires a running local or hosted PHP and MySQL/MariaDB environment.
- Production deployment requires additional server configuration and security testing.

---

# 14. Academic Project Information

Project Name: BANGLA BITES – Authentic Bangladeshi Restaurant in Indonesia
Project Type: Web Programming Final Project
Project Category: Restaurant Website and Management System
Backend: PHP
Database: MySQL / MariaDB
Frontend: HTML5, CSS3, Bootstrap 5, JavaScript
Development Environment: Laragon (Windows)

---

# 15. License and Usage

This project was developed for educational purposes as part of my Web Programming course.
It demonstrates the practical implementation of PHP-based web development, relational database management, authentication, CRUD operations, session management, and responsive website design.
The project only used for learning, demonstration, and academic evaluation.
