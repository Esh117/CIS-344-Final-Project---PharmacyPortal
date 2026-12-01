<?php
/** CIS 344 — Pharmacy Portal 2.0 | Controller and routes. */
require_once __DIR__ . '/PharmacyDatabase.php';

class PharmacyPortal
{
    private PharmacyDatabase $db;
    public function __construct() { $this->db = new PharmacyDatabase(); }

    private function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }

    public function handleRequest(): void
    {
        $action = $_GET['action'] ?? 'home';
        try {
            switch ($action) {
                case 'addPrescription': $this->addPrescription(); break;
                case 'viewPrescription': $this->viewPrescriptions(); break;
                case 'viewInventory': $this->viewInventory(); break;
                case 'addUser': $this->addUser(); break;
                case 'patientHistory': $this->patientHistory(); break;
                case 'lowStock': $this->lowStock(); break;
                case 'processSale': $this->processSale(); break;
                default: $this->home();
            }
        } catch (Throwable $error) {
            error_log($error->getMessage());
            http_response_code(400);
            $message = $error instanceof InvalidArgumentException ? $error->getMessage() : 'Unable to complete the request. Check your database setup and application log.';
            include __DIR__ . '/templates/error.php';
        }
    }

    private function home(): void { include __DIR__ . '/templates/home.php'; }
    private function viewPrescriptions(): void
    {
        $prescriptions = $this->db->getAllPrescriptions();
        include __DIR__ . '/templates/viewPrescription.php';
    }

    private function addPrescription(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { include __DIR__ . '/templates/addPrescription.php'; return; }
        $patientUserName = trim((string)($_POST['patient_username'] ?? ''));
        $medicationId = filter_var($_POST['medication_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $instructions = trim((string)($_POST['dosage_instructions'] ?? ''));
        if ($patientUserName === '' || $medicationId === false || $medicationId < 1 || $quantity === false || $quantity < 1 || $instructions === '') {
            throw new InvalidArgumentException('Enter a patient username, valid medication ID, dosage instructions, and positive quantity.');
        }
        $id = $this->db->addPrescription($patientUserName, $medicationId, $instructions, $quantity);
        header('Location: index.php?action=viewPrescription&created=' . $id); exit;
    }

    private function viewInventory(): void
    {
        $inventory = $this->db->medicationInventory();
        include __DIR__ . '/templates/viewInventory.php';
    }

    private function addUser(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { include __DIR__ . '/templates/addUser.php'; return; }
        $name = trim((string)($_POST['user_name'] ?? ''));
        $contact = trim((string)($_POST['contact_info'] ?? ''));
        $type = (string)($_POST['user_type'] ?? '');
        $id = $this->db->addUser($name, $contact, $type);
        header('Location: index.php?action=addUser&created=' . $id); exit;
    }

    private function patientHistory(): void
    {
        $history = null; $patientId = null;
        if (isset($_GET['patient_id']) && $_GET['patient_id'] !== '') {
            $patientId = filter_var($_GET['patient_id'], FILTER_VALIDATE_INT);
            if ($patientId === false || $patientId < 1) throw new InvalidArgumentException('Enter a valid positive patient ID.');
            $history = $this->db->getPatientPrescriptionHistory($patientId);
        }
        include __DIR__ . '/templates/patientHistory.php';
    }

    private function lowStock(): void
    {
        $threshold = 10; $medications = null;
        if (isset($_GET['threshold'])) {
            $threshold = filter_var($_GET['threshold'], FILTER_VALIDATE_INT);
            if ($threshold === false || $threshold < 0) throw new InvalidArgumentException('Threshold must be zero or greater.');
            $medications = $this->db->getLowStockMedications($threshold);
        }
        include __DIR__ . '/templates/lowStock.php';
    }

    private function processSale(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { include __DIR__ . '/templates/processSale.php'; return; }
        $prescriptionId = filter_var($_POST['prescription_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity_sold'] ?? null, FILTER_VALIDATE_INT);
        if ($prescriptionId === false || $prescriptionId < 1 || $quantity === false || $quantity < 1) {
            throw new InvalidArgumentException('Enter a valid prescription ID and a sale quantity greater than zero.');
        }
        $this->db->processSale($prescriptionId, $quantity);
        $saleSuccess = true;
        include __DIR__ . '/templates/processSale.php';
    }
}

$portal = new PharmacyPortal();
$portal->handleRequest();
