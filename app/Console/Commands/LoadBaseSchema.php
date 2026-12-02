<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the application's tables on an EMPTY database (new staging, a fresh
 * local setup, a test database).
 *
 * The original tables were never written as migrations: database/migrations
 * only holds later changes. database/schema/base-schema.sql is a structure-only
 * dump of production (no rows), and base-migrations.txt lists the migrations
 * that dump already contains, so `migrate` afterwards only runs newer ones.
 *
 *   php artisan db:load-base-schema --force
 *   php artisan migrate --force
 *
 * Refuses to run when the database already has the application's tables, so it
 * can never touch production or any database holding data.
 */
class LoadBaseSchema extends Command
{
    protected $signature = 'db:load-base-schema {--force : Required; confirms the target database is a new, empty one}';

    protected $description = 'Create the application tables on an empty database from database/schema/base-schema.sql';

    private const GUARD_TABLES = ['users', 'clients', 'tasks', 'drivers', 'locations'];

    public function handle()
    {
        $existing = array_values(array_filter(self::GUARD_TABLES, fn ($t) => Schema::hasTable($t)));

        if ($existing) {
            $this->error('Refusing: this database already has application tables (' . implode(', ', $existing) . ').');
            $this->line('This command only initialises a new, empty database.');

            return self::FAILURE;
        }

        if (!$this->option('force')) {
            $this->error('Add --force to confirm that ' . DB::getDatabaseName() . ' is a new, empty database.');

            return self::FAILURE;
        }

        $sqlPath        = database_path('schema/base-schema.sql');
        $migrationsPath = database_path('schema/base-migrations.txt');

        if (!is_file($sqlPath)) {
            $this->error("Missing {$sqlPath}.");

            return self::FAILURE;
        }

        $statements = $this->statements(file_get_contents($sqlPath));
        $this->info('Creating tables (' . count($statements) . ' statements) in ' . DB::getDatabaseName() . '…');

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach ($statements as $sql) {
                // One statement at a time: a multi-statement exec would hide errors after the first.
                DB::unprepared($sql);
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $repository = app('migration.repository');

        if (!$repository->repositoryExists()) {
            $repository->createRepository();
        }

        $already = $repository->getRan();
        $marked  = 0;

        foreach ($this->baseMigrations($migrationsPath) as $migration) {
            if (!in_array($migration, $already, true)) {
                $repository->log($migration, 1);
                $marked++;
            }
        }

        $this->info("Done. Marked {$marked} migrations as already contained in the base schema.");
        $this->line('Next: php artisan migrate --force   (runs only migrations newer than the base schema)');

        return self::SUCCESS;
    }

    /**
     * Split a mysqldump file into statements. mysqldump ends every statement
     * with ";" at the end of a line, and the base schema has no routines or
     * triggers (no DELIMITER blocks), so splitting on that is exact.
     */
    private function statements(string $sql): array
    {
        if (stripos($sql, 'DELIMITER') !== false) {
            throw new \RuntimeException('base-schema.sql contains DELIMITER blocks, which this loader does not support.');
        }

        $out = [];
        $buf = '';

        foreach (preg_split('/\R/', $sql) as $line) {
            $trim = trim($line);

            if ($buf === '' && ($trim === '' || str_starts_with($trim, '--'))) {
                continue;
            }

            $buf .= $line . "\n";

            if (str_ends_with($trim, ';')) {
                $out[] = trim($buf);
                $buf   = '';
            }
        }

        if (trim($buf) !== '') {
            $out[] = trim($buf);
        }

        return $out;
    }

    private function baseMigrations(string $path): array
    {
        if (!is_file($path)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', file($path)), fn ($l) => $l !== '' && !str_starts_with($l, '#')));
    }
}
