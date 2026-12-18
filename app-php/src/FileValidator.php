<?php
declare(strict_types=1);

class FileValidator
{
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public static function validateAndStore(array $file, string $uploadDir, int $maxSizeMb = 5): array
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Vui lòng chọn tệp ảnh hóa đơn hợp lệ để tải lên.');
        }

        $maxBytes = $maxSizeMb * 1024 * 1024;
        if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
            throw new RuntimeException("Dung lượng ảnh phải lớn hơn 0 và không vượt quá {$maxSizeMb} MB.");
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new RuntimeException('Định dạng tệp không hợp lệ. Chỉ chấp nhận ảnh JPG, PNG hoặc WEBP.');
        }

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext = self::ALLOWED_MIME[$mime];
        $safeName = date('Ymd_His_') . bin2hex(random_bytes(8)) . '.' . $ext;
        $destPath = rtrim($uploadDir, '/') . '/' . $safeName;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            if (!copy($file['tmp_name'], $destPath)) {
                throw new RuntimeException('Không thể lưu tệp ảnh vào thư mục lưu trữ.');
            }
        }

        return [
            'file_path'         => $safeName,
            'original_filename' => basename((string)$file['name']),
            'mime_type'         => $mime,
            'file_size'         => (int)$file['size'],
        ];
    }
}
