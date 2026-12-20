<?php

namespace App\Updates;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

/**
 * Database backup in plain PHP – no mysqldump or pg_dump needed, same format on MariaDB, PostgreSQL and SQLite.
 *
 * The file (`*.jsonl.gz`) holds only rows: a header line, then one line per row. The table structure comes
 * from the migrations of the Pulsar version that made the backup, so a restore first runs that version's
 * `migrate:fresh` (`php artisan pulsar:backup-restore` does both).
 */
final class DatabaseBackup
{
    public const FORMAT = 'pulsar-backup';

    /** Rebuilt by the migrations themselves. */
    private const SKIPPED_TABLES = ['migrations'];

    public static function directory(): string
    {
        return storage_path('app/private/backups');
    }

    public static function newPath(?string $version): string
    {
        return self::directory().'/'.($version ?? 'unknown').'-'.CarbonImmutable::now()->format('Y-m-d-His').'.jsonl.gz';
    }

    /**
     * @return int Number of rows saved.
     */
    public function dump(string $path, ?string $version): int
    {
        File::ensureDirectoryExists(dirname($path));
        $partial = $path.'.partial';
        $file = gzopen($partial, 'wb6');

        if ($file === false) {
            throw new RuntimeException("Cannot write {$path}.");
        }

        $rows = 0;

        try {
            $this->writeLine($file, [
                'format' => self::FORMAT,
                'format_version' => 1,
                'pulsar_version' => $version,
                'driver' => DB::connection()->getDriverName(),
                'created_at' => CarbonImmutable::now()->toIso8601String(),
            ]);

            foreach ($this->tables() as $table) {
                $query = DB::table($table);

                if (Schema::hasColumn($table, 'id')) {
                    $query->orderBy('id');
                }

                foreach ($query->cursor() as $row) {
                    $this->writeLine($file, ['t' => $table, 'r' => (array) $row]);
                    $rows++;
                }
            }
        } finally {
            gzclose($file);
        }

        File::move($partial, $path);

        return $rows;
    }

    /**
     * Load a backup into the current tables (made by the same Pulsar version's migrations). Existing rows of
     * the backed-up tables are replaced; columns or tables the database no longer has are skipped.
     *
     * @return int Number of rows restored.
     */
    public function restore(string $path): int
    {
        $file = is_file($path) ? gzopen($path, 'rb') : false;

        if ($file === false) {
            throw new RuntimeException("Cannot read {$path}.");
        }

        try {
            $header = $this->readLine($file);

            if (($header['format'] ?? null) !== self::FORMAT) {
                throw new RuntimeException("{$path} is not a Pulsar backup.");
            }

            return Schema::withoutForeignKeyConstraints(fn (): int => $this->insertRows($file));
        } finally {
            gzclose($file);
        }
    }

    /**
     * @param  resource  $file
     */
    private function insertRows($file): int
    {
        $tables = $this->tables();

        // Empty children before parents, so no foreign key blocks a delete.
        foreach (array_reverse($tables) as $table) {
            DB::table($table)->delete();
        }

        $columns = [];
        $selfReferences = [];
        $batch = [];
        $table = null;
        $rows = 0;

        while (($line = $this->readLine($file)) !== null) {
            $lineTable = (string) $line['t'];

            if (! in_array($lineTable, $tables, true)) {
                continue;
            }

            if ($lineTable !== $table || count($batch) >= 200) {
                $this->insertBatch($table, $batch, $selfReferences[$table] ?? []);
                $batch = [];
                $table = $lineTable;
            }

            if (! isset($columns[$table])) {
                $columns[$table] = array_flip(Schema::getColumnListing($table));
                $selfReferences[$table] = $this->selfReferencingColumns($table);
            }

            $batch[] = array_intersect_key((array) $line['r'], $columns[$table]);
            $rows++;
        }

        $this->insertBatch($table, $batch, $selfReferences[$table] ?? []);
        $this->resetSequences(array_keys($columns));

        return $rows;
    }

    /**
     * Insert rows; columns pointing to the same table (e.g. parent_id) are filled in afterwards, because the
     * row they point to may come later.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $selfReferences
     */
    private function insertBatch(?string $table, array $rows, array $selfReferences): void
    {
        if ($table === null || $rows === []) {
            return;
        }

        $links = [];

        if ($selfReferences !== []) {
            foreach ($rows as $index => $row) {
                $values = array_filter(array_intersect_key($row, array_flip($selfReferences)), fn (mixed $value): bool => $value !== null);

                if ($values !== [] && isset($row['id'])) {
                    $links[$row['id']] = $values;
                    $rows[$index] = [...$row, ...array_fill_keys(array_keys($values), null)];
                }
            }
        }

        DB::table($table)->insert($rows);

        foreach ($links as $id => $values) {
            DB::table($table)->where('id', $id)->update($values);
        }
    }

    /**
     * @return list<string>
     */
    private function selfReferencingColumns(string $table): array
    {
        return collect(Schema::getForeignKeys($table))
            ->filter(fn (array $key): bool => $key['foreign_table'] === $table)
            ->flatMap(fn (array $key): array => $key['columns'])
            ->values()
            ->all();
    }

    /**
     * PostgreSQL keeps auto-increment counters apart from the rows: move them past the restored ids.
     *
     * @param  list<string>  $tables
     */
    private function resetSequences(array $tables): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($tables as $table) {
            if (! Schema::hasColumn($table, 'id')) {
                continue;
            }

            try {
                DB::statement(
                    'SELECT setval(pg_get_serial_sequence(?, \'id\'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM '.DB::getQueryGrammar()->wrapTable($table),
                    [$table],
                );
            } catch (Throwable) {
                // No sequence (id not auto-incrementing): nothing to reset.
            }
        }
    }

    /**
     * Tables to back up, parents before the tables whose foreign keys point to them – PostgreSQL checks
     * foreign keys on every insert, even with "foreign key checks" off.
     *
     * @return list<string>
     */
    private function tables(): array
    {
        $tables = array_values(array_diff(Schema::getTableListing(schemaQualified: false), self::SKIPPED_TABLES));
        $parents = [];

        foreach ($tables as $table) {
            $parents[$table] = collect(Schema::getForeignKeys($table))
                ->pluck('foreign_table')
                ->intersect($tables)
                ->reject(fn (string $parent): bool => $parent === $table)
                ->unique()
                ->values()
                ->all();
        }

        $ordered = [];

        while ($parents !== []) {
            $ready = array_keys(array_filter($parents, fn (array $tableParents): bool => array_diff($tableParents, $ordered) === []));

            // A foreign key cycle: keep the remaining tables in name order.
            $ready = $ready === [] ? array_keys($parents) : $ready;
            sort($ready);

            foreach ($ready as $table) {
                $ordered[] = $table;
                unset($parents[$table]);
            }
        }

        return $ordered;
    }

    /**
     * @param  resource  $file
     * @param  array<string, mixed>  $data
     */
    private function writeLine($file, array $data): void
    {
        gzwrite($file, json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE).PHP_EOL);
    }

    /**
     * @param  resource  $file
     * @return array<string, mixed>|null
     */
    private function readLine($file): ?array
    {
        while (($line = gzgets($file)) !== false) {
            if (trim($line) !== '') {
                return json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            }
        }

        return null;
    }
}
