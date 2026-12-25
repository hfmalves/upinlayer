<?php

namespace App\Database\Seeds;

/** Seeds only email templates, without modifying demo clients, plans or permissions. */
class EmailTemplatesSeeder extends BaseSeeder
{
    public function run()
    {
        $this->seedEmailTemplates();
    }
}
