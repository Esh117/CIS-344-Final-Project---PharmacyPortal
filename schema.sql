CREATE DATABASE IF NOT EXISTS pharmacy_portal_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pharmacy_portal_db;

CREATE TABLE IF NOT EXISTS Users (
  userId INT AUTO_INCREMENT PRIMARY KEY,
  userName VARCHAR(45) NOT NULL UNIQUE,
  contactInfo VARCHAR(120) NOT NULL DEFAULT '',
  userType ENUM('patient','pharmacist') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Medications (
  medicationId INT AUTO_INCREMENT PRIMARY KEY,
  medicationName VARCHAR(100) NOT NULL,
  dosage VARCHAR(60) NOT NULL,
  manufacturer VARCHAR(100) NOT NULL,
  unitPrice DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  CONSTRAINT chk_medication_price CHECK (unitPrice >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Prescriptions (
  prescriptionId INT AUTO_INCREMENT PRIMARY KEY,
  userId INT NOT NULL,
  medicationId INT NOT NULL,
  prescribedDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  dosageInstructions VARCHAR(200) NOT NULL,
  quantity INT NOT NULL,
  refillCount INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_prescription_user FOREIGN KEY (userId) REFERENCES Users(userId),
  CONSTRAINT fk_prescription_medication FOREIGN KEY (medicationId) REFERENCES Medications(medicationId),
  CONSTRAINT chk_prescription_quantity CHECK (quantity > 0),
  CONSTRAINT chk_refill_count CHECK (refillCount >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Inventory (
  inventoryId INT AUTO_INCREMENT PRIMARY KEY,
  medicationId INT NOT NULL UNIQUE,
  quantityAvailable INT NOT NULL DEFAULT 0,
  lastUpdated DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_inventory_medication FOREIGN KEY (medicationId) REFERENCES Medications(medicationId),
  CONSTRAINT chk_inventory_nonnegative CHECK (quantityAvailable >= 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS Sales (
  saleId INT AUTO_INCREMENT PRIMARY KEY,
  prescriptionId INT NOT NULL,
  saleDate DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  quantitySold INT NOT NULL,
  saleAmount DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_sale_prescription FOREIGN KEY (prescriptionId) REFERENCES Prescriptions(prescriptionId),
  CONSTRAINT chk_sale_quantity CHECK (quantitySold > 0),
  CONSTRAINT chk_sale_amount CHECK (saleAmount >= 0)
) ENGINE=InnoDB;
