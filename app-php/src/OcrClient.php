<?php
declare(strict_types=1);

class OcrClient
{
    public static function callOcr(string $requestUuid, int $receiptId, string $fullImagePath, string $mimeType): array
    {
        $url     = Config::get('PYTHON_OCR_URL', 'http://127.0.0.1:8000/v1/ocr/receipt');
        $timeout = (int)Config::get('PYTHON_OCR_TIMEOUT', '15');

        $ch = curl_init($url);
        $postFields = [
            'request_uuid' => $requestUuid,
            'receipt_id'   => (string)$receiptId,
            'image'        => new CURLFile($fullImagePath, $mimeType, basename($fullImagePath)),
        ];

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);

        $responseBody = curl_exec($ch);
        $curlError    = curl_error($ch);
        $httpCode     = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($responseBody === false || $curlError !== '') {
            return [
                'ok'    => false,
                'error' => 'Không kết nối được tới dịch vụ Python OCR hoặc quá thời gian chờ: ' . $curlError,
            ];
        }

        $decoded = json_decode($responseBody, true);
        if (!is_array($decoded)) {
            return [
                'ok'    => false,
                'error' => "Dịch vụ Python trả về phản hồi không hợp lệ (HTTP {$httpCode}).",
            ];
        }

        if ($httpCode !== 200) {
            return [
                'ok'    => false,
                'error' => $decoded['message'] ?? "Dịch vụ OCR báo lỗi (HTTP {$httpCode}).",
            ];
        }

        return [
            'ok'   => true,
            'data' => $decoded,
        ];
    }
}
