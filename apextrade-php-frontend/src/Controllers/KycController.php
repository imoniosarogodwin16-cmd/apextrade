<?php

namespace App\Controllers;

use App\Core\ApiClient;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;

class KycController
{
    private ApiClient $api;

    public function __construct(ApiClient $api)
    {
        $this->api = $api;
    }

    public function index(): string
    {
        AuthMiddleware::handle();

        $kyc = $this->api->get('/kyc');

        return View::render('kyc', [
            'kyc' => $kyc['data'] ?? null,
        ]);
    }

    public function submit(): string
    {
        AuthMiddleware::handle();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = $_POST;
            $files = $_FILES;

            // Convert base64 selfie to file
            if (!empty($data['selfie'])) {
                $selfieData = $data['selfie'];
                $selfieData = preg_replace('#^data:image/\w+;base64,#i', '', $selfieData);
                $selfieData = base64_decode($selfieData);
                $selfiePath = tempnam(sys_get_temp_dir(), 'selfie_') . '.jpg';
                file_put_contents($selfiePath, $selfieData);
                $files['selfie_document'] = [
                    'tmp_name' => $selfiePath,
                    'name' => 'selfie.jpg',
                    'type' => 'image/jpeg',
                    'error' => 0,
                    'size' => filesize($selfiePath),
                ];
                unset($data['selfie']);
            }

            // Merge data and files
            $requestData = array_merge($data, $files);

            $response = $this->api->post('/kyc/submit', $requestData, true);
            if (isset($response['data'])) {
                // Cleanup temp file
                if (!empty($selfiePath) && file_exists($selfiePath)) {
                    unlink($selfiePath);
                }
                Session::flash('success', 'KYC application submitted successfully!');
                header('Location: /apextrade/apextrade-php-frontend/public/kyc');
                exit;
            }
        }

        return View::render('kyc-submit');
    }
}
