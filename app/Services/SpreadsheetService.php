<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SpreadsheetService
{
    /** @param array<int,array<int,mixed>> $rows */
    public function download(string $filename, array $headings, iterable $rows): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $writer = new Writer;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headings));
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues(array_map(fn ($v) => is_scalar($v) || $v === null ? $v : (string) $v, $row)));
        }
        $writer->close();

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /** Read the first sheet into an array of associative rows keyed by the header row. */
    public function read(string $path): array
    {
        $reader = new Reader;
        $reader->open($path);
        $rows = [];
        $headers = null;
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $values = array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : (is_string($v) ? trim($v) : $v), $row->toArray());
                if ($headers === null) {
                    $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $values);

                    continue;
                }
                if (! array_filter($values, fn ($v) => $v !== null && $v !== '')) {
                    continue;
                }
                $assoc = [];
                foreach ($headers as $i => $h) {
                    $assoc[$h] = $values[$i] ?? null;
                }
                $rows[] = $assoc;
            }
            break;
        }
        $reader->close();

        return $rows;
    }
}
