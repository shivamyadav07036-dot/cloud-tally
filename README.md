# Cloud-Tally

**Smart Accounting. Simple Business.**

Cloud-Tally is a multi-company accounting and GST compliance web application built with **PHP (PDO)**, **MySQL**, **Bootstrap 5**, **Chart.js**, and **Font Awesome**.

---

## Implemented Modules

- **Landing Page** (`index.php`) — Product overview and entry point
- **Authentication** (`auth/`) — Registration, login, logout, forgot password, CSRF protection & session guards
- **Dashboard** (`dashboard/`) — KPI summary cards, monthly cash-flow & category charts, stock alerts
- **Company Management** (`company/`) — Multi-company profiles and instant company switching
- **Accounting & Books** (`accounting/`) — Account groups, ledgers, day book, and double-entry journal vouchers
- **Sales & Invoicing** (`sales/`) — GST invoices (CGST/SGST/IGST), printable vouchers, payment receipts
- **Purchases** (`purchases/`) — Supplier bills, input tax credit tracking, outward supplier payments
- **Parties Directory** (`customers/`) — Customers & suppliers with automatic ledger creation and history
- **Inventory & Stock** (`inventory/`) — Products & services catalog, HSN/SAC codes, stock adjustments
- **Banking & Cash** (`banking/`) — Bank/cash registers and contra fund transfers
- **GST Compliance** (`gst/`) — Tax overview, GSTR-1 outward summary, GSTR-2 ITC summary, GSTR-3B computation
- **Financial Reports** (`reports/`) — Reports center, Profit & Loss statement, Balance Sheet
- **Database Installer** (`database/install.php`, `database.sql`) — 16-table schema with demo seed data

---

## Local Setup (XAMPP)

1. Install **XAMPP** and start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Place this repository inside `C:\xampp\htdocs\cloud-tally\`.
3. Open the 1-click installer in your browser:
   - `http://localhost/cloud-tally/database/install.php`
   - Or manually import `database.sql` / `database/cloud_tally.sql` into phpMyAdmin (`cloud_tally` database).
4. Configure `config/config.php` if your MySQL credentials differ from XAMPP defaults (`localhost`, user `root`, empty password).
5. Open `http://localhost/cloud-tally/` in your browser.

### Demo Credentials (Seeded Data)

| Role | Email | Password |
| :--- | :--- | :--- |
| Admin | `demo@cloudtally.com` | `Admin@123` |
| Accountant | `accountant@cloudtally.com` | `Admin@123` |
