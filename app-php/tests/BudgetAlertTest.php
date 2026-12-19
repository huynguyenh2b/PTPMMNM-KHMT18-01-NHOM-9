<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/BudgetRepository.php';

$cases = [
    [79000.0, 100000.0, 80, 'ok', 0.0],
    [80000.0, 100000.0, 80, 'warning', 0.0],
    [100000.0, 100000.0, 80, 'exceeded', 0.0],
    [125000.0, 100000.0, 80, 'exceeded', 25000.0],
    [50000.0, 0.0, 80, 'unconfigured', 0.0],
];

foreach ($cases as [$spent, $budget, $threshold, $expectedStatus, $expectedOver]) {
    $res = BudgetRepository::evaluateStatus($spent, $budget, $threshold);
    if ($res['status'] !== $expectedStatus || $res['over_amount'] !== $expectedOver) {
        fwrite(STDERR, "FAIL for spent={$spent}, budget={$budget}\n");
        exit(1);
    }
}

echo "BudgetAlertTest OK\n";
