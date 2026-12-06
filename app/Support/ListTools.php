<?php

namespace App\Support;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shared list helpers for every register / list screen:
 *  - sorting by a whitelisted column (?sort=key&dir=asc|desc), done in the database so it covers all pages;
 *  - rows per page (?per_page=25|50|100|200);
 *  - export of the filtered + sorted list (?export=csv|xlsx|pdf) - every matching row, not only the current page.
 */
class ListTools
{
    public const PER_PAGE = [25, 50, 100, 200];

    public const EXPORTS = ['csv' => 'CSV', 'xlsx' => 'Excel', 'pdf' => 'PDF'];

    /** Largest export (protects the server; the screen says when a list is cut). */
    public const EXPORT_LIMIT = 50000;

    public static function perPage(Request $request, int $default = 50): int
    {
        $n = (int) $request->query('per_page', $default);

        return in_array($n, self::PER_PAGE, true) ? $n : $default;
    }

    /**
     * @param  array<string, string|array|Closure>  $columns  key => column, [columns...] or fn($query, $dir)
     * @param  array{0:string,1:string}|null  $default  [key, dir] used when nothing is chosen (null = leave the query's own order)
     */
    public static function sort($query, Request $request, array $columns, ?array $default = null, ?string $tieBreaker = null): void
    {
        $key = (string) $request->query('sort', '');
        $dir = strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        if (! isset($columns[$key])) {
            if (! $default) {
                return;
            }
            [$key, $dir] = $default;
        }
        $query->reorder();
        $col = $columns[$key];
        if ($col instanceof Closure) {
            $col($query, $dir);
        } else {
            foreach (is_array($col) ? $col : [$col] as $c) {
                $query->orderBy($c, $dir);
            }
        }
        $tie = $tieBreaker ?? (method_exists($query, 'getModel') ? $query->getModel()->getQualifiedKeyName() : null);
        if ($tie) {
            $query->orderBy($tie, $dir);   // stable order between pages
        }
    }

    /** Free-text search (?q=) over the given columns of all records (not only the page on screen). */
    public static function search($query, Request $request, array $columns, string $param = 'q'): void
    {
        $term = trim((string) $request->query($param, ''));
        if ($term === '') {
            return;
        }
        $query->where(function ($w) use ($columns, $term) {
            foreach ($columns as $c) {
                $w->orWhere($c, 'like', '%'.addcslashes($term, '%_\\').'%');
            }
            if (ctype_digit($term)) {
                $w->orWhere(in_array('serial_number', $columns, true) ? 'serial_number' : $columns[0], $term);
            }
        });
    }

    public static function exportFormat(Request $request): ?string
    {
        $f = $request->query('export');

        return is_string($f) && isset(self::EXPORTS[$f]) ? $f : null;
    }

    /**
     * Streams the export.
     *
     * @param  array<int, array{0:string,1:string|Closure,2?:string}>  $columns  [label, attribute or fn($row), type text|money|number|date]
     * @param  iterable  $rows  query cursor / collection
     * @param  array<int, string>  $filters  human readable filter lines printed above the table
     */
    public static function export(string $format, string $title, array $columns, iterable $rows, array $filters = [], ?string $filename = null): Response
    {
        $name = $filename !== null ? preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) : Str::slug($title).'-'.now()->timezone('Asia/Kolkata')->format('Ymd-His');
        $headers = array_map(fn ($c) => [$c[0], $c[2] ?? 'text'], $columns);
        $classes = new \ArrayObject;   // row styles ('subtotal-row', 'grand-total-row') of report rows, by position
        $values = function () use ($rows, $columns, $classes) {
            $n = 0;
            foreach ($rows as $row) {
                if (++$n > self::EXPORT_LIMIT) {
                    break;
                }
                $classes[$n - 1] = is_array($row) ? ($row['_class'] ?? null) : null;
                yield array_map(function ($c) use ($row) {
                    $v = $c[1] instanceof Closure ? ($c[1])($row) : data_get($row, $c[1]);
                    if ($v instanceof \DateTimeInterface) {
                        $v = $v->format('d-m-Y');
                    }
                    if (($c[2] ?? 'text') === 'date' && is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}/', $v)) {
                        $v = \Illuminate\Support\Carbon::parse($v)->format('d-m-Y');
                    }

                    return is_bool($v) ? ($v ? 'Yes' : 'No') : $v;
                }, $columns);
            }
        };
        $generated = 'Generated '.now()->timezone('Asia/Kolkata')->format('d M Y H:i').' by '.(auth()->user()?->name ?? '').' - financial year '.(CurrentFinancialYear::model()?->code ?? '');

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($values, $headers) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");   // UTF-8 mark: Excel then shows Gujarati correctly
                fputcsv($out, array_column($headers, 0), ',', '"', '');
                foreach ($values() as $row) {
                    fputcsv($out, array_map(fn ($v) => is_float($v) ? round($v, 2) : $v, $row), ',', '"', '');
                }
                fclose($out);
            }, $name.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        if ($format === 'xlsx') {
            $path = tempnam(sys_get_temp_dir(), 'xls');
            XlsxWriter::write($path, $title, $headers, $values(), array_merge([$title], $filters, [$generated]), $classes);

            return response()->download($path, $name.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend();
        }

        // PDF: a clean print page; the browser's print dialog opens and "Save as PDF" produces the file (Gujarati prints correctly)
        $all = iterator_to_array($values(), false);

        return response()->view('exports.print', [
            'title' => $title, 'headers' => $headers, 'rows' => $all, 'filters' => $filters, 'generated' => $generated, 'classes' => $classes->getArrayCopy(),
            'cut' => $all && count($all) >= self::EXPORT_LIMIT,
        ]);
    }

    /** "Field: value" lines of the filters in use, for the export heading. */
    public static function filterLines(Request $request, array $labels): array
    {
        $lines = [];
        foreach ($labels as $key => $label) {
            $v = $request->query($key);
            if ($v !== null && $v !== '' && ! is_array($v)) {
                $lines[] = $label.': '.$v;
            }
        }
        if ($s = $request->query('sort')) {
            $lines[] = 'Sorted by: '.$s.' ('.($request->query('dir') === 'desc' ? 'descending' : 'ascending').')';
        }

        return $lines;
    }
}
