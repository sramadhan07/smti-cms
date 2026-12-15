<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\MediaStorage;
use App\Models\ActivityLogModel;
use RuntimeException;

class Media extends BaseController
{
    public function picker()
    {
        $query = db_connect()->table('media_assets')
            ->select('id, file_name, original_name, alt_text')
            ->like('mime_type', 'image/')
            ->orderBy('created_at', 'DESC');
        $term = trim((string) $this->request->getGet('q'));
        if ($term !== '') {
            $query->groupStart()
                ->like('original_name', $term)
                ->orLike('alt_text', $term)
                ->groupEnd();
        }

        return $this->response->setJSON(['items' => $query->limit(60)->get()->getResultArray()]);
    }

    public function index()
    {
        $db = db_connect();
        $query = (new \CodeIgniter\Model())
            ->setTable('media_assets')
            ->select('media_assets.*, users.name AS uploader')
            ->join('users', 'users.id = media_assets.uploaded_by', 'left');
        $q = trim((string) $this->request->getGet('q'));
        if ($q !== '') {
            $query->groupStart()
                ->like('media_assets.original_name', $q)
                ->orLike('media_assets.alt_text', $q)
                ->orLike('media_assets.caption', $q)
                ->groupEnd();
        }

        $items = $query->orderBy('media_assets.created_at', 'DESC')->paginate(32);

        return view('admin/media/index', [
            'title' => 'Media Library',
            'items' => $items,
            'pager' => $query->pager,
            'q' => $q,
        ]);
    }

    public function upload()
    {
        $files = array_values(array_filter(
            $this->request->getFileMultiple('media') ?? [],
            static fn ($file): bool => $file->getError() !== UPLOAD_ERR_NO_FILE
        ));
        if ($files === []) {
            return redirect()->back()->with('error', 'Pilih setidaknya satu gambar atau PDF untuk diunggah.');
        }
        if (count($files) > 20) {
            return redirect()->back()->with('error', 'Unggah maksimal 20 file dalam satu kali proses.');
        }

        $db = db_connect();
        $db->transBegin();
        $storedPaths = [];
        try {
            $storage = new MediaStorage();
            foreach ($files as $file) {
                $asset = $storage->store($file);
                $path = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'media' . DIRECTORY_SEPARATOR . $asset['file_name'];
                $storedPaths[] = $path;
                $asset['uploaded_by'] = (int) session('userId');
                $asset['created_at'] = date('Y-m-d H:i:s');
                if (! $db->table('media_assets')->insert($asset)) {
                    throw new RuntimeException('Metadata salah satu file gagal disimpan.');
                }
            }
        } catch (RuntimeException $e) {
            $db->transRollback();
            foreach ($storedPaths as $path) {
                if (is_file($path) && ! unlink($path)) {
                    log_message('warning', 'Failed to remove media file after batch upload rollback: {file}', ['file' => $path]);
                }
            }
            return redirect()->back()->with('error', $e->getMessage());
        }

        if (! $db->transStatus()) {
            $db->transRollback();
            foreach ($storedPaths as $path) {
                if (is_file($path) && ! unlink($path)) {
                    log_message('warning', 'Failed to remove media file after failed transaction: {file}', ['file' => $path]);
                }
            }
            return redirect()->back()->with('error', 'Unggahan dibatalkan karena metadata tidak dapat disimpan.');
        }
        $db->transCommit();

        (new ActivityLogModel())->record((int) session('userId'), 'media_uploaded', 'media', 'Mengunggah ' . count($files) . ' file');

        return redirect()->to('/admin/media')->with('success', count($files) . ' file berhasil ditambahkan ke Media Library.');
    }

    public function update(int $id)
    {
        $alt = trim((string) $this->request->getPost('alt_text'));
        $caption = trim((string) $this->request->getPost('caption'));
        if (mb_strlen($alt) > 255 || mb_strlen($caption) > 5000) {
            return redirect()->back()->with('error', 'Alt text maksimal 255 karakter dan keterangan maksimal 5.000 karakter.');
        }

        $db = db_connect();
        $updated = $db->table('media_assets')->where('id', $id)->update([
            'alt_text' => $alt,
            'caption' => $caption,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if (! $updated) {
            return redirect()->back()->with('error', 'Metadata media gagal disimpan.');
        }
        if ($db->affectedRows() === 0) {
            $exists = $db->table('media_assets')->where('id', $id)->countAllResults();
            if ($exists === 0) {
                return redirect()->to('/admin/media')->with('error', 'File media tidak ditemukan.');
            }
        }

        (new ActivityLogModel())->record((int) session('userId'), 'media_metadata_updated', 'media', 'Memperbarui alt text media ID ' . $id);

        return redirect()->back()->with('success', 'Alt text dan keterangan berhasil disimpan.');
    }

    public function delete(int $id)
    {
        $db = db_connect();
        $asset = $db->table('media_assets')->where('id', $id)->get()->getRowArray();
        if (! $asset) {
            return redirect()->to('/admin/media')->with('error', 'File media tidak ditemukan.');
        }

        $posts = $db->table('posts')->groupStart()
            ->like('thumbnail', $asset['file_name'])
            ->orLike('content', $asset['file_name'])
            ->groupEnd()->countAllResults();
        $pages = $db->table('pages')->like('content', $asset['file_name'])->countAllResults();
        $galleries = $db->table('gallery_items')->where('media_id', $id)->countAllResults();
        if ($posts > 0 || $pages > 0 || $galleries > 0) {
            return redirect()->back()->with('error', 'File masih digunakan pada konten atau album galeri. Lepaskan dari konten dan album sebelum menghapusnya.');
        }

        $fileName = basename((string) $asset['file_name']);
        if ($fileName !== $asset['file_name']) {
            return redirect()->back()->with('error', 'Path file media tidak valid.');
        }
        $path = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'media' . DIRECTORY_SEPARATOR . $fileName;
        if (is_file($path) && ! unlink($path)) {
            return redirect()->back()->with('error', 'File tidak dapat dihapus dari penyimpanan.');
        }
        if (! $db->table('media_assets')->where('id', $id)->delete()) {
            log_message('error', 'Media file metadata could not be deleted for ID {id}.', ['id' => $id]);
            return redirect()->back()->with('error', 'File fisik terhapus, tetapi metadata gagal dihapus. Hubungi administrator.');
        }

        (new ActivityLogModel())->record((int) session('userId'), 'media_deleted', 'media', 'Menghapus media ID ' . $id);

        return redirect()->to('/admin/media')->with('success', 'File media berhasil dihapus.');
    }
}
