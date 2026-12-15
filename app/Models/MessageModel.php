<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Semua akses tabel messages lewat Query Builder: nilai selalu di-bind sebagai parameter
 * (prepared/escaped), tidak pernah disambung ke string SQL.
 */
class MessageModel extends Model
{
    protected $table         = 'messages';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'name', 'email', 'phone', 'subject', 'body', 'body_hash',
        'status', 'ip_address', 'user_agent', 'created_at', 'read_at',
    ];

    public function countByIpSince(string $ip, int $seconds): int
    {
        return $this->where('ip_address', $ip)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - $seconds))
            ->countAllResults();
    }

    public function countSince(int $seconds): int
    {
        return $this->where('created_at >=', date('Y-m-d H:i:s', time() - $seconds))->countAllResults();
    }

    public function hasDuplicate(string $hash, int $seconds): bool
    {
        return $this->where('body_hash', $hash)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - $seconds))
            ->countAllResults() > 0;
    }
}
