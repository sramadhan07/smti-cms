<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pesan dari pengunjung ke admin.
 */
class CreateMessagesTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('messages')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
                'email'      => ['type' => 'VARCHAR', 'constraint' => 150],
                'phone'      => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'subject'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'body'       => ['type' => 'TEXT'],
                'body_hash'  => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
                'status'     => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'new'],
                'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'DATETIME'],
                'read_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['status', 'created_at']);
            $this->forge->addKey(['ip_address', 'created_at']);
            $this->forge->addKey(['body_hash', 'created_at']);
            $this->forge->createTable('messages', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4']);
        } elseif (! $this->db->fieldExists('body_hash', 'messages')) {
            $this->forge->addColumn('messages', [
                'body_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            ]);
        }

        // Pengelola/Editor boleh mengarsipkan dan menghapus pesan, bukan hanya melihat.
        $editor = $this->db->table('roles')->where('slug', 'editor')->get()->getRowArray();
        if ($editor) {
            foreach (['notifications.view', 'notifications.edit', 'notifications.delete'] as $slug) {
                $permission = $this->db->table('permissions')->where('slug', $slug)->get()->getRowArray();
                if (! $permission) {
                    continue;
                }
                $exists = $this->db->table('role_permissions')
                    ->where('role_id', (int) $editor['id'])
                    ->where('permission_id', (int) $permission['id'])
                    ->countAllResults() > 0;
                if (! $exists) {
                    $this->db->table('role_permissions')->insert([
                        'role_id'       => (int) $editor['id'],
                        'permission_id' => (int) $permission['id'],
                    ]);
                }
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('messages', true);
    }
}
