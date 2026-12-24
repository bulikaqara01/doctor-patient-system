# Doctor–Patient System

A PHP 8 and MySQL clinic-management application for fictional training data. It includes administrator and doctor roles, CRUD screens, appointment scheduling, visit records, and patient history.

## Requirements

- PHP 8.1+ with PDO MySQL and mbstring extensions
- MySQL 8+ (or a compatible MariaDB release)
- Laragon or XAMPP

## Installation

1. Copy the project folder into Laragon's `www` directory.
2. Start Apache and MySQL.
3. Import `database.sql` in phpMyAdmin or run:

   ```sh
   mysql -u root < database.sql
   ```

4. If your local MySQL credentials differ from the defaults, set `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` in the PHP/Apache environment. Defaults are `127.0.0.1`, `doctor_patient_db`, `root`, and an empty password.
5. From a terminal, in the project directory, create the local demo administrator:

   ```sh
   php setup_admin.php
   ```

6. Open `http://localhost/projekti2/` and sign in.

## Wasmer deployment

Configure the MySQL database through environment variables. Do not commit database credentials:

```sh
DB_HOST=db.example.wasmernet.com
DB_PORT=3306
DB_NAME=doctor_patient_db
DB_USER=...
DB_PASSWORD=...
```

`DATABASE_URL=mysql://user:password@host:port/database` is also supported. Import `database.sql`,
then run `php setup_admin.php` once inside the deployed environment.

## Demo account

- Administrator: `admin@clinic.test`
- Password: `ClinicDemo123!`

The setup command only creates this account if it does not already exist. Create doctor accounts from **Doctors** after signing in. Use fictional names and patient details only.

## Features

- Password-hashed login, PHP sessions, role checks, CSRF protection, and prepared SQL statements.
- Administrator CRUD for doctor accounts, patients, and appointments. Records with dependent data cannot be deleted.
- Doctors see only their own appointments and their associated patient history; they can create/update visit notes.
- Recording a visit marks its appointment completed. Pending appointments cannot use the same doctor's date/time slot; the check is serialized with a transaction and doctor-row lock.
- Responsive layouts and server-side validation.

## Testing checklist

1. Sign in as administrator; create a doctor and fictional patient.
2. Schedule a pending appointment, then attempt a second pending appointment for the same doctor/date/time; the second must be rejected.
3. Sign in as that doctor; verify only their appointments are visible and record a visit.
4. Confirm the appointment becomes completed and the visit appears in patient history.
5. Try opening another doctor's appointment or patient history as the doctor; access must be denied.
6. Verify linked doctors, patients, and appointments cannot be deleted.
