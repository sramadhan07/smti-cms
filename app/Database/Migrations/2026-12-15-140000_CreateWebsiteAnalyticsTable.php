<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWebsiteAnalyticsTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('website_analytics')) {
            return;
        }

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'visitor_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'session_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'path' => ['type' => 'VARCHAR', 'constraint' => 500],
            'referrer' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'traffic_source' => ['type' => 'VARCHAR', 'constraint' => 30],
            'device' => ['type' => 'VARCHAR', 'constraint' => 30],
            'browser' => ['type' => 'VARCHAR', 'constraint' => 50],
            'viewed_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['viewed_at', 'path']);
        $this->forge->addKey(['visitor_hash', 'viewed_at']);
        $this->forge->addKey(['session_hash', 'viewed_at']);
        $this->forge->addKey(['traffic_source', 'viewed_at']);
        $this->forge->createTable('website_analytics', true, [
            'ENGINE' => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('website_analytics', true);
    }
}
