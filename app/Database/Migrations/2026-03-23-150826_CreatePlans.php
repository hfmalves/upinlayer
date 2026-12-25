<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePlans extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],

            'uuid' => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 150],
            'description' => ['type' => 'TEXT', 'null' => true],
            'price_monthly' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'price_yearly' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'currency' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'EUR'],
            'max_users' => ['type' => 'INT', 'default' => 1],
            'max_storage_mb' => ['type' => 'INT', 'default' => 0],
            'has_api_access' => ['type' => 'TINYINT', 'default' => 0],
            'has_automation' => ['type' => 'TINYINT', 'default' => 0],
            'has_priority_support' => ['type' => 'TINYINT', 'default' => 0],
            'is_trial' => ['type' => 'TINYINT', 'default' => 0],
            'trial_days' => ['type' => 'INT', 'default' => 0],
            'sort_order' => ['type' => 'INT', 'default' => 0],
            'is_active' => ['type' => 'TINYINT', 'default' => 1],
            'is_featured' => ['type' => 'TINYINT', 'default' => 0],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('uuid');
        $this->forge->addUniqueKey('slug');

        $this->forge->createTable('plans');
    }

    public function down()
    {
        $this->forge->dropTable('plans');
    }
}
