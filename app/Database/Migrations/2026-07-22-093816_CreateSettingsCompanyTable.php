<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSettingsCompanyTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'client_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'company_name' => [
                'type' => 'VARCHAR',
                'constraint' => 150,
            ],
            'trade_name' => [
                'type' => 'VARCHAR',
                'constraint' => 150,
                'null' => true,
            ],
            'tax_number' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
                'null' => true,
            ],
            'email' => [
                'type' => 'VARCHAR',
                'constraint' => 150,
                'null' => true,
            ],
            'phone' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
                'null' => true,
            ],
            'address' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'postal_code' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => true,
            ],
            'city' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
            ],
            'country' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
            ],
            'logo' => [
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => true,
            ],
            'language' => [
                'type' => 'VARCHAR',
                'constraint' => 10,
                'default' => 'pt-PT',
            ],
            'timezone' => [
                'type' => 'VARCHAR',
                'constraint' => 60,
                'default' => 'Europe/Lisbon',
            ],
            'currency_code' => [
                'type' => 'VARCHAR',
                'constraint' => 3,
                'default' => 'EUR',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('client_id', 'uq_settings_company_client');
        $this->forge->addForeignKey(
            'client_id',
            'clients',
            'id',
            'CASCADE',
            'CASCADE',
            $this->db->DBDriver === 'SQLite3' ? '' : 'fk_settings_company_client',
        );
        $this->forge->createTable('settings_company', true);
    }

    public function down()
    {
        $this->forge->dropTable('settings_company', true);
    }
}
