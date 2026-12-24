<?php

namespace App\Http\Controllers\Concerns;

use Symfony\Component\HttpFoundation\StreamedResponse;

trait ExportsCsv
{
    protected function csv(string $name, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $file = fopen('php://output', 'w');
            fwrite($file, "\u{FEFF}");
            fputcsv($file, $headers, escape: '');

            foreach ($rows as $row) {
                fputcsv($file, array_map($this->safeCell(...), $row), escape: '');
            }

            fclose($file);
        }, $name . '-' . now()->format('Ymd-His') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function safeCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^\s*[=+\-@\t\r]/', $value) ? "'{$value}" : $value;
    }
}
