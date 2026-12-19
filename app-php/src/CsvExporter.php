<?php
declare(strict_types=1);

class CsvExporter
{
    private static function sanitizeCell(mixed $val): string
    {
        $str = (string)($val ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/',$str)) {
            return "'" . $str;
        }
        return $str;
    }

    public static function streamExpenses(array $expenses, string $filename): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        // Ghi UTF-8 BOM để mở tiếng Việt chuẩn trên Excel / LibreOffice Calc
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, ['ID', 'Ngay_mua', 'Cua_hang', 'Nhom_chi', 'Tong_tien_VND', 'Ma_hoa_don_anh', 'Ghi_chu']);
        foreach ($expenses as $row) {
            fputcsv($out, [
                $row['id'],
                $row['purchase_date'],
                $row['store_name'] ?? '',
                $row['category_name'],
                $row['total_amount'],
                $row['receipt_file'] ?? '',
                $row['note'] ?? '',
            ]);
        }
        fclose($out);
        exit;
    }
}
