<?php

namespace App\Services;

use App\Models\Location;

/**
 * CSV -> location tree. One row = one place with its whole path, one column per level:
 *
 *     খুলনা,খুলনা,দাকোপ,সুতারখালী
 *     খুলনা,বাগেরহাট
 *
 * Missing ancestors are created, existing ones are reused (matched by name under the same parent),
 * so the same file can be imported again safely and nothing is ever deleted.
 */
class LocationImporter
{
    public const MAX_ROWS = 30000;

    public function __construct(private readonly LocationTree $tree) {}

    /**
     * @return array{created:int, existing:int, rows:int, skipped:int}
     */
    public function import(string $csv, bool $hasHeader = false): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv; // Excel's BOM
        $lines = preg_split('/\r\n|\r|\n/', $csv) ?: [];
        $stat = ['created' => 0, 'existing' => 0, 'rows' => 0, 'skipped' => 0];
        $cache = []; // "parentId|name" => Location, avoids a query per repeated parent

        foreach ($lines as $n => $line) {
            if (trim($line) === '' || ($hasHeader && $n === 0)) {
                continue;
            }
            if (++$stat['rows'] > self::MAX_ROWS) {
                $stat['skipped']++;
                continue;
            }
            $cells = array_map('trim', str_getcsv($line, $this->delimiter($line)));
            $parent = null;
            foreach ($cells as $cell) {
                if ($cell === '') {
                    break; // an empty cell ends the path
                }
                $key = ($parent?->id ?? 0).'|'.mb_strtolower($cell);
                if (isset($cache[$key])) {
                    $parent = $cache[$key];
                    $stat['existing']++;
                    continue;
                }
                try {
                    $parent = $this->tree->firstOrCreate($cell, $parent);
                } catch (\DomainException) {
                    $stat['skipped']++;
                    break;
                }
                $cache[$key] = $parent;
                $parent->wasRecentlyCreated ? $stat['created']++ : $stat['existing']++;
            }
        }

        return $stat;
    }

    private function delimiter(string $line): string
    {
        return substr_count($line, ';') > substr_count($line, ',') ? ';' : (substr_count($line, "\t") > substr_count($line, ',') ? "\t" : ',');
    }
}
