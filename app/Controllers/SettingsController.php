<?php

namespace App\Controllers;

use App\Middleware\Auth;
use App\Models\CompanySettings;
use App\Services\AuditLogger;

class SettingsController
{
    private const ALLOWED_LOGO_TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/svg+xml' => 'svg'];
    private const MAX_LOGO_BYTES = 2 * 1024 * 1024; // 2MB

    public function index(): void
    {
        $settings = CompanySettings::get();
        $error = $_SESSION['settings_error'] ?? null;
        $success = $_SESSION['settings_success'] ?? null;
        unset($_SESSION['settings_error'], $_SESSION['settings_success']);

        $pageTitle = 'Company Settings';
        require __DIR__ . '/../views/layouts/app.php';
        require __DIR__ . '/../views/settings/index.php';
        require __DIR__ . '/../views/layouts/app_footer.php';
    }

    public function update(): void
    {
        $companyName = trim($_POST['company_name'] ?? '');
        if ($companyName === '') {
            $_SESSION['settings_error'] = 'Company name is required.';
            header('Location: /settings');
            exit;
        }

        $data = [
            'company_name'      => $companyName,
            'address'           => trim($_POST['address'] ?? ''),
            'phone'             => trim($_POST['phone'] ?? ''),
            'email'             => trim($_POST['email'] ?? ''),
            'website'           => trim($_POST['website'] ?? ''),
            'gstin'             => trim(strtoupper($_POST['gstin'] ?? '')),
            'pan'               => trim(strtoupper($_POST['pan'] ?? '')),
            'state'             => trim($_POST['state'] ?? ''),
            'state_code'        => trim($_POST['state_code'] ?? ''),
            'bank_name'         => trim($_POST['bank_name'] ?? ''),
            'bank_account_name' => trim($_POST['bank_account_name'] ?? ''),
            'bank_account_no'   => trim($_POST['bank_account_no'] ?? ''),
            'bank_ifsc'         => trim(strtoupper($_POST['bank_ifsc'] ?? '')),
            'upi_id'            => trim($_POST['upi_id'] ?? ''),
            'invoice_prefix'    => trim(strtoupper($_POST['invoice_prefix'] ?? '')) ?: 'INV',
            'default_terms'     => trim($_POST['default_terms'] ?? ''),
        ];

        CompanySettings::update($data, (int) Auth::user()['id']);
        AuditLogger::log('settings.update', 'company_settings', 1, null, $data);

        if (!empty($_FILES['logo']['tmp_name']) && is_uploaded_file($_FILES['logo']['tmp_name'])) {
            $this->handleLogoUpload($_FILES['logo']);
        }

        $_SESSION['settings_success'] = 'Settings saved.';
        header('Location: /settings');
        exit;
    }

    private function handleLogoUpload(array $file): void
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['settings_error'] = 'Logo upload failed.';
            return;
        }
        if ($file['size'] > self::MAX_LOGO_BYTES) {
            $_SESSION['settings_error'] = 'Logo must be under 2MB.';
            return;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime  = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!isset(self::ALLOWED_LOGO_TYPES[$mime])) {
            $_SESSION['settings_error'] = 'Logo must be a PNG, JPEG, or SVG image.';
            return;
        }

        $ext = self::ALLOWED_LOGO_TYPES[$mime];
        $filename = 'logo_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $destDir = __DIR__ . '/../../public/assets/uploads/logos';
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }
        $dest = $destDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            $_SESSION['settings_error'] = 'Could not save the uploaded logo.';
            return;
        }

        CompanySettings::updateLogoPath('/assets/uploads/logos/' . $filename, (int) Auth::user()['id']);
        AuditLogger::log('settings.logo_upload', 'company_settings', 1, null, ['filename' => $filename]);
    }
}
