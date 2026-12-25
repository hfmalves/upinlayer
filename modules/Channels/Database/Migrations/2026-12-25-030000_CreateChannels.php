<?php

namespace Modules\Channels\Database\Migrations;

use CodeIgniter\Database\Migration;

/** The relations include client_id, so the database itself refuses a link to a record of another company. */
class CreateChannels extends Migration
{
    public function up()
    {
        $text = static fn (int $size, bool $null = true): array => ['type' => 'VARCHAR', 'constraint' => $size, 'null' => $null];
        $long = ['type' => 'TEXT', 'null' => true];
        $id = static fn (bool $null = false): array => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $null];
        $number = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0];

        $this->table('channels', [
            'name' => $text(150, false),
            'direction' => $text(10, false),
            'connection' => $text(10, false),
            'status' => $text(20, false),
            'item_path' => $text(255),
            'variant_path' => $text(255),
            'import_url' => $text(1024),
            'export_url' => $text(1024),
            'auth' => $text(10, false),
            'auth_name' => $text(100),
            // Encrypted.
            'secret' => $long,
        ], [['name']]);
        $this->table('channel_fields', [
            'channel_id' => $id(),
            'field' => $text(60, false),
            'path' => $text(255, false),
        ], [['channel_id', 'field']], ['channel_id' => 'channels']);
        // Without option and category it is a name found in an import, waiting for someone to choose.
        $this->table('channel_names', [
            'channel_id' => $id(),
            'direction' => $text(10, false),
            'field' => $text(60, false),
            'name' => $text(255, false),
            'option_id' => $id(true),
            'category_id' => $id(true),
        ], [], [
            'channel_id' => 'channels',
            'option_id' => 'catalog_attribute_options',
            'category_id' => 'catalog_categories',
        ]);
        foreach (['product', 'variant'] as $owner) {
            $this->table("channel_{$owner}s", [
                'channel_id' => $id(),
                "{$owner}_id" => $id(),
                'code' => $text(190, false),
            ], [['channel_id', "{$owner}_id"], ['channel_id', 'code']], [
                'channel_id' => 'channels',
                "{$owner}_id" => "catalog_{$owner}s",
            ]);
        }
        $this->table('channel_runs', [
            'channel_id' => $id(),
            'direction' => $text(10, false),
            'status' => $text(10, false),
            'total' => $number,
            'created' => $number,
            'updated' => $number,
            'failed' => $number,
            'details' => $long,
        ], [], ['channel_id' => 'channels']);
    }

    public function down()
    {
        foreach (['channel_runs', 'channel_variants', 'channel_products', 'channel_names', 'channel_fields', 'channels'] as $table) {
            $this->forge->dropTable($table);
        }
    }

    /**
     * @param list<list<string>>    $unique     Columns that cannot repeat inside a company
     * @param array<string, string> $references Column => table
     */
    private function table(string $name, array $fields, array $unique, array $references = []): void
    {
        $key = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true];
        $date = ['type' => 'DATETIME', 'null' => true];
        $this->forge->addField(
            ['id' => $key + ['auto_increment' => true], 'client_id' => $key] +
                $fields +
                ['created_at' => $date, 'updated_at' => $date],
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
}
