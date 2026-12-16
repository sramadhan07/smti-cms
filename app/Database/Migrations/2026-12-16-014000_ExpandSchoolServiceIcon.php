<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandSchoolServiceIcon extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('school_services') && $this->db->fieldExists('icon', 'school_services')) {
            $this->forge->modifyColumn('school_services', [
                'icon' => ['name' => 'icon', 'type' => 'VARCHAR', 'constraint' => 500, 'default' => 'bi-grid'],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('school_services') && $this->db->fieldExists('icon', 'school_services')) {
            $this->forge->modifyColumn('school_services', [
                'icon' => ['name' => 'icon', 'type' => 'VARCHAR', 'constraint' => 50, 'default' => 'bi-grid'],
            ]);
        }
    }
}
