<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSeoMetadata extends Migration
{
    public function up()
    {
        foreach (['posts', 'pages'] as $table) {
            if (! $this->db->tableExists($table)) {
                continue;
            }

            $fields = $this->db->getFieldNames($table);
            $additions = [];
            if (! in_array('seo_title', $fields, true)) {
                $additions['seo_title'] = ['type' => 'VARCHAR', 'constraint' => 70, 'null' => true];
            }
            if (! in_array('seo_description', $fields, true)) {
                $additions['seo_description'] = ['type' => 'VARCHAR', 'constraint' => 170, 'null' => true];
            }
            if (! in_array('seo_keywords', $fields, true)) {
                $additions['seo_keywords'] = ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true];
            }
            if (! in_array('canonical_url', $fields, true)) {
                $additions['canonical_url'] = ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true];
            }
            if (! in_array('robots_index', $fields, true)) {
                $additions['robots_index'] = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1];
            }
            if ($additions !== []) {
                $this->forge->addColumn($table, $additions);
            }
        }
    }

    public function down()
    {
        foreach (['posts', 'pages'] as $table) {
            if (! $this->db->tableExists($table)) {
                continue;
            }

            $fields = $this->db->getFieldNames($table);
            foreach (['seo_title', 'seo_description', 'seo_keywords', 'canonical_url', 'robots_index'] as $field) {
                if (in_array($field, $fields, true)) {
                    $this->forge->dropColumn($table, $field);
                }
            }
        }
    }
}
