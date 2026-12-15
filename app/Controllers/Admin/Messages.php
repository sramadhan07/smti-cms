<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Model;

class Messages extends BaseController
{
    public function index()
    {
        $db     = db_connect();
        $status = (string) ($this->request->getGet('status') ?: 'all');
        if (! in_array($status, ['all', 'new', 'read', 'archived'], true)) {
            $status = 'all';
        }
        $q = trim((string) $this->request->getGet('q'));

        $m = (new Model())->setTable('messages');
        $status === 'all' ? $m->where('status !=', 'archived') : $m->where('status', $status);
        if ($q !== '') {
            $m->groupStart()->like('name', $q)->orLike('email', $q)->orLike('subject', $q)->groupEnd();
        }

        return view('admin/messages/index', [
            'title'  => 'Pesan Masuk',
            'rows'   => $m->orderBy('id', 'DESC')->paginate(15),
            'pager'  => $m->pager,
            'counts' => array_column($db->query('SELECT status s, COUNT(*) c FROM messages GROUP BY status')->getResultArray(), 'c', 's'),
            'status' => $status,
            'q'      => $q,
        ]);
    }

    public function show(int $id)
    {
        $db  = db_connect();
        $row = $db->table('messages')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            throw PageNotFoundException::forPageNotFound();
        }
        // Membuka pesan = menandainya sudah dibaca
        if ($row['status'] === 'new') {
            $row['status'] = 'read';
            $db->table('messages')->where('id', $id)->update(['status' => 'read', 'read_at' => date('Y-m-d H:i:s')]);
        }

        return view('admin/messages/show', ['title' => 'Detail Pesan', 'row' => $row]);
    }

    public function setStatus(int $id)
    {
        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['new', 'read', 'archived'], true)) {
            return redirect()->back()->with('error', 'Status pesan tidak valid.');
        }
        $db = db_connect();
        if (! $db->table('messages')->where('id', $id)->countAllResults()) {
            throw PageNotFoundException::forPageNotFound();
        }
        $db->table('messages')->where('id', $id)->update([
            'status'  => $status,
            'read_at' => $status === 'new' ? null : date('Y-m-d H:i:s'),
        ]);

        $labels = ['new' => 'ditandai belum dibaca', 'read' => 'ditandai sudah dibaca', 'archived' => 'diarsipkan'];

        return redirect()->to('/admin/messages')->with('success', 'Pesan ' . $labels[$status] . '.');
    }

    public function delete(int $id)
    {
        $db  = db_connect();
        $row = $db->table('messages')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            throw PageNotFoundException::forPageNotFound();
        }
        $db->table('messages')->where('id', $id)->delete();
        (new ActivityLogModel())->record((int) session('userId'), 'message_deleted', 'notifications', 'Menghapus pesan dari ' . $row['name']);

        return redirect()->to('/admin/messages')->with('success', 'Pesan dihapus.');
    }
}
