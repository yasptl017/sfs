<?php

namespace App\Support;

/**
 * Reads the "initial logins" CSV (office, role, username, temporary_password) that
 * bootstraps the first division and range accounts. Returns plain rows; creating the
 * user accounts from them is left to the admin facility so the file stays side-effect free.
 */
class InitialLogins
{
    /**
     * Absolute path to the configured CSV, or null when it is missing.
     */
    public static function path(): ?string
    {
        $path = (string) config('admin.initial_logins_path');

        return $path !== '' && is_file($path) ? $path : null;
    }

    /**
     * Parse the CSV into normalised rows.
     *
     * @return list<array{office: string, role: string, username: string, temporary_password: string}>
     */
    public static function rows(): array
    {
        $path = self::path();
        if ($path === null) {
            return [];
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return [];
        }

        $header = null;
        $rows = [];
        try {
            while (($cells = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                // skip fully blank lines
                if ($cells === [null] || (count($cells) === 1 && trim((string) $cells[0]) === '')) {
                    continue;
                }
                if ($header === null) {
                    $header = array_map(fn ($c) => strtolower(trim((string) $c)), $cells);
                    continue;
                }
                $row = [];
                foreach ($header as $i => $key) {
                    $row[$key] = isset($cells[$i]) ? trim((string) $cells[$i]) : '';
                }
                if (($row['username'] ?? '') === '') {
                    continue;
                }
                $rows[] = [
                    'office' => $row['office'] ?? '',
                    'role' => strtolower($row['role'] ?? 'range'),
                    'username' => $row['username'] ?? '',
                    'temporary_password' => $row['temporary_password'] ?? '',
                ];
            }
        } finally {
            fclose($handle);
        }

        return $rows;
    }
}
