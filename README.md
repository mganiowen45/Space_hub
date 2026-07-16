# Office Space Hub

Office Space Hub is a plain PHP 8 and MySQL office-space booking system converted from the original static frontend prototype. It runs locally in XAMPP and demonstrates customer bookings, owner workspace management, administrator approvals, room dimensions, image uploads, reviews, notifications, contact messages, and simulated payments.

## Technology

- Plain PHP 8+
- MySQL or MariaDB
- PDO prepared statements
- PHP sessions
- HTML5, CSS3, vanilla JavaScript
- Font Awesome icons via CDN

No Laravel, Symfony, React, Vue, Node.js, or real payment provider is used.

## Installation With XAMPP

1. Copy this folder to `C:\xampp\htdocs\space_hub`.
2. Start Apache and MySQL from XAMPP Control Panel.
3. Open phpMyAdmin and import `database/office_space_hub.sql`.
4. Confirm database settings in `config/database.php`.
   - Host: `localhost`
   - Database: `office_space_hub`
   - Username: `root`
   - Password: empty by default in XAMPP
5. Open `http://localhost/space_hub/index.php`.

The `.htaccess` file makes old `.html` links redirect to the new PHP pages, and `DirectoryIndex` prefers `index.php`.

## Demo Accounts

| Role | Email | Password |
| --- | --- | --- |
| Administrator | `admin@officespacehub.test` | `Admin123` |
| Workspace owner | `owner@officespacehub.test` | `Password123` |
| Customer | `customer@officespacehub.test` | `Password123` |
| Suspended user | `suspended@officespacehub.test` | `Password123` |

Users can register only as `customer` or `owner`. Administrators are seeded through SQL.

## Main Features

- Real registration and login with `password_hash()` / `password_verify()`
- Role-based authorization for customer, owner, and admin pages
- CSRF protection on state-changing forms
- Database-backed workspace search and filtering
- Workspace CRUD for owners and admins
- Owner-only workspace ownership checks
- Required room dimensions with server-side area calculation
- Multiple workspace image uploads with file type and MIME validation
- Admin approve, reject, suspend, and reactivate actions
- Customer favourites in MySQL
- Availability blocking and overlapping booking prevention
- Secure server-side booking price calculation
- Demo payment validation for card, mobile money, and PayPal
- Printable receipts
- Customer booking cancellation
- Reviews only for completed bookings
- Database-backed notifications
- Contact form saved to MySQL
- Seed data with users, owners, workspaces, bookings, payments, reviews, and notifications

## Simulated Payments

Payments are demonstration-only. The system validates method-specific fields and records a payment reference, provider, masked account, amount, status, and date. It never stores full card numbers, CVV, mobile-money PINs, or PayPal passwords. No real funds are transferred.

Useful demo card number: `4242424242424242`, any future expiry year, and a 3-digit CVV.

## Folder Structure

```text
config/          Database and app configuration
includes/        Auth, CSRF, validation helpers, and shared layout
database/        SQL schema and seed data
uploads/         Workspace and profile upload folders
assets/          Small vanilla JavaScript helpers
admin.php        Administrator dashboard
owner.php        Owner dashboard
dashboard.php    Customer dashboard
```

## Security Measures

- PDO prepared statements
- Password hashing
- Session ID regeneration on login
- Role checks on protected pages
- Ownership checks for workspace edits and deletes
- CSRF token validation
- Output escaping with `htmlspecialchars`
- Server-side validation for forms, prices, dates, dimensions, and payment fields
- File upload extension and MIME checks
- No localStorage authentication
- No trusted hidden prices or totals

## Student Project Limitations

- Email verification and password reset are not implemented.
- Payment gateway integration is intentionally simulated.
- Charts are represented through database statistics rather than a charting library.
- Image deletion and primary image switching can be extended later.
- The project assumes a local XAMPP environment and default root MySQL credentials.

# Space_hub
online marketplace where people can discover and book commercial working spaces.
