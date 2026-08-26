# Pet Care Management System

## Project Overview

Pet Care Management System is a PHP and MySQL web application for managing pet-care services and a small pet-products store. It provides customer-facing pages for accounts, pets, appointments, shopping, and orders, alongside a separate administrator area for managing the platform's core records.

## Key Features

- User registration, login, and email-based OTP verification
- Pet profile creation, editing, and image uploads
- Service browsing and appointment scheduling
- Product browsing, session-based cart management, checkout, and order history
- User profile and appointment management
- Administrator dashboard with operational summaries and charts
- Administration of users, pets, services, products, appointments, and orders
- Administrative reports page

## User and Admin Functionality

### Users

- Create an account and sign in
- Receive an OTP email during the login flow
- Manage profile details and pets
- Browse pet-care services and schedule appointments
- Browse products, add them to a cart, complete checkout, and view orders
- View appointments and order history

### Administrators

- Sign in through the separate admin login page
- View dashboard counts, recent activity, and charts
- Manage users, pets, services, and products
- Create, update, and delete appointments
- Review and manage orders
- Access the reports page

## Technologies / Tech Stack

- PHP
- MySQL with the `mysqli` extension
- HTML, CSS, and JavaScript
- PHPMailer for SMTP email delivery
- Chart.js for dashboard/report charts
- SweetAlert2 for selected administrative interfaces
- Font Awesome and Google Fonts, loaded from CDNs
- Apache and MySQL, such as those provided by XAMPP

## Project Structure

```text
.
├── assets/
│   ├── admin/                 # Admin login, dashboard, management, and reports pages
│   └── images/                # Static product and site images
├── PHPMailer2/                # PHPMailer library files used for OTP email
├── uploads/
│   ├── products/              # Product images
│   └── pet_images/            # Runtime user-uploaded pet images (ignored by Git)
├── .env.example               # Safe SMTP configuration template
├── config.php                 # Local environment configuration loader
├── index.php                  # Application home page
├── login.php                  # User login and OTP email flow
├── registration.php           # User registration
├── services.php               # Service browsing
├── schedule.php               # Appointment scheduling
├── store.php                  # Product store
├── cart.php / checkout.php    # Cart and checkout flow
└── my_*.php, profile.php, add_pet.php, edit_pet.php
                              # User account, pet, appointment, and order pages
```

## Requirements / Prerequisites

- PHP with the `mysqli` extension enabled
- MySQL or MariaDB
- Apache web server
- A local SMTP account configured for PHPMailer if OTP emails are required
- Internet access for the CDN-hosted fonts, icons, charts, and alerts used by the interface

## Installation and Setup

1. Place the project folder inside your Apache document root (for example, XAMPP's `htdocs` directory).
2. Start Apache and MySQL.
3. Create the application's database as described below.
4. Create a local `.env` file from `.env.example` and provide your own SMTP settings.
5. Confirm that the web server can write to `uploads/pet_images/` when pet image uploads are used.

## Database Setup

The application connects to a database named `pet_care_db`.

Create this database and the tables used by the application:

- `admins`
- `appointments`
- `orders`
- `order_items`
- `otp_verify`
- `pets`
- `products`
- `services`
- `users`

The repository intentionally excludes the project's existing SQL dump because it contains seeded and personal data. For a public deployment, use a separately maintained, sanitized schema-only database export or create the schema locally without importing private user data.

## Configuration / `.env` Setup

1. Copy `.env.example` to a new local file named `.env`.
2. Set the SMTP host, port, encryption method, username, password, sender email, and sender name for your own mail account.
3. Keep `.env` private. It is excluded by `.gitignore` and must never be committed.

`login.php` reads these values through `config.php` when it sends login OTP emails. The repository includes only placeholder values in `.env.example`.

## How to Run the Project

1. With Apache and MySQL running, open the project from your local server.
2. Visit `index.php` to access the public site.
3. Use `registration.php` to create a user account, then sign in through `login.php`.
4. Open `assets/admin/admin_login.php` for the administrator sign-in page.

## Login Information

No login credentials, OTPs, API keys, SMTP credentials, or private data are included in this repository.

- **User access:** Create a local user account through the registration page.
- **Admin access:** Create or configure a local administrator record in the `admins` table using credentials you control.
- **OTP email:** Configure your own SMTP account in the local `.env` file.

## Screenshots

Add portfolio screenshots here after capturing them from a local, sanitized setup.

| Screen | Placeholder |
| --- | --- |
| Home page | `docs/screenshots/home.png` |
| Services page | `docs/screenshots/services.png` |
| Store page | `docs/screenshots/store.png` |
| User dashboard/profile | `docs/screenshots/user-dashboard.png` |
| Admin dashboard | `docs/screenshots/admin-dashboard.png` |

Do not include screenshots containing real names, email addresses, phone numbers, OTPs, or credentials.

## Future Improvements

- Centralize database configuration outside individual page files.
- Use prepared statements consistently for database queries.
- Add server-side validation and more comprehensive upload controls.
- Add automated tests and database migrations.
- Provide a sanitized schema and demo-data setup for contributors.
- Add a documented production deployment workflow.

## Author

**Namrata Dave**


