<?php

namespace Modules\Passports\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreateLabelFormats extends Migration
{
    use CompanyTables;

    public function up()
    {
        $size = ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => 0];
        $shown = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0];
        // Sizes in millimetres.
        $this->companyTable('passport_labels', [
            'name' => $this->text(150, false),
            'paper' => $this->text(10, false),
            'width' => $size,
            'height' => $size,
            'margin_top' => $size,
            'margin_left' => $size,
            'gap_x' => $size,
            'gap_y' => $size,
            'qr_size' => $size,
            'font_size' => $size,
            'show_name' => $shown,
            'show_sku' => $shown,
            'show_batch' => $shown,
            'show_price' => $shown,
            'show_company' => $shown,
            'text' => $this->text(255),
        ], [['name']]);
    }

    public function down()
    {
        $this->forge->dropTable('passport_labels');
    }
}
