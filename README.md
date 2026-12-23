# WarrantyDesk: Warranty and Service Management System

A role-based web application that follows a product's warranty from the sale to the finished repair. Officers register warranties, customers submit claims, the administrator assigns each claim, and technicians record the repair.

Built in plain PHP (no framework) with a hand-written MVC structure, as a four-person project for **CSC 3215 Web Technologies** at American International University-Bangladesh (AIUB).

**Stack:** PHP 8 · MySQL / MariaDB · JavaScript (no libraries) · HTML5 · CSS3 · XAMPP

![Administrator dashboard](docs/screenshots/admin-dashboard.png)

## Contents

- [The problem](#the-problem)
- [Features by role](#features-by-role)
- [Screenshots](#screenshots)
- [How a claim moves through the system](#how-a-claim-moves-through-the-system)
- [Architecture](#architecture)
- [Database](#database)
- [Security](#security)
- [AJAX, sessions and cookies](#ajax-sessions-and-cookies)
- [Run it locally](#run-it-locally)
- [Team](#team)
- [Known limitations](#known-limitations)

## The problem

When warranties are kept on paper, a lost receipt can mean a lost warranty. The shop cannot easily see what is about to expire, and the customer cannot see what is happening to a repair. WarrantyDesk keeps the product, the warranty period, the claim and the repair history in one place, and shows each person only the part they need.

## Features by role

| Role | What they can do |
|---|---|
| **Administrator** | Manage staff accounts and the product catalogue, assign claims to technicians, view and print system reports |
| **Sales & Warranty Officer** | Find customers, register warranties, print warranty certificates, view sales reports |
| **Service Technician** | See assigned jobs, record diagnosis, repair and parts used, move a claim to its next status |
| **Customer** | Register, view and search their own warranties, submit claims, follow the service history |
| **Visitor** | Check whether a warranty is valid by serial number, without logging in and without seeing customer data |

Warranty status is calculated from today's date, never stored, so it cannot go out of date:

| Status | Rule |
|---|---|
| Active | More than 30 days left |
| Expiring Soon | 0 to 30 days left |
| Expired | The expiry date has passed |

## Screenshots

| Claims queue (administrator) | System reports (administrator) |
|---|---|
| ![Claims queue](docs/screenshots/admin-claims-queue.png) | ![Reports](docs/screenshots/admin-reports.png) |

| Live search suggestions (AJAX) | Live duplicate-email check (AJAX) |
|---|---|
| ![Search suggestions](docs/screenshots/ajax-search-suggestions.png) | ![Email check](docs/screenshots/ajax-email-check.png) |

| Officer dashboard | Warranty certificate |
|---|---|
| ![Officer dashboard](docs/screenshots/officer-dashboard.png) | ![Certificate](docs/screenshots/officer-certificate.png) |

| Technician dashboard | Service log |
|---|---|
| ![Technician dashboard](docs/screenshots/technician-dashboard.png) | ![Service log](docs/screenshots/technician-service-log.png) |

| Customer dashboard | Claim tracking |
|---|---|
| ![Customer dashboard](docs/screenshots/customer-dashboard.png) | ![Customer claims](docs/screenshots/customer-claims.png) |

## How a claim moves through the system

```mermaid
stateDiagram-v2
    [*] --> Pending: customer submits a claim
    Pending --> Pending: admin assigns a technician
    Pending --> InService: technician starts work
    InService --> Repaired
    InService --> Replaced
    InService --> Rejected: reason is required
    Repaired --> Delivered
    Replaced --> Delivered
    Rejected --> [*]
    Delivered --> [*]
    InService: In Service
```

The server enforces these steps. A technician cannot skip from *Pending* to *Delivered*, even by editing the form in the browser.

## Architecture

Every request enters through `index.php`, which looks up the page name in a fixed list of routes.

```mermaid
sequenceDiagram
    participant B as Browser
    participant R as index.php (router)
    participant C as Controller
    participant M as Model
    participant D as MySQL
    participant V as View
    B->>R: index.php?page=admin_users
    R->>C: AdminController users()
    C->>C: check login and role
    C->>M: allStaff()
    M->>D: SQL query
    D-->>M: rows
    M-->>C: result
    C->>V: render admin/users
    V-->>B: HTML
```

```
warranty-system/
├── index.php        Router: page name -> controller method
├── controllers/     Login checks, form validation, redirects
├── models/          All SQL queries
├── views/           HTML, grouped by role, plus shared layouts
├── includes/        Database connection, login check, helper functions
├── js/              Form checks, table filters, AJAX
├── css/             Shared styles and one file per area
├── database/        schema.sql and seed.sql
├── images/          Default images
├── uploads/         Profile photos
└── docs/            Screenshots
```

**Design choices**

- **One model per role.** Four people worked in parallel, so each member's queries stay in one file.
- **Post/Redirect/Get.** After saving, the server redirects, so refreshing the page does not save the form twice.
- **Validation in two places.** JavaScript gives quick feedback; PHP checks everything again, because browser checks can be bypassed.
- **Transactions.** Saving a service log and changing the claim status happen together or not at all.

## Database

Five tables linked by foreign keys.

```mermaid
erDiagram
    users ||--o{ warranties : "owns / registers"
    products ||--o{ warranties : "covered by"
    warranties ||--o{ claims : "has"
    users ||--o{ claims : "submits / is assigned"
    claims ||--o{ service_logs : "has"
    users ||--o{ service_logs : "writes"

    users {
        int user_id PK
        string full_name
        string email UK
        string password_hash
        enum role
        enum account_status
    }
    products {
        int product_id PK
        string name
        string model UK
        decimal price
        int default_warranty_months
    }
    warranties {
        int warranty_id PK
        int customer_id FK
        int product_id FK
        int created_by FK
        string serial_number UK
        date purchase_date
        date expiry_date
    }
    claims {
        int claim_id PK
        int warranty_id FK
        int customer_id FK
        int assigned_technician_id FK
        enum status
    }
    service_logs {
        int log_id PK
        int claim_id FK
        int technician_id FK
        string diagnosis
        string repair_action
    }
```

A product that is used by a warranty cannot be deleted.

## Security

| Risk | What the project does |
|---|---|
| SQL injection | User input goes to the database through prepared statements |
| Cross-site scripting | Output is escaped with `htmlspecialchars()`; AJAX suggestions are added with `textContent` |
| Stolen passwords | Stored with `password_hash()`, checked with `password_verify()` |
| Session fixation | A new session ID is created at login |
| Opening another role's page | Protected pages check the login and role on the server |
| Seeing another customer's data | Customer queries are limited to the logged-in customer's ID |
| Unsafe uploads | Profile photos are limited to 2 MB and their real file type is checked |
| Cross-site request forgery | Tokens on the customer, technician, profile and password forms (see [limitations](#known-limitations)) |

## AJAX, sessions and cookies

- **AJAX** updates part of a page without a reload: duplicate-email check, admin search suggestions, officer customer search, serial number check, and customer warranty search. The server answers in JSON. The admin requests wait until typing stops, so the server is not called for every letter.
- **Sessions** hold the logged-in user's ID, name and role, and one-time success messages.
- **Cookies** remember the login email for 30 days when "Remember me" is ticked. The password is never stored in a cookie.

## Run it locally

You need [XAMPP](https://www.apachefriends.org/) with PHP 8.

1. **Get the code** into the XAMPP web folder (`/opt/lampp/htdocs` on Linux, `C:\xampp\htdocs` on Windows, `/Applications/XAMPP/htdocs` on macOS):

   ```bash
   git clone https://github.com/Alif-Rijon/warranty-system.git
   ```

2. **Start** Apache and MySQL in XAMPP.

3. **Create the database.** In phpMyAdmin (`http://localhost/phpmyadmin`), open **Import** and import `database/schema.sql` first, then `database/seed.sql`.
   Importing `schema.sql` again deletes all existing data.

4. **Check the connection settings** in `includes/config.php`. The defaults match a new XAMPP installation (user `root`, empty password).

5. **Allow photo uploads** (Linux and macOS, local use only):

   ```bash
   chmod 777 uploads
   ```

6. **Open** `http://localhost/warranty-system/`

### Demo accounts

Sample data for local testing. Every password is `123456`.

| Role | Email |
|---|---|
| Administrator | `admin@warrantydesk.com` |
| Officer | `officer@warrantydesk.com` |
| Technician | `technician@warrantydesk.com` |
| Customer | `customer@warrantydesk.com` |

To try the public check, use serial number `SN-2026-004821`.

## Team

| Member | Area |
|---|---|
| **Md. Rijon Sikder** ([@Alif-Rijon](https://github.com/Alif-Rijon)), group leader | Administrator module, login and logout, database schema and sample data, landing page |
| **Humaira Hossain** | Sales & Warranty Officer module |
| **Arizit Chaki Artha** | Service Technician module, profile, change password, forgot password |
| **ahnafzawad111-coder** | Customer module, registration, public warranty check |

## Known limitations

- Administrator, officer and login forms do not have CSRF tokens yet.
- There is no email sending, so a forgotten password is reset by the administrator.
- Two database APIs are used (mysqli and PDO) because modules were developed separately. Moving to one would be cleaner.
- There are no automated tests in the repository.
- It is configured for local use. Before going online it would need HTTPS, a database user with limited rights, and the demo accounts removed.
