<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSchoolServicesTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('school_services')) {
            return;
        }

        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'title' => ['type' => 'VARCHAR', 'constraint' => 100],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255],
            'url' => ['type' => 'VARCHAR', 'constraint' => 500],
            'icon' => ['type' => 'VARCHAR', 'constraint' => 500, 'default' => 'bi-grid'],
            'color' => ['type' => 'VARCHAR', 'constraint' => 7, 'default' => '#003366'],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'status' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'publish'],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'sort_order']);
        $this->forge->createTable('school_services', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4']);

        $now = date('Y-m-d H:i:s');
        $services = [
            ['Pelayanan Publik', 'Legalisir dokumen, SKL & info publik.', 'https://smksmtiaceh.sch.id/standar-pelayanan/', 'bi-person-check', '#0066b2', 1],
            ['Informasi PPID', 'Permohonan & tracking dokumen resmi.', 'https://ppid.smksmtiaceh.sch.id/tracking.php', 'bi-info-circle', '#009b4d', 2],
            ['Penerimaan Siswa', 'Alur pendaftaran & syarat SPMB.', 'https://smksmtiaceh.sch.id/standar-pelayanan/', 'bi-mortarboard', '#654ea3', 3],
            ['Sertifikasi LSP-P1', 'Uji kompetensi berstandar BNSP.', 'https://smksmtiaceh.sch.id/standar-pelayanan/', 'bi-award', '#d97706', 4],
            ['Praktik Industri', 'Standar & fasilitasi PKL industri.', 'https://smksmtiaceh.sch.id/standar-pelayanan/', 'bi-building-gear', '#0f766e', 5],
            ['Perpustakaan', 'Koleksi buku & keanggotaan pustaka.', 'https://smksmtiaceh.sch.id/standar-pelayanan/', 'bi-book', '#be185d', 6],
            ['SPP & Administrasi', 'Tagihan SPP & layanan tata usaha.', 'https://sigma.smksmtiaceh.sch.id/', 'bi-receipt', '#1d4ed8', 7],
            ['Pelaporan & UKS', 'WBS, SP4N Lapor! & layanan UKS.', 'https://smksmtiaceh.sch.id/layanan-pelaporan/', 'bi-shield-check', '#b91c1c', 8],
        ];

        foreach ($services as [$title, $description, $url, $icon, $color, $sortOrder]) {
            $this->db->table('school_services')->insert([
                'title' => $title,
                'description' => $description,
                'url' => $url,
                'icon' => $icon,
                'color' => $color,
                'sort_order' => $sortOrder,
                'status' => 'publish',
                'created_at' => $now,
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('school_services', true);
    }
}
