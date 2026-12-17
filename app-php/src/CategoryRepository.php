<?php
declare(strict_types=1);

class CategoryRepository
{
    public function __construct(private PDO $pdo) {}

    public function all(): array
    {
        return $this->pdo->query('SELECT id, name, created_at FROM categories ORDER BY id ASC')->fetchAll();
    }

    public function create(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('Tên nhóm chi tiêu không được để trống.');
        }
        $stmt = $this->pdo->prepare('INSERT INTO categories (name) VALUES (:name)');
        $stmt->execute([':name' => $name]);
        return (int)$this->pdo->lastInsertId();
    }
}
