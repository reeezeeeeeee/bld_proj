# Blood Donation Tracker

A complete web-based system to manage blood donors, track donations, check eligibility, schedule appointments, and connect donors with patients who need blood.

## Tech Stack

| Layer    | Technology            |
| -------- | --------------------- |
| Frontend | HTML, CSS, JavaScript |
| Backend  | PHP                   |
| Database | MySQL                 |

## Features

- **User Registration & Login** — Donors register with personal details and blood group; secure login with bcrypt-hashed passwords.
- **Donor Profile Management** — Update profile, toggle Active/Inactive status.
- **Donation History** — Full history per donor with hospital name and remarks.
- **Eligibility Check** — Automatic 90-day rule calculation showing next eligible date.
- **Appointment Scheduling** — Book, view, and cancel donation appointments.
- **Blood Request System** — Patients/hospitals submit requests with urgency levels.
- **Donor Search** — Find active and eligible donors by blood group and city.
- **Admin Dashboard** — Manage donors, requests, appointments, donations, and generate reports.

## Project Structure

```
project_blood/
├── config/
│   └── database.php          # DB connection
├── includes/
│   ├── auth.php              # Session & auth helpers
│   ├── header.php            # Shared header/nav
│   └── footer.php            # Shared footer
├── assets/
│   ├── css/style.css         # Stylesheet
│   └── js/main.js            # Client-side JS
├── sql/
│   └── schema.sql            # Database schema
├── donor/
│   ├── dashboard.php         # Donor dashboard
│   ├── profile.php           # Edit profile
│   ├── history.php           # Donation history
│   ├── appointments.php      # View appointments
│   └── book_appointment.php  # Book appointment
├── admin/
│   ├── includes/
│   │   ├── admin_header.php
│   │   └── admin_footer.php
│   ├── login.php             # Admin login
│   ├── logout.php
│   ├── dashboard.php         # Admin dashboard
│   ├── donors.php            # Manage donors
│   ├── donations.php         # Manage donation records
│   ├── appointments.php      # Manage appointments
│   ├── requests.php          # Manage blood requests
│   └── reports.php           # Reports & statistics
├── index.php                 # Home page
├── register.php              # Donor registration
├── login.php                 # Donor login
├── logout.php
├── search.php                # Find donors
├── blood_request.php         # Submit blood request
├── setup.php                 # One-time setup (delete after use)
└── README.md
```

## Installation

### Prerequisites

- PHP 7.4+ (with `mysqli` extension)
- MySQL 5.7+ / MariaDB
- Apache or any web server with PHP support (e.g., XAMPP, WAMP, MAMP)

### Steps

1. **Copy the project** into your web server root:

   ```
   Copy project_blood/ → C:\xampp\htdocs\project_blood\   (XAMPP example)
   ```

2. **Create the database** — import the SQL schema:

   ```
   mysql -u root -p < sql/schema.sql
   ```

   Or open phpMyAdmin and import `sql/schema.sql`.

3. **Configure database credentials** in `config/database.php` if needed (default: `root` with no password).

4. **Run the setup script** to create the admin account:

   ```
   http://localhost/project_blood/setup.php
   ```

5. **Delete `setup.php`** after running it.

6. **Access the application**:
   - Home: `http://localhost/project_blood/`
   - Donor Login: `http://localhost/project_blood/login.php`
   - Admin Login: `http://localhost/project_blood/admin/login.php`

### Default Admin Credentials

| Field    | Value    |
| -------- | -------- |
| Username | admin    |
| Password | admin123 |

## Database Schema

| Table              | Purpose                         |
| ------------------ | ------------------------------- |
| `admins`           | Admin accounts                  |
| `donors`           | Registered blood donors         |
| `donation_history` | Records of past donations       |
| `appointments`     | Scheduled donation appointments |
| `blood_requests`   | Blood requests from patients    |

## Key Logic

- **Eligibility**: A donor must wait **90 days** after their last donation. The system auto-computes this and shows eligibility status + next available date.
- **Donor Search**: Only **Active** donors who are **eligible** (90-day rule met) appear in search results.
- **Appointment → History**: When an admin marks an appointment as "Completed", a donation history record is automatically created.
