<?php
declare(strict_types=1);

class ReceiptRepository
{
    public function __construct(private PDO $pdo) {}

    public function createUpload(string $uuid, array $fileMeta): int
    {
        $sql = 'INSERT INTO receipt_uploads (request_uuid, file_path, original_filename, mime_type, file_size, ocr_status)
                VALUES (:uuid, :file_path, :original_filename, :mime_type, :file_size, :status)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':uuid'              => $uuid,
            ':file_path'         => $fileMeta['file_path'],
            ':original_filename' => $fileMeta['original_filename'],
            ':mime_type'         => $fileMeta['mime_type'],
            ':file_size'         => $fileMeta['file_size'],
            ':status'            => 'processing',
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM receipt_uploads WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function markCompleted(int $id, array $ocrData): void
    {
        $sql = 'UPDATE receipt_uploads
                SET ocr_status = :status, raw_ocr_json = :raw_json, model_version = :model_version, error_message = NULL
                WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':status'        => 'completed',
            ':raw_json'      => json_encode($ocrData, JSON_UNESCAPED_UNICODE),
            ':model_version' => $ocrData['model_version'] ?? null,
            ':id'            => $id,
        ]);
    }

    public function markFailed(int $id, string $errorMessage): void
    {
        $sql = 'UPDATE receipt_uploads
                SET ocr_status = :status, error_message = :error_message
                WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':status'        => 'failed',
            ':error_message' => $errorMessage,
            ':id'            => $id,
        ]);
    }
}
