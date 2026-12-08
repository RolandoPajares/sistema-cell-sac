<?php

namespace TechnologyCell\Qa;

use PDO;
use RuntimeException;
use Symfony\Component\Process\Process;

final class IsolatedMariaDb
{
    public readonly string $pipe;

    public readonly string $root;

    private readonly string $bin;

    public function __construct(string $root)
    {
        $resolved = realpath($root);
        $temp = realpath(sys_get_temp_dir());
        if ($resolved === false || $temp === false || strcasecmp(dirname($resolved), $temp) !== 0
            || ! preg_match('/\Atechnology_cell_ventas_pipe_([a-f0-9]{32})\z/i', basename($resolved), $match)) {
            throw new RuntimeException('Expected a dedicated MariaDB QA directory under TEMP.');
        }

        $this->root = $resolved;
        $this->pipe = 'tc_ventas_'.strtolower($match[1]);
        $expectedData = $resolved.DIRECTORY_SEPARATOR.'datos';
        $connection = $this->connect();
        $identity = $connection->query('SELECT @@version, @@datadir, @@skip_networking + 0, @@socket, @@basedir')->fetch(PDO::FETCH_NUM);
        $base = is_array($identity) ? realpath($identity[4]) : false;
        $data = is_array($identity) ? realpath($identity[1]) : false;
        if (! is_array($identity) || $identity[0] !== '10.4.32-MariaDB'
            || $data === false || strcasecmp($data, $expectedData) !== 0
            || (int) $identity[2] !== 1 || $identity[3] !== $this->pipe
            || $base === false || strcasecmp(dirname($base), $temp) !== 0
            || ! preg_match('/\Atechnology_cell_mariadb_10432_[a-f0-9]{32}\z/i', basename($base))) {
            throw new RuntimeException('The named pipe does not identify the expected disposable MariaDB instance.');
        }
        $bin = $base.DIRECTORY_SEPARATOR.'bin';
        $resolvedBin = realpath($bin);
        if ($resolvedBin === false || strcasecmp($resolvedBin, $bin) !== 0) {
            throw new RuntimeException('Invalid MariaDB QA bin directory.');
        }
        $this->bin = $resolvedBin;
    }

    public static function assertDatabaseName(string $database): void
    {
        if (! preg_match('/\Atc_ventas_laravel_qa[a-f0-9]{16,32}\z/', $database)) {
            throw new RuntimeException('Expected a dedicated QA schema.');
        }
    }

    public function connect(?string $database = null): PDO
    {
        if ($database !== null) {
            self::assertDatabaseName($database);
        }

        return new PDO(
            'mysql:host=.;port=1;unix_socket=\\\\.\\pipe\\'.$this->pipe.';charset=utf8mb4'
            .($database === null ? '' : ';dbname='.$database),
            'root',
            '',
            [PDO::ATTR_TIMEOUT => 2],
        );
    }

    /** @param list<string> $arguments */
    public function command(string $program, array $arguments, mixed $input = null): Process
    {
        if (! in_array($program, ['mysql.exe', 'mysqldump.exe'], true)) {
            throw new RuntimeException('Unexpected MariaDB QA executable.');
        }
        $binary = $this->bin.DIRECTORY_SEPARATOR.$program;
        $resolved = realpath($binary);
        if ($resolved === false || strcasecmp($resolved, $binary) !== 0) {
            throw new RuntimeException('Missing or invalid MariaDB QA executable.');
        }

        return new Process([
            $resolved, '--no-defaults', '--protocol=pipe', '--socket='.$this->pipe, '-uroot',
            '--default-character-set=utf8mb4', ...$arguments,
        ], $this->root, ['MYSQL_PWD' => false], $input, 180);
    }

    public static function identifier(string $name): string
    {
        return chr(96).str_replace(chr(96), chr(96).chr(96), $name).chr(96);
    }
}
