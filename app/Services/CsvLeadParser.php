<?php

namespace App\Services;

/**
 * Reads pasted or uploaded CSV text into lead rows. Handles a BOM, comma,
 * semicolon or tab delimiters, quoted fields, blank lines and English or
 * Arabic column headings.
 */
class CsvLeadParser
{
    public const MAX_ROWS = 2000;

    private const HEADINGS = [
        'name' => ['name', 'full name', 'fullname', 'contact', 'contact name', 'lead', 'الاسم', 'اسم', 'الاسم الكامل', 'جهة الاتصال'],
        'company' => ['company', 'company name', 'organization', 'organisation', 'business', 'account', 'الشركة', 'اسم الشركة', 'شركة', 'المنشاة'],
        'email' => ['email', 'e-mail', 'email address', 'mail', 'البريد', 'البريد الالكتروني', 'البريد الإلكتروني', 'ايميل', 'الايميل'],
        'phone' => ['phone', 'mobile', 'tel', 'telephone', 'phone number', 'cell', 'whatsapp', 'التليفون', 'الهاتف', 'الموبايل', 'رقم التليفون', 'رقم الهاتف', 'تليفون', 'موبايل'],
    ];

    /**
     * @return array{rows: list<array{line: int, name: ?string, company: ?string, email: ?string, phone: ?string}>, errors: list<array{line: int, message: string}>}
     */
    public function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv;
        $csv = str_replace(["\r\n", "\r"], "\n", $csv);

        $lines = preg_split('/\n/', $csv) ?: [];
        $firstLine = '';
        foreach ($lines as $line) {
            if (trim($line) !== '') {
                $firstLine = $line;
                break;
            }
        }
        if ($firstLine === '') {
            return ['rows' => [], 'errors' => [['line' => 1, 'message' => 'The CSV is empty.']]];
        }

        $delimiter = $this->delimiter($firstLine);
        $stream = fopen('php://memory', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        $map = null;
        $rows = [];
        $errors = [];
        $line = 0;

        while (($record = fgetcsv($stream, 0, $delimiter, '"', '')) !== false) {
            $line++;
            if ($record === [null] || trim(implode('', array_map('strval', $record))) === '') {
                continue;
            }

            if ($map === null) {
                $map = $this->headerMap($record);
                if ($map === []) {
                    fclose($stream);

                    return ['rows' => [], 'errors' => [['line' => $line, 'message' => 'No recognised columns. Use a header row with name, company, email and phone.']]];
                }

                continue;
            }

            $row = ['line' => $line, 'name' => null, 'company' => null, 'email' => null, 'phone' => null];
            foreach ($map as $index => $field) {
                $value = isset($record[$index]) ? trim((string) $record[$index]) : '';
                $row[$field] = $value === '' ? null : $value;
            }

            if ($row['name'] === null && $row['company'] === null && $row['email'] === null && $row['phone'] === null) {
                $errors[] = ['line' => $line, 'message' => 'Row has no name, company, email or phone.'];

                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                $errors[] = ['line' => $line, 'message' => 'Row limit of '.self::MAX_ROWS.' reached; remaining rows were not read.'];
                break;
            }

            $rows[] = $row;
        }
        fclose($stream);

        if ($map !== null && $rows === [] && $errors === []) {
            $errors[] = ['line' => $line, 'message' => 'The CSV has a header but no rows.'];
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    private function delimiter(string $line): string
    {
        $best = ',';
        $max = -1;
        foreach ([',', ';', "\t", '|'] as $candidate) {
            $count = substr_count($line, $candidate);
            if ($count > $max) {
                $max = $count;
                $best = $candidate;
            }
        }

        return $best;
    }

    /**
     * @param  list<string|null>  $header
     * @return array<int, string> column index => field
     */
    private function headerMap(array $header): array
    {
        $map = [];
        foreach ($header as $index => $cell) {
            $label = mb_strtolower(trim((string) $cell), 'UTF-8');
            foreach (self::HEADINGS as $field => $names) {
                if (! in_array($field, $map, true) && in_array($label, array_map(fn ($n) => mb_strtolower($n, 'UTF-8'), $names), true)) {
                    $map[$index] = $field;
                }
            }
        }

        return $map;
    }
}
