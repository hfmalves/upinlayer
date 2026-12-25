<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateClients extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],

            'uuid' => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 150],

            // 🔹 PLANO
            'plan_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'plan_start_date' => ['type' => 'DATE', 'null' => true],
            'plan_end_date' => ['type' => 'DATE', 'null' => true],

            'email' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'phone' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'vat_number' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],

            'address' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'city' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'postal_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'country' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Portugal'],

            'timezone' => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Europe/Lisbon'],
            'locale' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'pt'],

            'logo' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],

            'status' => ['type' => 'TINYINT', 'default' => 1],

            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('uuid');
        $this->forge->addUniqueKey('slug');
        $this->forge->addForeignKey('plan_id', 'plans', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('clients');
    }

    public function down()
    {
        $this->forge->dropTable('clients');
    }
}
