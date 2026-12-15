<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDefaultNavigationItems extends Migration
{
    public function up()
    {
        $db = $this->db;
        $now = date('Y-m-d H:i:s');
        $actions = ['view', 'create', 'edit', 'delete', 'publish'];
        $permissionIds = [];
        foreach ($actions as $action) {
            $permission = $db->table('permissions')->where('slug', 'navigation.' . $action)->get()->getRowArray();
            if ($permission === null) {
                $db->table('permissions')->insert([
                    'module' => 'navigation',
                    'name' => ucfirst($action) . ' Navigation',
                    'slug' => 'navigation.' . $action,
                    'description' => null,
                ]);
                $permissionId = (int) $db->insertID();
            } else {
                $permissionId = (int) $permission['id'];
            }
            $permissionIds[] = $permissionId;
        }

        $roles = $db->table('roles')->whereIn('slug', ['super-admin', 'editor'])->get()->getResultArray();
        foreach ($roles as $role) {
            foreach ($permissionIds as $permissionId) {
                $exists = $db->table('role_permissions')
                    ->where('role_id', (int) $role['id'])
                    ->where('permission_id', $permissionId)
                    ->countAllResults() > 0;
                if (! $exists) {
                    $db->table('role_permissions')->insert([
                        'role_id' => (int) $role['id'],
                        'permission_id' => $permissionId,
                    ]);
                }
            }
        }

        $items = [
            ['label' => 'Beranda', 'url' => '/', 'sort_order' => 0],
            ['label' => 'Berita', 'url' => '/berita', 'sort_order' => 1],
            ['label' => 'Galeri', 'url' => '/galeri', 'sort_order' => 2],
            ['label' => 'PPID', 'url' => '/ppid', 'sort_order' => 40],
            ['label' => 'SPMB', 'url' => '/spmb', 'sort_order' => 50],
        ];

        foreach ($items as $item) {
            $exists = $db->table('navigation_items')
                ->where('parent_id', null)
                ->where('url', $item['url'])
                ->countAllResults() > 0;
            if ($exists) {
                continue;
            }
            $db->table('navigation_items')->insert([
                'label' => $item['label'],
                'url' => $item['url'],
                'target_blank' => 0,
                'sort_order' => $item['sort_order'],
                'status' => 'publish',
                'created_at' => $now,
            ]);
        }

        $db->table('navigation_items')->where('label', 'Profil Sekolah')->update(['sort_order' => 20]);
        $db->table('navigation_items')->where('label', 'Program Keahlian')->update(['sort_order' => 30]);
    }

    public function down()
    {
        $permissionIds = array_column(
            $this->db->table('permissions')->where('module', 'navigation')->get()->getResultArray(),
            'id'
        );
        if ($permissionIds !== []) {
            $this->db->table('role_permissions')->whereIn('permission_id', $permissionIds)->delete();
            $this->db->table('permissions')->whereIn('id', $permissionIds)->delete();
        }

        $this->db->table('navigation_items')
            ->whereIn('url', ['/', '/berita', '/galeri', '/ppid', '/spmb'])
            ->where('parent_id', null)
            ->delete();
    }
}
