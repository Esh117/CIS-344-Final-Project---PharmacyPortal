USE pharmacy_portal_db;

DROP VIEW IF EXISTS MedicationInventoryView;
CREATE VIEW MedicationInventoryView AS
SELECT m.medicationId, m.medicationName, m.dosage, m.manufacturer,
       i.quantityAvailable, m.unitPrice, i.lastUpdated
FROM Medications AS m
INNER JOIN Inventory AS i ON i.medicationId = m.medicationId;

DROP VIEW IF EXISTS PatientPrescriptionSummaryView;
CREATE VIEW PatientPrescriptionSummaryView AS
SELECT u.userName AS patientUsername, m.medicationName, p.prescribedDate,
       p.quantity, p.refillCount
FROM Prescriptions AS p
INNER JOIN Users AS u ON u.userId = p.userId
INNER JOIN Medications AS m ON m.medicationId = p.medicationId
WHERE u.userType = 'patient';

DROP TRIGGER IF EXISTS PreventNegativeInventory;
DELIMITER $$
CREATE TRIGGER PreventNegativeInventory
BEFORE UPDATE ON Inventory
FOR EACH ROW
BEGIN
  IF NEW.quantityAvailable < 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inventory quantity cannot be negative.';
  END IF;
END$$

DROP PROCEDURE IF EXISTS AddOrUpdateUser$$
CREATE PROCEDURE AddOrUpdateUser(
  IN p_userName VARCHAR(45), IN p_contactInfo VARCHAR(120), IN p_userType VARCHAR(20)
)
BEGIN
  IF p_userName IS NULL OR TRIM(p_userName) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Username is required.';
  END IF;
  IF p_userType NOT IN ('patient','pharmacist') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User type must be patient or pharmacist.';
  END IF;
  IF EXISTS (SELECT 1 FROM Users WHERE userName = p_userName) THEN
    UPDATE Users SET contactInfo = COALESCE(p_contactInfo,''), userType = p_userType
    WHERE userName = p_userName;
  ELSE
    INSERT INTO Users (userName,contactInfo,userType)
    VALUES (p_userName,COALESCE(p_contactInfo,''),p_userType);
  END IF;
END$$

DROP PROCEDURE IF EXISTS ProcessSale$$
CREATE PROCEDURE ProcessSale(IN p_prescriptionId INT, IN p_quantitySold INT)
proc: BEGIN
  DECLARE v_medicationId INT DEFAULT NULL;
  DECLARE v_available INT DEFAULT NULL;
  DECLARE v_unitPrice DECIMAL(10,2) DEFAULT 0.00;
  DECLARE v_saleAmount DECIMAL(10,2) DEFAULT 0.00;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  IF p_quantitySold IS NULL OR p_quantitySold <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Sale quantity must be positive.';
  END IF;

  START TRANSACTION;
  SELECT medicationId INTO v_medicationId
  FROM Prescriptions WHERE prescriptionId = p_prescriptionId;
  IF v_medicationId IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Prescription does not exist.';
  END IF;

  SELECT quantityAvailable INTO v_available
  FROM Inventory WHERE medicationId = v_medicationId FOR UPDATE;
  IF v_available IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inventory record does not exist.';
  END IF;
  IF v_available < p_quantitySold THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient inventory for this sale.';
  END IF;

  SELECT unitPrice INTO v_unitPrice FROM Medications WHERE medicationId = v_medicationId;
  SET v_saleAmount = v_unitPrice * p_quantitySold;
  INSERT INTO Sales (prescriptionId,quantitySold,saleAmount)
  VALUES (p_prescriptionId,p_quantitySold,v_saleAmount);
  UPDATE Inventory SET quantityAvailable = quantityAvailable - p_quantitySold
  WHERE medicationId = v_medicationId;
  COMMIT;
END$$
DELIMITER ;