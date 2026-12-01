# CIS 344 — Pharmacy Portal 2.0 Final Project

In this project I will demonstrate the use of XAMPP, MySQL and PHP to create the application and the databases to display the information

## Requirements
- XAMPP with Apache, PHP 8+, MySQL/MariaDB, and phpMyAdmin
- A browser; Git/GitHub for submission

## Installing XAMPP
1. Extract this project folder and place it directly at `C:\xampp\htdocs\PharmacyPortal2\`.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`.
4. Run the SQL files in this order using phpMyAdmin's Import tab or SQL tab:
   - `schema.sql` — creates `pharmacy_portal_db` and its five tables.
   - `seed.sql` — inserts fictional demonstration users, medications, prescriptions, and inventory.
   - `database_objects.sql` — creates the two views, `AddOrUpdateUser`, `ProcessSale`, and the inventory trigger.
5. Open `PharmacyDatabase.php` and confirm the connection settings. Defaults are host `localhost`, port `3306`, database `pharmacy_portal_db`, username `root`, and blank password. Change these only to match your own local XAMPP setup. Do not commit passwords or credentials.
6. Visit `http://localhost/PharmacyPortal2/`.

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

### Entity-Relationship Diagram (EER)

The PharmacyPortal 2.0 database consists of five related entities: Users, Medications, Prescriptions, Inventory, and Sales.

The Users entity stores patient and pharmacist information. Each user can be associated with multiple prescriptions, establishing a one-to-many relationship between Users and Prescriptions.

The Medications entity stores medication names, dosages, manufacturers, and unit prices. A medication can be associated with multiple prescriptions. Medications also have an optional inventory record, with a unique medicationId ensuring that each medication has no more than one inventory record.

The Prescriptions entity connects users with medications through foreign keys. It stores prescription dates, dosage instructions, quantities, and refill counts.

The Sales entity records completed sales associated with prescriptions. One prescription can have multiple associated sales.

The Inventory entity tracks available medication quantities and the last update time.

Primary keys uniquely identify records, while foreign keys maintain referential integrity between related tables. These relationships help ensure that the pharmacy database maintains consistent and organized information.

## EER Diagram Image:
<img width="1048" height="1025" alt="image" src="https://github.com/user-attachments/assets/9a6f0354-84c9-4bf5-ac7c-1c2cd0923efd" />

This is the EER Diagram from the database I created to reflect the relationships

## myPHPAdmin:

<img width="1827" height="940" alt="PHP1" src="https://github.com/user-attachments/assets/3b96bb11-3cf8-49ea-bc4e-edd10e32cd16" />
<img width="1827" height="940" alt="PHP1" src="https://github.com/user-attachments/assets/fdca7387-2d27-46b3-a674-3bb2ec32fb70" />
<img width="1487" height="795" alt="PHP2" src="https://github.com/user-attachments/assets/cced9da7-d0ea-48ef-8d52-ad863fe61afc" />
<img width="1566" height="779" alt="PHP3" src="https://github.com/user-attachments/assets/69e61ac3-83ad-4613-ab34-2161585f9300" />
<img width="1551" height="807" alt="PHP4" src="https://github.com/user-attachments/assets/ca3e2030-a93b-4ac7-89cf-c8d8f1250e33" />
<img width="1549" height="867" alt="PHP5" src="https://github.com/user-attachments/assets/ed16bb6f-aa4c-4692-8c51-7196c29d279d" />

In this image I used XAMPP to start the Apache and MySQL to import the database and the tables

## Web Application:

<img width="2552" height="1263" alt="Homepage" src="https://github.com/user-attachments/assets/1ad8f5c3-0b1b-4757-9e03-b828cd752579" />

This shows the main page of the web application

<img width="1652" height="686" alt="Perscription" src="https://github.com/user-attachments/assets/56ac1745-91b5-4ac1-b424-f5264da7335a" />

This shows the section for the prescriptions

<img width="1370" height="723" alt="Medication Inventory" src="https://github.com/user-attachments/assets/d90dbd37-5c08-4ff3-a30e-5e121bb81bdb" />

This shows the medication that is in the current inventory

<img width="1536" height="671" alt="Low Stock" src="https://github.com/user-attachments/assets/d2b10206-8256-438c-aadf-69e22c56025c" />

This one shows the current low stock in terms of medication

<img width="1681" height="859" alt="Adding User" src="https://github.com/user-attachments/assets/8245c1e7-bc2a-4160-9f5d-5b1f9c7ec48e" />

Here in this section you can create a new user who can either be a patient or a pharmacist

<img width="1390" height="743" alt="Sale Success" src="https://github.com/user-attachments/assets/1bc08a2b-4fc1-47c6-9653-720321073854" />

And in this image you can see a test of a successful sale for a purchase in medicine
