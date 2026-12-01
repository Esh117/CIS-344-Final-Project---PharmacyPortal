USE pharmacy_portal_db;

-- Clear existing demonstration data.
-- Delete child records before parent records.

DELETE FROM Sales;
DELETE FROM Inventory;
DELETE FROM Prescriptions;
DELETE FROM Medications;
DELETE FROM Users;

-- Reset the AUTO_INCREMENT counters.
ALTER TABLE Sales AUTO_INCREMENT = 1;
ALTER TABLE Inventory AUTO_INCREMENT = 1;
ALTER TABLE Prescriptions AUTO_INCREMENT = 1;
ALTER TABLE Medications AUTO_INCREMENT = 1;
ALTER TABLE Users AUTO_INCREMENT = 1;

-- Insert fictional users.
INSERT INTO Users (userName, contactInfo, userType) VALUES
('jordan.patient', 'jordan@example.test', 'patient'),
('taylor.patient', 'taylor@example.test', 'patient'),
('alex.patient', 'alex@example.test', 'patient'),
('morgan.pharmacist', 'morgan@example.test', 'pharmacist');

-- Insert medications.
INSERT INTO Medications
(medicationName, dosage, manufacturer, unitPrice) VALUES
('Amoxicillin', '500 mg capsule', 'Demo Pharma', 0.75),
('Loratadine', '10 mg tablet', 'Northstar Labs', 0.40),
('Ibuprofen', '200 mg tablet', 'Sample Health', 0.20);

-- Insert prescriptions.
INSERT INTO Prescriptions
(userId, medicationId, prescribedDate,
 dosageInstructions, quantity, refillCount) VALUES
(1, 1, '2026-11-20 09:00:00',
 'Take one capsule as directed', 20, 1),

(2, 2, '2026-11-21 10:30:00',
 'Take one tablet daily', 30, 2),

(3, 3, '2026-11-22 14:15:00',
 'Take with food as directed', 15, 0);

-- Insert medication inventory.
INSERT INTO Inventory
(medicationId, quantityAvailable) VALUES
(1, 100),
(2, 8),
(3, 50);
