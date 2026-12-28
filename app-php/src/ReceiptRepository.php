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

    /**
     * Lấy dữ liệu chi tiêu theo ngày trong tháng (YYYY-MM) và ghép thu nhập (nếu có).
     *
     * @param array<string, int|float> $incomeByDate Ví dụ: ['2026-11-01' => 1000000]
     * @return array<int, array{date:string,income:int,expense:int,net:int,diff_prev:?int,diff_label:string}>
     */
    public function getMonthlyCashflowReport(string $month, array $incomeByDate = []): array
    {
        $sql = 'SELECT DATE(COALESCE(e.purchase_date, r.created_at)) AS tx_date,
                       COALESCE(SUM(e.total_amount), 0) AS total_expense
                FROM expenses e
                LEFT JOIN receipt_uploads r ON r.id = e.receipt_upload_id
                WHERE DATE_FORMAT(COALESCE(e.purchase_date, r.created_at), "%Y-%m") = :month
                GROUP BY tx_date
                ORDER BY tx_date ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':month' => $month]);
        $expenseRows = $stmt->fetchAll() ?: [];

        $merged = [];
        foreach ($expenseRows as $row) {
            $date = (string)($row['tx_date'] ?? '');
            if ($date === '') {
                continue;
            }
            $merged[$date] = [
                'date'    => $date,
                'income'  => (int)round((float)($incomeByDate[$date] ?? 0)),
                'expense' => (int)round((float)($row['total_expense'] ?? 0)),
            ];
        }

        foreach ($incomeByDate as $date => $amount) {
            if (str_starts_with($date, $month . '-') && !isset($merged[$date])) {
                $merged[$date] = [
                    'date'    => $date,
                    'income'  => (int)round((float)$amount),
                    'expense' => 0,
                ];
            }
        }

        ksort($merged);

        $rows = [];
        $prevExpense = null;
        foreach ($merged as $item) {
            $income = $item['income'];
            $expense = $item['expense'];
            $net = $income - $expense;

            if ($prevExpense === null) {
                $diffPrev = null;
                $diffLabel = 'Ngày đầu có dữ liệu';
            } else {
                $diffPrev = $expense - $prevExpense;
                if ($diffPrev > 0) {
                    $diffLabel = 'Cao hơn hôm trước +' . $this->formatVnd($diffPrev);
                } elseif ($diffPrev < 0) {
                    $diffLabel = 'Thấp hơn hôm trước -' . $this->formatVnd(abs($diffPrev));
                } else {
                    $diffLabel = 'Bằng hôm trước (0 đ)';
                }
            }
            $prevExpense = $expense;

            $rows[] = [
                'date'       => $item['date'],
                'income'     => $income,
                'expense'    => $expense,
                'net'        => $net,
                'diff_prev'  => $diffPrev,
                'diff_label' => $diffLabel,
            ];
        }

        return $rows;
    }

    /**
     * Xuất file báo cáo HTML (kèm biểu đồ SVG thu/chi, cột thu nhập tổng, chi tiêu tổng, tổng thu chi âm/dương).
     *
     * @param array<string, int|float> $incomeByDate
     */
    public function exportCashflowReportHtml(string $month, array $incomeByDate = [], bool $download = true): string
    {
        $rows = $this->getMonthlyCashflowReport($month, $incomeByDate);

        $totalIncome = 0;
        $totalExpense = 0;
        foreach ($rows as $r) {
            $totalIncome += $r['income'];
            $totalExpense += $r['expense'];
        }
        $totalNet = $totalIncome - $totalExpense;

        $netStatus = $totalNet > 0 ? 'Dương (+)' : ($totalNet < 0 ? 'Âm (-)' : 'Cân bằng');
        $netClass = $totalNet > 0 ? 'pos' : ($totalNet < 0 ? 'neg' : 'zero');
        $safeMonth = htmlspecialchars($month, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $svgChart = $this->buildCashflowSvg($rows);
        $tableBody = $this->buildReportRowsHtml($rows);

        if ($download && !headers_sent()) {
            $safeFile = preg_replace('/[^0-9\-]/', '', $month) ?: date('Y-m');
            header('Content-Type: text/html; charset=UTF-8');
            header('Content-Disposition: attachment; filename="bao-cao-thu-chi-' . $safeFile . '.html"');
            header('X-Content-Type-Options: nosniff');
        }

        $incFmt = $this->formatVnd($totalIncome);
        $expFmt = $this->formatVnd($totalExpense);
        $netFmt = $this->formatSignedVnd($totalNet);

        return <<<HTML
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Báo cáo thu chi {$safeMonth}</title>
<style>
  body { font-family: system-ui, -apple-system, sans-serif; margin: 24px; color: #111827; background: #fff; }
  h1 { margin: 0 0 6px; font-size: 22px; }
  .sub { color: #4b5563; margin-bottom: 18px; font-size: 13px; }
  .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 18px; }
  .box { border: 1px solid #d1d5db; border-radius: 8px; padding: 14px; background: #f9fafb; }
  .box .lbl { font-size: 12px; color: #4b5563; text-transform: uppercase; }
  .box .val { font-size: 20px; font-weight: 700; margin-top: 6px; }
  .card { border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px; margin-bottom: 18px; }
  table { width: 100%; border-collapse: collapse; font-size: 13px; }
  th, td { border: 1px solid #e5e7eb; padding: 8px 10px; text-align: right; }
  th:first-child, td:first-child, th:nth-child(5), td:nth-child(5) { text-align: left; }
  thead th { background: #0f4c5c; color: #fff; }
  tfoot td { font-weight: 700; background: #f3f4f6; }
  .pos { color: #15803d; font-weight: 600; }
  .neg { color: #b91c1c; font-weight: 600; }
  .zero { color: #374151; font-weight: 600; }
</style>
</head>
<body>
  <h1>Báo cáo thu chi tháng {$safeMonth}</h1>
  <div class="sub">Tổng thể thu chi: <span class="{$netClass}">{$netStatus}</span></div>

  <div class="grid-3">
    <div class="box">
      <div class="lbl">Thu nhập tổng</div>
      <div class="val pos">{$incFmt}</div>
    </div>
    <div class="box">
      <div class="lbl">Chi tiêu tổng (đã dùng)</div>
      <div class="val neg">{$expFmt}</div>
    </div>
    <div class="box">
      <div class="lbl">Tổng cả thu chi (âm / dương)</div>
      <div class="val {$netClass}">{$netFmt}</div>
    </div>
  </div>

  <div class="card">
    <strong>Biểu đồ thu chi theo ngày</strong>
    <div style="margin-top:10px; overflow-x:auto;">{$svgChart}</div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Ngày</th>
        <th>Thu nhập tổng</th>
        <th>Chi tiêu tổng (đã dùng)</th>
        <th>Tổng cả thu chi (âm/dương)</th>
        <th>So với ngày hôm trước</th>
      </tr>
    </thead>
    <tbody>
      {$tableBody}
    </tbody>
    <tfoot>
      <tr>
        <td>Tổng cộng</td>
        <td class="pos">{$incFmt}</td>
        <td class="neg">{$expFmt}</td>
        <td class="{$netClass}">{$netFmt}</td>
        <td>—</td>
      </tr>
    </tfoot>
  </table>
</body>
</html>
HTML;
    }

    private function buildReportRowsHtml(array $rows): string
    {
        if ($rows === []) {
            return '<tr><td colspan="5" style="text-align:center;">Không có dữ liệu trong tháng</td></tr>';
        }

        $html = '';
        foreach ($rows as $r) {
            $date = htmlspecialchars($r['date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $inc = $this->formatVnd($r['income']);
            $exp = $this->formatVnd($r['expense']);
            $net = $this->formatSignedVnd($r['net']);
            $netClass = $r['net'] > 0 ? 'pos' : ($r['net'] < 0 ? 'neg' : 'zero');
            $diff = htmlspecialchars($r['diff_label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            $diffClass = 'zero';
            if ($r['diff_prev'] !== null) {
                $diffClass = $r['diff_prev'] > 0 ? 'neg' : ($r['diff_prev'] < 0 ? 'pos' : 'zero');
            }

            $html .= "<tr><td>{$date}</td><td class=\"pos\">{$inc}</td><td class=\"neg\">{$exp}</td><td class=\"{$netClass}\">{$net}</td><td class=\"{$diffClass}\">{$diff}</td></tr>\n";
        }
        return $html;
    }

    private function buildCashflowSvg(array $rows): string
    {
        if ($rows === []) {
            return '<div style="color:#6b7280;">Chưa có dữ liệu để vẽ biểu đồ.</div>';
        }

        $colWidth = 56;
        $width = max(480, count($rows) * $colWidth + 60);
        $height = 220;
        $baseY = 175;
        $maxVal = 1;

        foreach ($rows as $r) {
            $maxVal = max($maxVal, $r['income'], $r['expense']);
        }

        $bars = '';
        foreach ($rows as $i => $r) {
            $x = 40 + $i * $colWidth;
            $incH = (int)round(($r['income'] / $maxVal) * 140);
            $expH = (int)round(($r['expense'] / $maxVal) * 140);
            $incY = $baseY - $incH;
            $expY = $baseY - $expH;
            $label = htmlspecialchars(substr($r['date'], -5), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            $bars .= "<rect x=\"{$x}\" y=\"{$incY}\" width=\"16\" height=\"{$incH}\" fill=\"#16a34a\" rx=\"2\"/>";
            $bars .= "<rect x=\"" . ($x + 19) . "\" y=\"{$expY}\" width=\"16\" height=\"{$expH}\" fill=\"#dc2626\" rx=\"2\"/>";
            $bars .= "<text x=\"" . ($x + 17) . "\" y=\"196\" font-size=\"10\" text-anchor=\"middle\" fill=\"#374151\">{$label}</text>";
        }

        return <<<SVG
<svg width="{$width}" height="{$height}" viewBox="0 0 {$width} {$height}" xmlns="http://www.w3.org/2000/svg">
  <line x1="30" y1="{$baseY}" x2="{$width}" y2="{$baseY}" stroke="#9ca3af" stroke-width="1"/>
  <rect x="40" y="8" width="10" height="10" fill="#16a34a"/><text x="55" y="17" font-size="11" fill="#111827">Thu nhập</text>
  <rect x="120" y="8" width="10" height="10" fill="#dc2626"/><text x="135" y="17" font-size="11" fill="#111827">Chi tiêu</text>
  {$bars}
</svg>
SVG;
    }

    private function formatVnd(int $amount): string
    {
        return number_format($amount, 0, ',', '.') . ' đ';
    }

    private function formatSignedVnd(int $amount): string
    {
        if ($amount > 0) {
            return '+' . $this->formatVnd($amount);
        }
        if ($amount < 0) {
            return '-' . $this->formatVnd(abs($amount));
        }
        return '0 đ';
    }
}