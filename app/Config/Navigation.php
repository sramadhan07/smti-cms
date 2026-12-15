<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Navigation extends BaseConfig
{
    public array $links = [
        [
            'title' => 'Berita',
            'path' => 'berita',
            'target_blank' => false,
        ],
        [
            'title' => 'PPID',
            'path' => 'ppid',
            'target_blank' => false,
        ],
    ];

    public array $groups = [
        [
            'title' => 'Profil Sekolah',
            'children' => [
                ['title' => 'Visi, Misi & Tujuan', 'path' => 'visi-misi-tujuan'],
                ['title' => 'Sejarah & Tugas Fungsi', 'path' => 'sejarah-tugas-fungsi'],
                ['title' => 'Struktur Organisasi & Profil Pimpinan', 'path' => 'struktur-organisasi'],
                ['title' => 'Akreditasi & Prestasi Sekolah', 'path' => 'akreditasi-prestasi-sekolah'],
            ],
        ],
        [
            'title' => 'Program Keahlian',
            'children' => [
                ['title' => 'Teknik Kimia Industri', 'path' => 'keahlian/teknik-kimia-industri'],
                ['title' => 'Analisis Pengujian Laboratorium', 'path' => 'keahlian/analisis-pengujian-laboratorium'],
                ['title' => 'Teknik Mekanik Industri', 'path' => 'keahlian/teknik-mekanik-industri'],
            ],
        ],
    ];
}
