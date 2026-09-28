<?php

namespace App\Controllers;

use App\Middleware\Auth;
use App\Models\Customer;
use App\Services\AuditLogger;

class CustomerController
{
    public function index(): void
    {
        $q      = trim($_GET['q'] ?? '');
        $status = $_GET['status'] ?? 'active';
        $page   = max(1, (int) ($_GET['page'] ?? 1));

        $result = Customer::paginated($q, $status, $page);

        $editCustomer = null;
        if (!empty($_GET['edit'])) {
            $editCustomer = Customer::find((int) $_GET['edit']);
        }
        $showNew = isset($_GET['new']);
        $error = $_SESSION['customer_error'] ?? null;
        unset($_SESSION['customer_error']);

        $pageTitle = 'Customers';
        require __DIR__ . '/../views/layouts/app.php';
        require __DIR__ . '/../views/customers/index.php';
        require __DIR__ . '/../views/layouts/app_footer.php';
    }

    public function store(): void
    {
        $data = $this->validate($_POST);
        $id = Customer::create($data, (int) Auth::user()['id']);
        AuditLogger::log('customer.create', 'customer', $id, null, $data);
        header('Location: /customers');
        exit;
    }

    public function update(int $id): void
    {
        $existing = Customer::find($id);
        if (!$existing) {
            http_response_code(404);
            echo 'Customer not found.';
            return;
        }
        $data = $this->validate($_POST);
        Customer::update($id, $data, (int) Auth::user()['id']);
        AuditLogger::log('customer.update', 'customer', $id, $existing, $data);
        header('Location: /customers');
        exit;
    }

    public function search(): void
    {
        $q = trim($_GET['q'] ?? '');
        header('Content-Type: application/json');
        echo json_encode(['results' => Customer::search($q)]);
    }

    private function validate(array $input): array
    {
        $name = trim($input['name'] ?? '');
        $errors = [];
        if ($name === '') $errors[] = 'Customer name is required.';

        $email = trim($input['email'] ?? '');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email address is invalid.';

        if ($errors) {
            $_SESSION['customer_error'] = implode(' ', $errors);
            header('Location: /customers');
            exit;
        }

        return [
            'name'       => $name,
            'address'    => trim($input['address'] ?? ''),
            'phone'      => trim($input['phone'] ?? ''),
            'email'      => $email,
            'gstin'      => trim(strtoupper($input['gstin'] ?? '')),
            'pan'        => trim(strtoupper($input['pan'] ?? '')),
            'state'      => trim($input['state'] ?? ''),
            'state_code' => trim($input['state_code'] ?? ''),
            'pincode'    => trim($input['pincode'] ?? ''),
            'is_active'  => !empty($input['is_active']),
        ];
    }
}
