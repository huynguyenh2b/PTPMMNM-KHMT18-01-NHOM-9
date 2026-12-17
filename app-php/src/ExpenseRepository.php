<?php
declare(strict_types=1);

class ExpenseRepository
{
    public function __construct(private PDO $pdo) {}

    public static function validatePayload(array $input): array
    {
        $errors = [];

        $storeName = trim((string)($input['store_name'] ?? ''));
        $purchaseDate = trim((string)($input['purchase_date'] ?? ''));
        $rawAmount = str_replace(['.', ',', ' '], '', trim((string)($input['total_amount'] ?? '')));
        $categoryId = (int)($input['category_id'] ?? 0);
        $note = trim((string)($input['note'] ?? ''));

        if ($purchaseDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $purchaseDate)) {
            $errors['purchase_date'] = 'Ngày mua phải đúng định dạng YYYY-MM-DD.';
        } else {
            [$y, $m, $d] = array_map('intval', explode('-', $purchaseDate));
            if (!checkdate($m, $d, $y)) {
                $errors['purchase_date'] = 'Ngày mua không tồn tại trên lịch.';
            }
        }

        if ($rawAmount === '' || !ctype_digit($rawAmount) || (int)$rawAmount <= 0) {
            $errors['total_amount'] = 'Tổng tiền phải là số nguyên dương (VNĐ).';
        }

        if ($categoryId <= 0) {
            $errors['category_id'] = 'Vui lòng chọn nhóm chi tiêu.';
        }

        return [
            'errors' => $errors,
            'clean'  => [
                'store_name'    => $storeName !== '' ? $storeName : null,
                'purchase_date' => $purchaseDate,
                'total_amount'  => ctype_digit($rawAmount) ? (int)$rawAmount : 0,
                'category_id'   => $categoryId,
                'note'          => $note !== '' ? $note : null,
            ],
        ];
    }

    public function create(array $data, ?int $receiptId = null): int
    {
        if ($receiptId !== null) {
            $check = $this->pdo->prepare('SELECT id FROM expenses WHERE receipt_id = :rid');
            $check->execute([':rid' => $receiptId]);
            if ($check->fetch()) {
                throw new RuntimeException('Hóa đơn này đã được xác nhận lưu vào sổ trước đó.');
            }
        }

        $sql = 'INSERT INTO expenses (receipt_id, category_id, store_name, purchase_date, total_amount, status, note)
                VALUES (:receipt_id, :category_id, :store_name, :purchase_date, :total_amount, :status, :note)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':receipt_id'    => $receiptId,
            ':category_id'   => $data['category_id'],
            ':store_name'    => $data['store_name'],
            ':purchase_date' => $data['purchase_date'],
            ':total_amount'  => $data['total_amount'],
            ':status'        => 'confirmed',
            ':note'          => $data['note'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $sql = 'UPDATE expenses
                SET category_id = :category_id, store_name = :store_name,
                    purchase_date = :purchase_date, total_amount = :total_amount, note = :note
                WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':category_id'   => $data['category_id'],
            ':store_name'    => $data['store_name'],
            ':purchase_date' => $data['purchase_date'],
            ':total_amount'  => $data['total_amount'],
            ':note'          => $data['note'],
            ':id'            => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM expenses WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT e.*, c.name AS category_name, r.file_path AS receipt_file
                FROM expenses e
                JOIN categories c ON c.id = e.category_id
                LEFT JOIN receipt_uploads r ON r.id = e.receipt_id
                WHERE e.id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function list(?string $month = null, ?int $categoryId = null): array
    {
        $where = ["e.status = 'confirmed'"];
        $params = [];

        if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $where[] = 'DATE_FORMAT(e.purchase_date, "%Y-%m") = :month';
            $params[':month'] = $month;
        }
        if ($categoryId !== null && $categoryId > 0) {
            $where[] = 'e.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }

        $sql = 'SELECT e.*, c.name AS category_name, r.file_path AS receipt_file
                FROM expenses e
                JOIN categories c ON c.id = e.category_id
                LEFT JOIN receipt_uploads r ON r.id = e.receipt_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY e.purchase_date DESC, e.id DESC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function summaryByMonth(string $month): array
    {
        $sqlTotal = 'SELECT COALESCE(SUM(total_amount), 0) AS total, COUNT(*) AS count
                     FROM expenses
                     WHERE status = "confirmed" AND DATE_FORMAT(purchase_date, "%Y-%m") = :month';
        $stmt = $this->pdo->prepare($sqlTotal);
        $stmt->execute([':month' => $month]);
        $overall = $stmt->fetch();

        $sqlCat = 'SELECT c.id, c.name, COUNT(e.id) AS tx_count, COALESCE(SUM(e.total_amount), 0) AS total
                   FROM categories c
                   LEFT JOIN expenses e
                     ON e.category_id = c.id
                     AND e.status = "confirmed"
                     AND DATE_FORMAT(e.purchase_date, "%Y-%m") = :month
                   GROUP BY c.id, c.name
                   ORDER BY total DESC, c.id ASC';
        $stmtCat = $this->pdo->prepare($sqlCat);
        $stmtCat->execute([':month' => $month]);

        return [
            'month'      => $month,
            'total'      => (int)$overall['total'],
            'count'      => (int)$overall['count'],
            'categories' => $stmtCat->fetchAll(),
        ];
    }
}
