<?php

use TechnologyCell\Qa\IsolatedMariaDb;

require __DIR__.'/../../vendor/autoload.php';
require __DIR__.'/IsolatedMariaDb.php';

/** @return array{tables: array<string, array{rows: int, checksum: string}>, foreign_keys: array} */
function recoveryManifest(PDO $connection, string $database): array
{
    $tableNames = $connection->query("SELECT TABLE_NAME FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
    if ($tableNames === []) {
        throw new RuntimeException('The QA schema has no base tables.');
    }

    $tables = [];
    foreach ($tableNames as $table) {
        $identifier = IsolatedMariaDb::identifier($table);
        $checksum = $connection->query("CHECKSUM TABLE $identifier EXTENDED")->fetch(PDO::FETCH_NUM);
        if (! is_array($checksum) || $checksum[1] === null) {
            throw new RuntimeException("Unable to checksum table $table.");
        }
        $tables[$table] = [
            'rows' => (int) $connection->query("SELECT COUNT(*) FROM $identifier")->fetchColumn(),
            'checksum' => (string) $checksum[1],
        ];
    }

    $columns = $connection->query('SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_SCHEMA,
        REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL
        ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION')->fetchAll(PDO::FETCH_ASSOC);
    $foreignKeys = [];
    foreach ($columns as $column) {
        if ($column['REFERENCED_TABLE_SCHEMA'] !== $database) {
            throw new RuntimeException('Cross-schema foreign keys are outside the synthetic recovery test.');
        }
        $foreignKeys[$column['TABLE_NAME']][$column['CONSTRAINT_NAME']][] = $column;
    }

    foreach ($foreignKeys as $child => $constraints) {
        foreach ($constraints as $constraint => $parts) {
            $parent = IsolatedMariaDb::identifier($parts[0]['REFERENCED_TABLE_NAME']);
            $childTable = IsolatedMariaDb::identifier($child);
            $present = [];
            $joins = [];
            foreach ($parts as $column) {
                $childKey = 'c.'.IsolatedMariaDb::identifier($column['COLUMN_NAME']);
                $parentKey = 'p.'.IsolatedMariaDb::identifier($column['REFERENCED_COLUMN_NAME']);
                $present[] = "$childKey IS NOT NULL";
                $joins[] = "$parentKey = $childKey";
            }
            $where = implode(' AND ', $present);
            $join = implode(' AND ', $joins);
            $orphan = $connection->query("SELECT 1 FROM $childTable c WHERE $where
                AND NOT EXISTS (SELECT 1 FROM $parent p WHERE $join) LIMIT 1")->fetchColumn();
            if ($orphan !== false) {
                throw new RuntimeException("Orphaned QA record in $child ($constraint).");
            }
        }
    }

    return ['tables' => $tables, 'foreign_keys' => $foreignKeys];
}

try {
    [, $sourceRoot, $targetRoot, $database, $backup, $expectedHash] = array_pad($argv, 6, '');
    IsolatedMariaDb::assertDatabaseName($database);
    $source = new IsolatedMariaDb($sourceRoot);
    $target = new IsolatedMariaDb($targetRoot);
    if ($source->pipe === $target->pipe) {
        throw new RuntimeException('The source and target must be different QA instances.');
    }
    $schemaSql = "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA
        WHERE SCHEMA_NAME NOT IN ('mysql', 'information_schema', 'performance_schema', 'sys')
        ORDER BY SCHEMA_NAME";
    $targetConnection = $target->connect();
    $baselineSchemas = $targetConnection->query($schemaSql)->fetchAll(PDO::FETCH_COLUMN);
    $testObjects = $targetConnection->query("SELECT
        (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = 'test') +
        (SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA = 'test') +
        (SELECT COUNT(*) FROM information_schema.EVENTS WHERE EVENT_SCHEMA = 'test')")->fetchColumn();
    if (($baselineSchemas !== [] && $baselineSchemas !== ['test']) || (int) $testObjects !== 0) {
        throw new RuntimeException('Restore requires a new empty QA target.');
    }

    $sourceConnection = $source->connect($database);
    $expected = recoveryManifest($sourceConnection, $database);
    if ($backup === '') {
        $backup = $source->root.DIRECTORY_SEPARATOR.'recovery-'.bin2hex(random_bytes(8)).'.sql';
        $source->command('mysqldump.exe', [
            '--single-transaction', '--routines', '--events', '--databases', $database, '--result-file='.$backup,
        ])->mustRun();
        $expectedHash = hash_file('sha256', $backup);
    }
    if (! is_file($backup) || filesize($backup) < 32 || ! is_string($expectedHash)
        || ! preg_match('/\A[a-f0-9]{64}\z/i', $expectedHash)) {
        throw new RuntimeException('Expected a nonempty synthetic SQL dump and its SHA-256.');
    }
    $stream = fopen($backup, 'rb');
    if ($stream === false) {
        throw new RuntimeException('Cannot open the QA dump.');
    }
    try {
        $hash = hash_init('sha256');
        hash_update_stream($hash, $stream);
        $actualHash = hash_final($hash);
        if (! hash_equals(strtolower($expectedHash), $actualHash) || ! rewind($stream)) {
            throw new RuntimeException('The dump does not match the expected SHA-256.');
        }

        $start = hrtime(true);
        // --databases dumps select their own schema. The verified pipe and empty server are the isolation boundary.
        $target->command('mysql.exe', ['--binary-mode', '--local-infile=0'], $stream)->mustRun();
        $importMs = (hrtime(true) - $start) / 1e6;
        $actual = recoveryManifest($target->connect($database), $database);
        if ($actual !== $expected || $expected !== recoveryManifest($sourceConnection, $database)) {
            throw new RuntimeException('The restored tables, rows, checksums or foreign keys differ from the stable QA source.');
        }
        $expectedSchemas = [...$baselineSchemas, $database];
        sort($expectedSchemas);
        if ($targetConnection->query($schemaSql)->fetchAll(PDO::FETCH_COLUMN) !== $expectedSchemas) {
            throw new RuntimeException('The dump created an unexpected schema on the disposable server.');
        }
        echo json_encode([
            'sha256' => $actualHash,
            'database' => $database,
            'tables' => count($actual['tables']),
            'rows' => array_sum(array_column($actual['tables'], 'rows')),
            'foreign_keys_checked' => array_sum(array_map('count', $actual['foreign_keys'])),
            'import_ms' => round($importMs, 2),
            'recovery_with_verification_ms' => round((hrtime(true) - $start) / 1e6, 2),
        ], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT).PHP_EOL;
    } finally {
        fclose($stream);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(1);
}
