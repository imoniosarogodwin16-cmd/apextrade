<?php

namespace ApexTrade\Controllers;

use ApexTrade\Core\Request;
use ApexTrade\Repositories\Table;

class SecurityController extends BaseController
{
    public function show(Request $request): void
    {
        $settings = Table::firstWhere('user_security_settings', 'user_id', $request->user['id']);
        if (!$settings) {
            $id = Table::insert('user_security_settings', ['user_id' => $request->user['id'], 'created_at' => now(), 'updated_at' => now()]);
            $settings = Table::find('user_security_settings', $id);
        }
        $this->json(['data' => $settings]);
    }

    public function setAntiPhishingCode(Request $request): void
    {
        $code = (string) $request->input('anti_phishing_code', '');
        if (strlen($code) < 4 || strlen($code) > 32) {
            $this->error('Validation failed', 422, ['anti_phishing_code' => ['Code must be 4 to 32 characters']]);
            return;
        }

        $settings = Table::firstWhere('user_security_settings', 'user_id', $request->user['id']);
        $payload = [
            'anti_phishing_code' => $code,
            'anti_phishing_enabled' => (int) (bool) $request->input('anti_phishing_enabled', true),
            'updated_at' => now(),
        ];
        if ($settings) {
            Table::update('user_security_settings', $settings['id'], $payload);
            $id = $settings['id'];
        } else {
            $id = Table::insert('user_security_settings', [...$payload, 'user_id' => $request->user['id'], 'created_at' => now()]);
        }
        $this->json(['data' => Table::find('user_security_settings', $id), 'meta' => ['message' => 'Anti-phishing code updated']]);
    }
}

