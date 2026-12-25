<?php

namespace Modules\Catalog\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * The relations include client_id, so the database itself refuses a link to a record of another company.
 * The controllers refuse to delete a record in use, so the cascade serves the removal of a company and the values
 * of the attributes, which go with their product or variant.
 */
class CreateCatalog extends Migration
{
    public function up()
    {
        $text = static fn (int $size, bool $null = true): array => ['type' => 'VARCHAR', 'constraint' => $size, 'null' => $null];
        $long = ['type' => 'TEXT', 'null' => true];
        $status = static fn (string $default): array => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => $default];
        $id = static fn (bool $null = false): array => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $null];

        $this->table('catalog_suppliers', [
            'code' => $text(80, false),
            'legal_name' => $text(255, false),
            'tax_id' => $text(50),
            'country_code' => $text(2, false),
            'gln' => $text(13),
            'eori' => $text(17),
            'contact_name' => $text(150),
            'email' => $text(254),
            'phone' => $text(16),
            'address' => $long,
            'status' => $status('active'),
        ], [['code']]);
        $this->table('catalog_operators', [
            'supplier_id' => $id(true),
            'legal_name' => $text(255, false),
            'tax_id' => $text(50),
            'country_code' => $text(2, false),
            'gln' => $text(13),
            'eori' => $text(17),
            'contact_email' => $text(254),
            'contact_uri' => $text(1024),
            'address' => $long,
        ], [], ['supplier_id' => 'catalog_suppliers']);
        $this->table('catalog_facilities', [
            'operator_id' => $id(),
            'name' => $text(255, false),
            'identifier_scheme' => $text(64),
            'facility_identifier' => $text(150),
            'country_code' => $text(2, false),
            'process_type' => $text(80),
            'address' => $long,
        ], [], ['operator_id' => 'catalog_operators']);
        $this->table('catalog_groups', ['name' => $text(150, false), 'description' => $long], [['name']]);
        $this->table('catalog_categories', [
            'parent_id' => $id(true),
            'name' => $text(150, false),
            'code' => $text(50),
        ], [['code']], ['parent_id' => 'catalog_categories']);
        $this->table('catalog_products', [
            'category_id' => $id(true),
            'sku' => $text(100, false),
            'rfid' => $text(124),
            'name' => $text(255, false),
            'model_identifier' => $text(150),
            'brand' => $text(120),
            'espr_category' => $text(80),
            'pefcr_category' => $text(80),
            'hs_code' => $text(6),
            'cn_code' => $text(8),
            'taric_code' => $text(10),
            'description' => $long,
            'status' => $status('draft'),
        ], [['sku'], ['rfid']], ['category_id' => 'catalog_categories']);
        foreach (['category' => 'catalog_categories', 'product' => 'catalog_products'] as $owner => $table) {
            $this->table("catalog_{$owner}_groups", ["{$owner}_id" => $id(), 'group_id' => $id()], [["{$owner}_id", 'group_id']], [
                "{$owner}_id" => $table,
                'group_id' => 'catalog_groups',
            ]);
        }
        $this->table('catalog_variants', [
            'product_id' => $id(),
            'sku' => $text(100, false),
            'gtin' => $text(14),
            'rfid' => $text(124),
            'weight_kg' => ['type' => 'DECIMAL', 'constraint' => '12,6', 'null' => true],
        ], [['sku'], ['gtin'], ['rfid']], ['product_id' => 'catalog_products']);
        $this->table('catalog_product_operators', [
            'product_id' => $id(),
            'operator_id' => $id(),
            'role_type' => $text(30, false),
        ], [['product_id', 'operator_id', 'role_type']], [
            'product_id' => 'catalog_products',
            'operator_id' => 'catalog_operators',
        ]);
        // Each company describes its products with its own attributes.
        $this->table('catalog_attributes', [
            'name' => $text(100, false),
            'applies_to' => $text(10, false),
            'type' => $text(10, false),
            'unit' => $text(20),
            'all_products' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_required' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'position' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'status' => $status('active'),
        ], [['applies_to', 'name']]);
        $this->table('catalog_group_attributes', ['group_id' => $id(), 'attribute_id' => $id()], [['group_id', 'attribute_id']], [
            'group_id' => 'catalog_groups',
            'attribute_id' => 'catalog_attributes',
        ]);
        $this->table('catalog_attribute_options', [
            'attribute_id' => $id(),
            'name' => $text(150, false),
            'position' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
        ], [['attribute_id', 'name']], ['attribute_id' => 'catalog_attributes']);
        foreach (['product', 'variant'] as $owner) {
            $this->table("catalog_{$owner}_values", [
                "{$owner}_id" => $id(),
                'attribute_id' => $id(),
                'option_id' => $id(true),
                'value' => $long,
            ], [["{$owner}_id", 'attribute_id']], [
                "{$owner}_id" => "catalog_{$owner}s",
                'attribute_id' => 'catalog_attributes',
                'option_id' => 'catalog_attribute_options',
            ]);
        }
    }

    public function down()
    {
        $tables = [
            'variant_values',
            'product_values',
            'attribute_options',
            'group_attributes',
            'attributes',
            'product_operators',
            'variants',
            'product_groups',
            'category_groups',
            'products',
            'categories',
            'groups',
            'facilities',
            'operators',
            'suppliers',
        ];
        foreach ($tables as $table) {
            $this->forge->dropTable('catalog_' . $table);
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
