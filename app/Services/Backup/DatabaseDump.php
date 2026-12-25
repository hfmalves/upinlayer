<?php

namespace App\Services\Backup;

use mysqli;
use mysqli_result;
use RuntimeException;

/** Writes a MySQL database to a file, and reads it back, without programs of the server. */
final class DatabaseDump
{
    private const BATCH = 200;
    private const MAX_BYTES = 1000000;
    private const END = '-- Complete';
    private const TEXTS = [
        MYSQLI_TYPE_VAR_STRING, MYSQLI_TYPE_STRING, MYSQLI_TYPE_BLOB, MYSQLI_TYPE_TINY_BLOB,
        MYSQLI_TYPE_MEDIUM_BLOB, MYSQLI_TYPE_LONG_BLOB,
    ];
    private const BINARY = 63;

    private readonly mysqli $db;

    public function __construct(?string $database = null)
    {
        $connection = db_connect(null, false);
        $connection->initialize();
        if (!$connection->connID instanceof mysqli) {
            throw new RuntimeException('Backups only work with MySQL.');
        }
        $this->db = $connection->connID;
        if ($database !== null && !$this->db->select_db($database)) {
            throw new RuntimeException('Unknown database.');
        }
    }

    public function write(string $file): void
    {
        $handle = fopen($file, 'wb') ?: throw new RuntimeException('Unable to write the database.');
        try {
            // Everything as it was at the same moment, while people keep working.
            $this->run('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $this->run('START TRANSACTION WITH CONSISTENT SNAPSHOT');
            $this->put($handle, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
            $tables = [];
            foreach ($this->rows("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'") as $row) {
                $tables[] = $row[0];
            }
            foreach ($tables as $table) {
                $this->table($handle, $table);
            }
            $this->put($handle, "SET FOREIGN_KEY_CHECKS = 1;\n" . self::END . "\n");
            $this->run('COMMIT');
        } finally {
            fclose($handle);
        }
    }

    /** Replaces the tables of the database by those of the file. */
    public function read(string $file): void
    {
        if (!self::isComplete($file)) {
            throw new RuntimeException('The backup of the database is not complete.');
        }
        $handle = fopen($file, 'rb');
        $sql = '';
        try {
            while (($line = fgets($handle)) !== false) {
                if ($sql === '' && str_starts_with($line, '--')) {
                    continue;
                }
                $sql .= $line;
                // New lines inside the values are escaped, so this is always the end of a statement.
                if (str_ends_with($line, ";\n")) {
                    $this->run($sql);
                    $sql = '';
                }
            }
        } finally {
            fclose($handle);
        }
    }

    public static function isComplete(string $file): bool
    {
        $handle = @fopen($file, 'rb');
        if (!$handle) {
            return false;
        }
        fseek($handle, -min(200, (int) filesize($file)), SEEK_END);
        $end = (string) stream_get_contents($handle);
        fclose($handle);

        return str_ends_with($end, self::END . "\n");
    }

    /** @param resource $handle */
    private function table($handle, string $table): void
    {
        $name = '`' . str_replace('`', '``', $table) . '`';
        $create = $this->rows('SHOW CREATE TABLE ' . $name)[0][1];
        $this->put($handle, "DROP TABLE IF EXISTS {$name};\n{$create};\n");
        $result = $this->db->query('SELECT * FROM ' . $name, MYSQLI_USE_RESULT);
        if (!$result instanceof mysqli_result) {
            throw new RuntimeException($this->db->error);
        }
        $fields = $result->fetch_fields();
        $values = [];
        $size = 0;
        while ($row = $result->fetch_row()) {
            $values[] = $line = $this->line($row, $fields);
            $size += strlen($line);
            if (count($values) >= self::BATCH || $size >= self::MAX_BYTES) {
                $this->put($handle, "INSERT INTO {$name} VALUES " . implode(',', $values) . ";\n");
                $values = [];
                $size = 0;
            }
        }
        $result->free();
        if ($this->db->errno !== 0) {
            throw new RuntimeException($this->db->error);
        }
        if ($values !== []) {
            $this->put($handle, "INSERT INTO {$name} VALUES " . implode(',', $values) . ";\n");
        }
    }

    private function line(array $row, array $fields): string
    {
        $values = [];
        foreach ($row as $index => $value) {
            $binary = $fields[$index]->charsetnr === self::BINARY && in_array($fields[$index]->type, self::TEXTS, true);
            $values[] = match (true) {
                $value === null => 'NULL',
                $fields[$index]->type === MYSQLI_TYPE_BIT => (string) (int) $value,
                $binary && $value !== '' => '0x' . bin2hex($value),
                default => "'" . $this->db->real_escape_string((string) $value) . "'",
            };
        }

        return '(' . implode(',', $values) . ')';
    }

    /** @return list<array> */
    private function rows(string $sql): array
    {
        $result = $this->db->query($sql);

        return $result instanceof mysqli_result ? $result->fetch_all() : throw new RuntimeException($this->db->error);
    }

    private function run(string $sql): void
    {
        if ($this->db->query($sql) === false) {
            throw new RuntimeException($this->db->error);
        }
    }

    /** @param resource $handle */
    private function put($handle, string $text): void
    {
        if (fwrite($handle, $text) !== strlen($text)) {
            throw new RuntimeException('The disk is full.');
        }
    }
}
