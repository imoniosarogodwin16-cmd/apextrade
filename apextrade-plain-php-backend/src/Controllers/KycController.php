<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class KycController extends BaseController
{
    public function show(Request $request): void
    {
        $this->json(['data' => Table::firstWhere('kyc_verifications', 'user_id', $request->user['id'])]);
    }

    public function submit(Request $request): void
    {
        $data = $this->requireFields($request, ['level', 'first_name', 'last_name', 'date_of_birth', 'nationality', 'country_of_residence', 'address_line1', 'city', 'postal_code', 'id_document_type']);
        if ($data === null) {
            return;
        }

        foreach (['id_document_front', 'id_document_back', 'proof_of_address', 'selfie_document'] as $field) {
            $data[$field] = $this->storeUpload($request, $field);
        }

        $existing = Table::firstWhere('kyc_verifications', 'user_id', $request->user['id']);
        $payload = [
            ...$data,
            'middle_name' => $request->input('middle_name'),
            'address_line2' => $request->input('address_line2'),
            'state_province' => $request->input('state_province'),
            'user_id' => $request->user['id'],
            'status' => 'pending',
            'submitted_at' => now(),
            'updated_at' => now(),
        ];

        if ($existing) {
            Table::update('kyc_verifications', $existing['id'], $payload);
            $id = $existing['id'];
        } else {
            $id = Table::insert('kyc_verifications', [...$payload, 'created_at' => now()]);
        }

        $this->json(['data' => Table::find('kyc_verifications', $id), 'meta' => ['message' => 'KYC application submitted successfully']], 201);
    }

    private function storeUpload(Request $request, string $field): ?string
    {
        if (!isset($request->files[$field]) || ($request->files[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $ext = pathinfo($request->files[$field]['name'], PATHINFO_EXTENSION);
        $name = $field . '_' . bin2hex(random_bytes(12)) . ($ext ? '.' . $ext : '');
        $target = config_value('paths.uploads') . '/kyc';
        if (!is_dir($target)) {
            mkdir($target, 0775, true);
        }
        move_uploaded_file($request->files[$field]['tmp_name'], $target . '/' . $name);
        return 'kyc/' . $name;
    }
}

