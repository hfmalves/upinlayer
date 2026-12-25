<?php

namespace App\Database;

/** Tables of the modules: with client_id, and links that never reach a record of another company. */
trait CompanyTables
{
    /**
     * @param array<string, array>  $fields
     * @param list<list<string>>    $unique     Columns that do not repeat inside a company
     * @param array<string, string> $references Column => table
     */
    private function companyTable(string $name, array $fields, array $unique = [], array $references = []): void
    {
        $key = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true];
        $date = ['type' => 'DATETIME', 'null' => true];
        $this->forge->addField(
            ['id' => $key + ['auto_increment' => true], 'client_id' => $key] + $fields + ['created_at' => $date, 'updated_at' => $date],
        );
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['client_id', 'id']);
        foreach ($unique as $columns) {
            $this->forge->addUniqueKey(['client_id', ...$columns]);
        }
        $this->forge->addForeignKey('client_id', 'clients', 'id', 'CASCADE', 'CASCADE');
        foreach ($references as $column => $table) {
            $this->forge->addForeignKey(['client_id', $column], $table, ['client_id', 'id'], 'NO ACTION', 'CASCADE');
        }
        $this->forge->createTable($name);
    }

    private function text(int $size, bool $null = true): array
    {
        return ['type' => 'VARCHAR', 'constraint' => $size, 'null' => $null];
    }

    private function id(bool $null = false): array
    {
        return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $null];
    }

    private function number(int $default = 0): array
    {
        return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => $default];
    }

    private function decimal(string $size): array
    {
        return ['type' => 'DECIMAL', 'constraint' => $size, 'null' => true];
    }

    private function long(string $type = 'TEXT'): array
    {
        return ['type' => $type, 'null' => true];
    }

    private function date(string $type = 'DATE'): array
    {
        return ['type' => $type, 'null' => true];
    }
}
