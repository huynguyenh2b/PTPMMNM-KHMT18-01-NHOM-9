<?php

declare(strict_types=1);

final class BudgetRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function evaluateStatus(float $spent, float $budget, int $threshold = 80): array
    {
        if ($budget <= 0) {
            return [
                'status' => 'unconfigured',
                'ratio' => 0.0,
                'remaining' => 0.0,
                'over_amount' => 0.0,
            ];
        }

        $ratio = ($spent / $budget) * 100;
        $overAmount = max(0.0, round($spent - $budget, 2));
        $remaining = max(0.0, round($budget - $spent, 2));

        if ($spent >= $budget) {
            $status = 'exceeded';
        } elseif ($ratio >= $threshold) {
            $status = 'warning';
        } else {
            $status = 'ok';
        }

        return [
            'status' => $status,
            'ratio' => round($ratio, 1),
            'remaining' => $remaining,
            'over_amount' => $overAmount,
        ];
    }

    public function upsertBudget(string $monthKey, ?int $categoryId, float $amount, int $threshold = 80): void
    {
        $threshold = max(1, min(100, $threshold));

        if ($categoryId === null) {
            $existingId = $this->findMonthlyTotalBudgetId($monthKey);
            if ($existingId !== null) {
                $stmt = $this->pdo->prepare(
                    'UPDATE monthly_budgets
                     SET budget_amount = :amount, warning_threshold = :threshold
                     WHERE id = :id'
                );
                $stmt->execute([
                    'id' => $existingId,
                    'amount' => $amount,
                    'threshold' => $threshold,
                ]);
                return;
            }
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO monthly_budgets (month_key, category_id, budget_amount, warning_threshold)
             VALUES (:month_key, :category_id, :amount, :threshold)
             ON DUPLICATE KEY UPDATE
               budget_amount = VALUES(budget_amount),
               warning_threshold = VALUES(warning_threshold)'
        );
        $stmt->execute([
            'month_key' => $monthKey,
            'category_id' => $categoryId,
            'amount' => $amount,
            'threshold' => $threshold,
        ]);
    }

    public function getMonthSummary(string $monthKey): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.id, b.month_key, b.category_id, b.budget_amount, b.warning_threshold, c.name AS category_name
             FROM monthly_budgets b
             LEFT JOIN categories c ON c.id = b.category_id
             WHERE b.month_key = :month_key
             ORDER BY (b.category_id IS NULL) DESC, c.name ASC'
        );
        $stmt->execute(['month_key' => $monthKey]);
        $budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $spentByCategory = $this->getSpentByCategory($monthKey);
        $totalSpent = array_sum($spentByCategory);

        $items = [];
        foreach ($budgets as $row) {
            $catId = $row['category_id'] !== null ? (int) $row['category_id'] : null;
            $budgetAmount = (float) $row['budget_amount'];
            $threshold = (int) $row['warning_threshold'];
            $spent = $catId === null ? (float) $totalSpent : (float) ($spentByCategory[$catId] ?? 0.0);

            $eval = self::evaluateStatus($spent, $budgetAmount, $threshold);
            $items[] = $row + [
                'spent' => $spent,
                'status' => $eval['status'],
                'ratio' => $eval['ratio'],
                'remaining' => $eval['remaining'],
                'over_amount' => $eval['over_amount'],
            ];
        }

        return [
            'month_key' => $monthKey,
            'total_spent' => (float) $totalSpent,
            'items' => $items,
        ];
    }

    public function previewExpenseImpact(string $expenseDate, ?int $categoryId, float $amount): array
    {
        $monthKey = substr($expenseDate, 0, 7);
        $summary = $this->getMonthSummary($monthKey);
        $warnings = [];

        foreach ($summary['items'] as $item) {
            $appliesToTotal = $item['category_id'] === null;
            $appliesToCategory = $categoryId !== null && (int) $item['category_id'] === $categoryId;
            if (!$appliesToTotal && !$appliesToCategory) {
                continue;
            }

            $budget = (float) $item['budget_amount'];
            $threshold = (int) $item['warning_threshold'];
            $projectedSpent = (float) $item['spent'] + $amount;
            $eval = self::evaluateStatus($projectedSpent, $budget, $threshold);

            if ($eval['status'] === 'warning' || $eval['status'] === 'exceeded') {
                $warnings[] = [
                    'scope' => $appliesToTotal ? 'Tổng tháng' : ($item['category_name'] ?? 'Danh mục'),
                    'status' => $eval['status'],
                    'budget' => $budget,
                    'projected_spent' => $projectedSpent,
                    'ratio' => $eval['ratio'],
                    'over_amount' => $eval['over_amount'],
                ];
            }
        }

        return [
            'has_warnings' => count($warnings) > 0,
            'warnings' => $warnings,
        ];
    }

    private function findMonthlyTotalBudgetId(string $monthKey): ?int
    {
        $stmt = $this->pdo->prepare(
            'SELECT id FROM monthly_budgets WHERE month_key = :month_key AND category_id IS NULL LIMIT 1'
        );
        $stmt->execute(['month_key' => $monthKey]);
        $id = $stmt->fetchColumn();
        return $id !== false ? (int) $id : null;
    }

    private function getSpentByCategory(string $monthKey): array
    {
        $startDate = $monthKey . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));

        $stmt = $this->pdo->prepare(
            'SELECT category_id, COALESCE(SUM(amount), 0) AS total
             FROM expenses
             WHERE expense_date BETWEEN :start_date AND :end_date
             GROUP BY category_id'
        );
        $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $map[(int) $row['category_id']] = (float) $row['total'];
        }
        return $map;
    }
}
