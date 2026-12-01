# CIS 344 — Pharmacy Portal 2.0 (Fall 2026)

A PHP 8+ / MySQL-MariaDB classroom prototype based on the professor-provided starter files. All sample patient and prescription information is fictional.

## Requirements
- XAMPP with Apache, PHP 8+, MySQL/MariaDB, and phpMyAdmin
- PHP `mysqli` extension enabled (included with standard XAMPP)
- A browser; Git/GitHub for submission

## Install in XAMPP (Windows)
1. Extract this project folder and place it directly at `C:\xampp\htdocs\PharmacyPortal2\`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`.
4. Run the SQL files in this order using phpMyAdmin's Import tab or SQL tab:
   - `schema.sql` — creates `pharmacy_portal_db` and its five tables.
   - `seed.sql` — inserts fictional demonstration users, medications, prescriptions, and inventory.
   - `database_objects.sql` — creates the two views, `AddOrUpdateUser`, `ProcessSale`, and the inventory trigger.
5. Open `PharmacyDatabase.php` and confirm the connection settings. Defaults are host `localhost`, port `3306`, database `pharmacy_portal_db`, username `root`, and blank password. Change these only to match your own local XAMPP setup. Do not commit passwords or credentials.
6. Visit `http://localhost/PharmacyPortal2/`.

If Apache uses a different port, include it in the URL, such as `http://localhost:8080/PharmacyPortal2/`. If MySQL uses a different port, update `PHARMACY_DB_PORT` or the default in `PharmacyDatabase.php`.

## Database design

| Table | Purpose | Main relationships |
|---|---|---|
| `Users` | Patients and pharmacists | `userId` is referenced by `Prescriptions` |
| `Medications` | Medication catalog and unit price | `medicationId` is referenced by `Prescriptions` and `Inventory` |
| `Prescriptions` | Patient medication orders | References `Users` and `Medications` |
| `Inventory` | Current stock per medication | One inventory row per medication |
| `Sales` | Completed prescription sales | References `Prescriptions` |

`Medications.unitPrice` is the added pricing mechanism. `Sales.saleAmount` is calculated as `unitPrice * quantitySold`. A prescription does not reserve or deduct stock. Only `ProcessSale` changes inventory.

## Database objects

- `MedicationInventoryView`: medication details, current quantity, unit price, and last-updated timestamp.
- `PatientPrescriptionSummaryView`: patient username, medication, prescribed date, quantity, and refill count.
- `PreventNegativeInventory`: BEFORE UPDATE trigger that rejects negative inventory. The table CHECK constraint also protects inserts and updates on supported MySQL/MariaDB versions.
- `AddOrUpdateUser(p_userName, p_contactInfo, p_userType)`: inserts a new username or updates contact and role for an existing username; rejects blank usernames and invalid roles.
- `ProcessSale(p_prescriptionId, p_quantitySold)`: validates the prescription and quantity, locks the matching inventory row, checks stock, inserts a sale, and deducts inventory within one transaction. Any SQL exception rolls back and is re-raised.

## Pricing and sample data

The three demonstration medication unit prices are fictional classroom values. A sale amount equals unit price times quantity sold. The seed file inserts at least three fictional rows in each required table. It truncates the sample tables first, so rerunning it resets the demonstration data; do not run it if you need to preserve test transactions.

## Application features

- Add patient/pharmacist user with duplicate username validation.
- Add prescription using a patient username and existing medication ID.
- View all prescriptions.
- View medication inventory through `MedicationInventoryView`.
- Search one patient's prescription history by user ID.
- Filter low-stock medications using a nonnegative threshold.
- Process a sale through the transactional stored procedure.

All user-supplied SQL values are passed through prepared statements. User-controlled output is escaped with `htmlspecialchars`. Detailed exceptions are written to the PHP error log rather than displayed to the browser.

## Test data IDs after a fresh seed

| Type | IDs / values |
|---|---|
| Patients | 1 `jordan.patient`; 2 `taylor.patient`; 3 `alex.patient` |
| Pharmacist | 4 `morgan.pharmacist` |
| Medications | 1 Amoxicillin (100 units); 2 Loratadine (8 units); 3 Ibuprofen (50 units) |
| Prescriptions | 1, 2, 3; each references the corresponding patient and medication |

IDs may differ if the database is not freshly seeded. Confirm IDs in phpMyAdmin before testing.

## Required test plan

| Test | Input/action | Expected result |
|---|---|---|
| Create patient | New unique username, role `patient` | New user row and ID |
| Duplicate username | Reuse an existing username | Rejected; no second user row |
| Valid prescription | `jordan.patient`, medication 1, quantity 5 | New prescription; inventory remains unchanged |
| Invalid patient | Unknown username | Rejected; no prescription |
| Invalid medication | Unknown medication ID | Rejected; no prescription |
| Prescription list | Open View Prescriptions | All prescriptions shown newest first |
| Patient history | Patient ID 1 | Only that patient's history, newest first |
| Inventory | Open View Inventory | Rows from `MedicationInventoryView` |
| Low stock | Threshold 10 | Medications with quantity at or below 10 (seed includes Loratadine) |
| Successful sale | Prescription ID 1, quantity 2 | One Sales row; medication 1 stock drops from 100 to 98; sale amount is 1.50 |
| Insufficient stock | Prescription ID 2, quantity 99 | Error; Sales and Inventory remain unchanged |
| Negative inventory | `UPDATE Inventory SET quantityAvailable=-1 WHERE medicationId=1` | Trigger rejects update; stock remains unchanged |
| Add/update user procedure | See SQL example below | New user is inserted; repeated username updates existing row |

For each test, record the actual result and capture screenshots for the final report. Test the failed sale against a known prescription and stock quantity; verify both `Sales` and `Inventory` before and after.

## Demonstrate AddOrUpdateUser in phpMyAdmin

```sql
USE pharmacy_portal_db;
CALL AddOrUpdateUser('casey.patient', 'casey@example.test', 'patient');
CALL AddOrUpdateUser('casey.patient', 'casey.updated@example.test', 'patient');
SELECT * FROM Users WHERE userName = 'casey.patient';
```

## Live demonstration order
1. Show the homepage and main navigation.
2. Show the five tables and relationships in phpMyAdmin.
3. Add a fictional patient and show the duplicate username rejection.
4. Add a prescription and show that inventory does not change.
5. Show the inventory view and low-stock report.
6. Process a successful sale; show the new Sales row and reduced inventory.
7. Attempt a sale larger than available stock; show the error and prove neither table changed.
8. Explain `ProcessSale`, its transaction, row lock, rollback handler, and the trigger/view.

## Files

```text
PharmacyPortal2/
├── index.php
├── PharmacyDatabase.php
├── PharmacyServer.php
├── schema.sql
├── seed.sql
├── database_objects.sql
├── README.md
├── assets/style.css
├── docs/ER_DIAGRAM.md
└── templates/
    ├── _header.php
    ├── _footer.php
    ├── home.php
    ├── addUser.php
    ├── addPrescription.php
    ├── viewPrescription.php
    ├── viewInventory.php
    ├── patientHistory.php
    ├── lowStock.php
    ├── processSale.php
    └── error.php
```

## Troubleshooting
- **404:** confirm the project folder is directly under `htdocs` and URL folder name matches.
- **Database connection error:** start MySQL and verify database name, user, password, and port.
- **Table/view/procedure not found:** run the three SQL files in the order above.
- **Blank page / HTTP 500:** inspect Apache/PHP error logs and run `php -l` on changed PHP files.
- **`get_result()` unavailable:** use the standard XAMPP PHP build with `mysqlnd` enabled.

## Submission reminder
Commit the PHP source, templates, SQL files, README, and completed PDF report. Do not commit credentials or real patient data. The PDF report still needs your own application/database screenshots and actual test outcomes captured from your XAMPP environment. Include your XAMPP, PHP, and MySQL/MariaDB versions and any non-default ports in that report.
