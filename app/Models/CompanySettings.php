<?php

namespace App\Models;

use App\Database;

class CompanySettings
{
    public static function get(): array
    {
        $row = Database::connection()->query('SELECT * FROM company_settings WHERE id = 1')->fetch();
        return $row ?: [];
    }

    public static function update(array $data, int $userId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE company_settings SET
                company_name = :company_name, address = :address, phone = :phone, email = :email,
                website = :website, gstin = :gstin, pan = :pan, state = :state, state_code = :state_code,
                bank_name = :bank_name, bank_account_name = :bank_account_name, bank_account_no = :bank_account_no,
                bank_ifsc = :bank_ifsc, upi_id = :upi_id, invoice_prefix = :invoice_prefix,
                default_terms = :default_terms, updated_by = :updated_by
             WHERE id = 1'
        );
        $stmt->execute([
            'company_name'       => $data['company_name'],
            'address'            => $data['address'] ?: null,
            'phone'              => $data['phone'] ?: null,
            'email'              => $data['email'] ?: null,
            'website'            => $data['website'] ?: null,
            'gstin'              => $data['gstin'] ?: null,
            'pan'                => $data['pan'] ?: null,
            'state'              => $data['state'] ?: null,
            'state_code'         => $data['state_code'] ?: null,
            'bank_name'          => $data['bank_name'] ?: null,
            'bank_account_name'  => $data['bank_account_name'] ?: null,
            'bank_account_no'    => $data['bank_account_no'] ?: null,
            'bank_ifsc'          => $data['bank_ifsc'] ?: null,
            'upi_id'             => $data['upi_id'] ?: null,
            'invoice_prefix'     => $data['invoice_prefix'] ?: 'INV',
            'default_terms'      => $data['default_terms'] ?: null,
            'updated_by'         => $userId,
        ]);
    }

    public static function updateLogoPath(string $path, int $userId): void
    {
        $stmt = Database::connection()->prepare('UPDATE company_settings SET logo_path = :path, updated_by = :uid WHERE id = 1');
        $stmt->execute(['path' => $path, 'uid' => $userId]);
    }
}
