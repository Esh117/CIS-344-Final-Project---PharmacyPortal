<?php
/**
 * CIS 344 — Pharmacy Portal 2.0
 * Database access layer for Pharmacy Portal 2.0.
 * Expected tables: Users, Medications, Prescriptions, Inventory, Sales.
 * Expected view: MedicationInventoryView.
 */
class PharmacyDatabase
{
    private mysqli $connection;

    public function __construct()
    {
        $host = getenv('PHARMACY_DB_HOST') ?: 'localhost';
        $port = (int) (getenv('PHARMACY_DB_PORT') ?: 3306);
        $name = getenv('PHARMACY_DB_NAME') ?: 'pharmacy_portal_db';
        $user = getenv('PHARMACY_DB_USER') ?: 'root';
        $password = getenv('PHARMACY_DB_PASSWORD') ?: '';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, $user, $password, $name, $port);
        $this->connection->set_charset('utf8mb4');
    }

    public function getAllPrescriptions(): array
    {
        $sql = 'SELECT p.prescriptionId, p.userId, p.medicationId,
                       m.medicationName, p.prescribedDate,
                       p.dosageInstructions, p.quantity, p.refillCount
                FROM Prescriptions AS p
                INNER JOIN Medications AS m ON m.medicationId = p.medicationId
                ORDER BY p.prescribedDate DESC';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    public function findPatientByUsername(string $userName): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userName = ? AND userType = 'patient'"
        );
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function addPrescription(
        string $patientUserName,
        int $medicationId,
        string $dosageInstructions,
        int $quantity
    ): int {
        if ($quantity <= 0 || $medicationId <= 0) {
            throw new InvalidArgumentException('Choose a valid medication and a quantity greater than zero.');
        }
        if (trim($dosageInstructions) === '') {
            throw new InvalidArgumentException('Dosage instructions are required.');
        }
        $patient = $this->findPatientByUsername($patientUserName);
        if (!$patient) {
            throw new InvalidArgumentException('The patient username was not found.');
        }
        $check = $this->connection->prepare('SELECT medicationId FROM Medications WHERE medicationId = ?');
        $check->bind_param('i', $medicationId);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();
        $check->close();
        if (!$exists) {
            throw new InvalidArgumentException('The selected medication does not exist.');
        }
        $stmt = $this->connection->prepare(
            'INSERT INTO Prescriptions (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount) VALUES (?, ?, NOW(), ?, ?, 0)'
        );
        $patientId = (int) $patient['userId'];
        $stmt->bind_param('iisi', $patientId, $medicationId, $dosageInstructions, $quantity);
        $stmt->execute();
        $newId = (int) $this->connection->insert_id;
        $stmt->close();
        return $newId;
    }

    public function addUser(string $userName, string $contactInfo, string $userType): int
    {
        $userName = trim($userName);
        $contactInfo = trim($contactInfo);
        if ($userName === '' || strlen($userName) > 45) {
            throw new InvalidArgumentException('Username is required and must be 45 characters or fewer.');
        }
        if (!in_array($userType, ['patient', 'pharmacist'], true)) {
            throw new InvalidArgumentException('User type must be patient or pharmacist.');
        }
        $check = $this->connection->prepare('SELECT userId FROM Users WHERE userName = ?');
        $check->bind_param('s', $userName);
        $check->execute();
        $duplicate = $check->get_result()->fetch_assoc();
        $check->close();
        if ($duplicate) {
            throw new InvalidArgumentException('That username already exists. Choose another username.');
        }
        $stmt = $this->connection->prepare('INSERT INTO Users (userName, contactInfo, userType) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $userName, $contactInfo, $userType);
        $stmt->execute();
        $newId = (int) $this->connection->insert_id;
        $stmt->close();
        return $newId;
    }

    public function medicationInventory(): array
    {
        return $this->connection->query('SELECT medicationId, medicationName, dosage, manufacturer, quantityAvailable, unitPrice, lastUpdated FROM MedicationInventoryView ORDER BY medicationName')->fetch_all(MYSQLI_ASSOC);
    }

    public function getPatientPrescriptionHistory(int $patientId): array
    {
        if ($patientId <= 0) {
            throw new InvalidArgumentException('Patient ID must be a positive number.');
        }
        $stmt = $this->connection->prepare(
            'SELECT p.prescriptionId, p.userId, p.medicationId, m.medicationName, m.dosage, p.prescribedDate, p.dosageInstructions, p.quantity, p.refillCount FROM Prescriptions p INNER JOIN Medications m ON m.medicationId = p.medicationId INNER JOIN Users u ON u.userId = p.userId WHERE p.userId = ? AND u.userType = \"patient\" ORDER BY p.prescribedDate DESC'
        );
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function getLowStockMedications(int $threshold): array
    {
        if ($threshold < 0) {
            throw new InvalidArgumentException('Low-stock threshold cannot be negative.');
        }
        $stmt = $this->connection->prepare(
            'SELECT m.medicationId, m.medicationName, m.dosage, m.manufacturer, i.quantityAvailable FROM Medications m INNER JOIN Inventory i ON i.medicationId = m.medicationId WHERE i.quantityAvailable <= ? ORDER BY i.quantityAvailable ASC, m.medicationName'
        );
        $stmt->bind_param('i', $threshold);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    public function processSale(int $prescriptionId, int $quantitySold): void
    {
        if ($prescriptionId <= 0 || $quantitySold <= 0) {
            throw new InvalidArgumentException('Prescription ID and sale quantity must both be positive.');
        }
        $stmt = $this->connection->prepare('CALL ProcessSale(?, ?)');
        $stmt->bind_param('ii', $prescriptionId, $quantitySold);
        $stmt->execute();
        $stmt->close();
        // Clear any remaining stored-procedure result sets before the next query.
        while ($this->connection->more_results() && $this->connection->next_result()) {
            if ($result = $this->connection->store_result()) { $result->free(); }
        }
    }
}
