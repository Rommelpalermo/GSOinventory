# GSO Equipment Inventory & Borrowing System

A web-based General Services Office (GSO) Equipment Inventory and Borrowing Management System built from scratch for **Trimex Colleges Inc.** using modular **PHP 8 + MySQL (PDO)** and **Vanilla HTML/CSS/ES6 JavaScript**.

## Aligned Objectives & Scope

1. **Add, Edit, Mark Obsolete & Delete Inventory Items** — Full MySQL CRUD with beginning inventory, reorder levels, stock tracking, obsolete flagging, and permanent deletion of obsolete/unused items.
2. **Live Search & Filtering** — Real-time search across equipment (name, code, category, location), borrowing records, and user accounts.
3. **Admin & User Management** — Role-based access control for **Admin**, **Staff**, **Faculty**, and **Student** accounts, with full Admin CRUD (view, create, update, activate/deactivate, delete).
4. **Borrowing & Return Monitoring** — Complete transaction lifecycle: request submission, admin/staff approval & release, live stock deduction, overdue detection, return recording with condition tracking, and automatic stock restoration.
5. **Email Notifications** — Built-in SMTP mailer (TLS/SSL/AUTH LOGIN) configurable from the Admin panel, plus a persistent **Email Outbox Log** with HTML preview for local testing and defense demos. Triggers automated emails on registration, borrowing submission, approval/release, rejection, return confirmation, and overdue reminders.
6. **Public Web Registration & Login** — Students and faculty can register directly on the web portal and log in using their email address or ID number.
7. **Inventory & Borrowing Reports** — Database-backed Inventory Stock Register, condition breakdown, Low-Stock/Reorder list, Obsolete Equipment list, Borrowing & Return activity report, formal print layout, and CSV exports.

> **Delimitations respected:** Browser-only web application, email-only notifications (no SMS), no Purchase Orders / financial payment processing / payroll, and scoped strictly to Trimex Colleges Inc. General Services Office inventory.

## Requirements

- XAMPP for Windows (Apache + MySQL + PHP 8.x with PDO MySQL)
- Modern web browser

## Quick Start (XAMPP)

1. Place the project folder inside `C:\xampp\htdocs\GSO\GSO2\GSOinventory`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open `http://localhost/GSO/GSO2/GSOinventory/` in your browser.
4. On the first API call, the backend automatically creates/migrates the `gsoinventory` database, tables, default accounts, and sample equipment items.

## Default Accounts (Password: `dikoalam`)

| Role | Name | Email | ID Number |
| --- | --- | --- | --- |
| **Admin** | Mhel Palermo | `mhelpalermo90@gmail.com` | `GSO-ADMIN-001` |
| **Staff** | Maria Santos | `maria.santos@trimex.edu.ph` | `GSO-2026-001` |
| **Faculty** | Prof. Carlos Reyes | `carlos.reyes@trimex.edu.ph` | `FAC-2026-001` |
| **Student** | Juan Dela Cruz | `juan.delacruz@trimex.edu.ph` | `STU-2026-001` |

## Project Structure

```text
GSOinventory/
├── index.html                    # Main web interface (Auth Portal + Role-Based Dashboard)
├── api.php                       # JSON API front controller
├── backend/
│   ├── config.php                # Database & default mail configuration
│   ├── database.php              # PDO connection, auto-schema migration & seeding
│   ├── helpers.php               # Sessions, RBAC helpers, JSON responses, notifications
│   ├── mailer.php                # Built-in SMTP client (STARTTLS/SSL) + Email Outbox Logger
│   └── handlers/
│       ├── auth.php              # Login, public registration, logout, profile & password
│       ├── users.php             # Admin CRUD for Admins, Staff, Faculty & Students
│       ├── items.php             # Inventory CRUD, search/filter, obsolete & delete
│       ├── borrowings.php        # Dashboard stats, request/approve/release/return/remind
│       ├── reports.php           # Live Inventory & Borrowing reports + CSV downloads
│       └── notifications.php     # In-app notifications, Email Logs & SMTP settings
└── assets/
    ├── css/styles.css            # Responsive institutional styling & formal print layout
    └── js/
        ├── api.js                # Shared API client, state & UI utilities
        ├── auth.js               # Login, Registration & Account Settings
        ├── catalog.js            # Inventory Catalog & Item Management
        ├── borrowings.js         # Borrowing Requests, Approvals & Returns
        ├── users.js              # Admin User Management
        ├── reports.js            # Inventory & Borrowing Reports
        ├── notifications.js      # Notifications, Email Preview & SMTP Settings
        └── app.js                # Router, RBAC navigation & Dashboard
```

## Configuring Real SMTP Email Delivery

By default, every email notification is rendered and saved in **Notifications & Email → Email Outbox Logs** (Admin view) so demos and local testing work without an internet mail relay.

To send live emails (e.g., via Gmail App Password):
1. Sign in as **Admin**.
2. Go to **Notifications & Email → SMTP Email Settings**.
3. Enable **live SMTP email delivery**, enter `smtp.gmail.com`, port `587`, `STARTTLS`, your Gmail address, and your Google App Password.
4. Click **Save SMTP Settings** and use **Send Test Email** to verify delivery.
