# Hospital Management System (Core PHP)

A comprehensive, role-based Hospital Management System built with **Core PHP and MySQL**. All features listed below are fully implemented.

---

## ✅ Implemented Features

### 👑 Superadmin
- **Analytics Dashboard**: Stat cards + Chart.js revenue & department-wise appointment charts
- **User Management**: Add/edit/delete doctors, patients, receptionists with leave approval
- **Department & Ward Management**: Add/edit departments; add wards with auto-created beds
- **Inventory / Pharmacy**: Add medicines/equipment/supplies, restock with alerts for low stock, CSV export
- **Financial Reports**: Monthly revenue chart, bills table, CSV export
- **Audit Logs**: Full timestamped trail of all system actions, searchable, CSV export

### 👨‍⚕️ Doctor
- **Appointment Management**: View & update appointment status (Confirm/Cancel/Complete)
- **Prescription Generator**: Create multi-medicine prescriptions, professional **print view**
- **Lab Requests**: Order lab tests for patients, view report upload status
- **Schedule & Leave Management**: Set weekly hours, request leave (notifies admin)

### 🧑‍🤝‍🧑 Patient
- **Enhanced Appointment Booking**: Book by specialty & department
- **My Appointments**: View all appointments, cancel pending ones, **join video link**
- **My Bills**: View all bills with status (Pending/Paid)
- **Document Vault**: Download prescriptions (print view) & lab reports

### 💁‍♀️ Receptionist
- **Queue Management**: Issue tokens, live "Now Serving" board, call/done/skip controls
- **Bed Allocation**: Assign patients to beds, discharge, maintenance toggle
- **Integrated Billing**: Create bills with multiple item categories, mark as paid
- **Visitor Management**: Check-in/checkout with relationship & purpose logging
- **Patient Management**: Register walk-in patients

### ⚙️ General Enhancements
- **In-App Notification Bell**: Unread count badge, dropdown, mark all/individually read
- **Dark Mode Toggle**: Persistent via `localStorage`
- **Role-Based Navigation**: Each role sees only their own nav links
- **Audit Logs**: `log_audit()` automatically called on all key actions
- **CSV Export**: Inventory, audit logs, financial reports

---

## 🛠️ Installation & Setup

1. Place the `hospital_management` folder in your web root:
   - Laragon: `C:\laragon\www\`
   - XAMPP: `C:\xampp\htdocs\`
2. Import `database.sql` into MySQL (via HeidiSQL or phpMyAdmin)
3. Open `config/db.php` and verify DB credentials (default: `root`, no password)
4. Visit: `http://localhost/hospital_management` or `http://hospital_management.test`

---

## 🔐 Login Credentials

| Role | Email | Password |
|------|-------|----------|
| **Superadmin** | admin@hospital.com | password |
| **Doctor** | doctor@hospital.com | password |
| **Patient** | patient@hospital.com | password |
| **Receptionist** | receptionist@hospital.com | password |

---

## 📁 Project Structure

```
hospital_management/
├── config/db.php               # DB connection + BASE_URL
├── includes/
│   ├── functions.php           # Auth, audit, notifications, helpers
│   ├── header.php              # Nav with dark mode + notification bell
│   └── footer.php             # Dark mode JS
├── superadmin/
│   ├── dashboard.php           # Charts + stats
│   ├── users.php               # User + leave management
│   ├── departments.php         # Dept + ward CRUD
│   ├── inventory.php           # Pharmacy/supply management
│   ├── reports.php             # Financial reports
│   └── audit_logs.php          # Audit trail
├── doctor/
│   ├── dashboard.php
│   ├── appointments.php
│   ├── prescriptions.php       # Prescription form
│   ├── prescription_print.php  # Printable prescription
│   ├── lab_requests.php        # Lab test management
│   └── schedule.php            # Schedule + leave
├── patient/
│   ├── dashboard.php
│   ├── book_appointment.php    # Enhanced booking
│   ├── appointments.php        # With video link + cancel
│   ├── bills.php               # Bill viewer
│   └── documents.php           # Document vault
├── receptionist/
│   ├── dashboard.php
│   ├── appointments.php
│   ├── patients.php
│   ├── queue.php               # Token queue management
│   ├── beds.php                # Bed allocation
│   ├── billing.php             # Bill creation
│   └── visitors.php            # Visitor log
├── uploads/lab_reports/        # Lab report PDFs stored here
├── assets/css/style.css        # Dark mode + animations
├── database.sql                # Full schema + seed data
└── mark_notifications_read.php # Notification handler
```
