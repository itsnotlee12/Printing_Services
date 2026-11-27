# Printing Services Management System

A comprehensive web-based **Printing Services Management System** built to streamline online print ordering, custom file uploads, pickup scheduling, and print job workflow management for both customers and administrators.

---

## System Overview

The **Printing Services Management System** provides an end-to-end platform connecting printing service providers with businesses and individual customers. Customers can browse printing products (business cards, flyers, brochures, posters, and custom print materials), specify custom print instructions, schedule convenient store pickup dates and times, upload print-ready artwork or documents, and receive automated email confirmations. Administrators and staff can manage product catalogs, track customer orders, oversee payment statuses, and coordinate active print jobs from a centralized dashboard.

---

## Main Benefits

- **Streamlined Order & Print Workflow:** Centralizes everything from customer order placement and file submission to print job assignment and completion tracking.
- **Automated Customer Notifications:** Integrated SMTP email delivery (via PHPMailer) sends detailed HTML order confirmations with scheduled pickup reminders.
- **Convenient Pickup Scheduling:** Built-in date and time slot validation ensures orders are scheduled within business operating hours.
- **Centralized File Management:** Securely validates and links uploaded customer design files (PDF, JPG, PNG, GIF, DOC, DOCX) directly to specific order items.
- **Real-Time Operational Visibility:** Provides administrators with instant metrics on total orders, pending tasks, revenue, registered customers, and active print queues.

---

## System Features

### Client Portal (`/client`)
- **Interactive Product Catalog:** Browse featured and categorized printing products (Stationery, Marketing, Signage, Business, Large Format, Custom) with search and category filtering.
- **Product Customization & Cart Management:** Select quantities, add custom printing instructions, and manage shopping cart items dynamically.
- **Pickup Scheduling & Checkout:** Schedule pickup dates (up to 14 days ahead, excluding Sundays) and select available time slots during checkout.
- **Design File Uploads:** Upload print-ready documents and artwork (up to 10 MB per file; supports PDF, JPEG, PNG, GIF, DOC, DOCX) linked directly to order items.
- **Automated Email Confirmations:** Receive rich HTML order confirmation emails with order summaries, itemized breakdowns, and pickup instructions.
- **Order Tracking & Account Management:** View order history, check real-time order and print statuses, update profile details, and manage account passwords.
- **Contact & Inquiry Portal:** Submit customer inquiries directly through the integrated contact form.

### Admin Dashboard (`/admin`)
- **Executive Dashboard:** Overview of key performance indicators including Total Orders, Pending Orders, Total Revenue, Registered Users, and Active Print Jobs.
- **Order & Payment Management:** View detailed customer order records, download customer-uploaded print files, and update order and payment statuses (`pending`, `processing`, `completed`, `cancelled`, `paid`, `unpaid`).
- **Print Job Queue Management:** Generate print jobs from processing orders, assign staff/administrators, and track start/completion timestamps across job states.
- **Product & Inventory Management:** Add, edit, activate/deactivate, and categorize printing products with image upload support and per-product sales analytics.
- **Role-Based Access Control:** Supports administrator and staff login roles.

---

## Technology Stack

- **Backend:** PHP (PDO Database Abstraction, Session Authentication, PHPMailer `^6.10` via Composer)
- **Frontend:** HTML5, CSS3 (Custom Responsive Styling, Font Awesome 6.4.0 Icons), JavaScript (Vanilla ES6)
- **Database:** MySQL / PostgreSQL (Relational database schema with PDO prepared statements)
- **Dependency Management:** Composer

---

## Project Structure

```text
Printing_Services/
├── admin/                  # Administrator & staff portal (dashboard, orders, products, print jobs)
├── assets/
│   ├── css/                # Client (style.css) and Admin (admin.css) stylesheets
│   ├── images/             # Public product images and system assets
│   ├── js/                 # Client (main.js) and Admin (admin.js) scripts
│   └── videos/             # Landing page hero background video
├── client/                 # Customer-facing portal (catalog, cart, checkout, upload, orders)
├── config/                 # Database connection, application configuration, and environment loader
├── database/               # SQL schema and pickup scheduling migration scripts
├── includes/               # Reusable headers, footers, helper functions, and FileUploader class
├── uploads/
│   └── files/              # Directory for customer-uploaded printing files (excluded from Git)
├── .env.example            # Template for environment variables
├── .gitignore              # Git exclusion rules
├── composer.json           # PHP dependencies (PHPMailer)
└── README.md               # Project documentation
```

---

## Installation Instructions

### Prerequisites
- **PHP** 8.0 or higher (with `pdo`, `openssl`, and `mbstring` extensions enabled)
- **Composer** (for installing PHP dependencies)
- **Database Server:** MySQL / MariaDB or PostgreSQL
- **Web Server:** Apache or Nginx (e.g., XAMPP, WAMP, Laragon, or local PHP server)

### Steps

1. **Clone the Repository**
   ```bash
   git clone https://github.com/itsnotlee12/Printing_Services.git
   cd Printing_Services
   ```

2. **Install Composer Dependencies**
   ```bash
   composer install
   ```

3. **Configure Web Server**
   - Place the project folder inside your web server's document root (e.g., `htdocs/Printing_Services` or `www/Printing_Services`).
   - Ensure the `uploads/files/` and `assets/images/products/` directories have write permissions.

---

## Database Setup

1. Create a new database named `printing_services` in your database server.
2. Import the base database schema and initial sample data from [`database/database.sql`](database/database.sql):
   - Creates core tables: `users`, `administrators`, `products`, `orders`, `order_items`, `files`, `cart`, `cart_items`, `payment`, and `print_jobs`.
   - Seeds default product catalog items and sample administrator/staff accounts.
3. Import the pickup scheduling migration script from [`database/pickup.sql`](database/pickup.sql):
   - Adds the `pickup_datetime` column and performance indexes to the `orders` and `payment` tables.

### Default Demo Accounts (from `database.sql`)
| Role | Username | Default Password |
| :--- | :--- | :--- |
| **Administrator** | `admin` | `admin123` |
| **Staff** | `staff` | `staff123` |

---

## Environment Configuration

1. Copy the example environment file to create your active configuration file:
   ```bash
   cp .env.example config/.env
   ```
   *(Note: The system supports loading environment variables from either `config/.env` or `.env` in the project root.)*

2. Open `config/.env` and update the placeholder values with your actual database and SMTP credentials:
   ```ini
   # Database Configuration
   DB_HOST=localhost
   DB_NAME=printing_services
   DB_USER=your_db_username
   DB_PASSWORD=your_db_password

   # Email Configuration (SMTP)
   SMTP_HOST=smtp.gmail.com
   SMTP_PORT=587
   SMTP_USERNAME=your_email@example.com
   SMTP_PASSWORD=your_app_password
   SMTP_FROM_EMAIL=noreply@yourstore.com
   SMTP_FROM_NAME=Printing Services
   SMTP_REPLY_TO=info@yourstore.com
   SMTP_ENCRYPTION=tls

   # Application Settings
   APP_DEBUG=false
   APP_TIMEZONE=Asia/Manila
   ```

3. Access the application in your browser:
   - **Client Portal:** `http://localhost/Printing_Services/client/index.php`
   - **Admin Dashboard:** `http://localhost/Printing_Services/admin/login.php`

---

## Product Visuals & System Assets

The system includes sample product visuals located in `assets/images/`:

| Business Cards | Flyers | Brochures | Posters |
| :---: | :---: | :---: | :---: |
| ![Business Cards](assets/images/business_cards.jpg) | ![Flyers](assets/images/flyers.jpg) | ![Brochures](assets/images/brochures.jpg) | ![Posters](assets/images/posters.jpg) |
