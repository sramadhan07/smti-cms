<?php

namespace App\Controllers\Frontend;

use App\Controllers\BaseController;
use App\Libraries\PesanGuard;
use App\Models\MessageModel;

class Pesan extends BaseController
{
    private const MAX_PER_IP_HOUR = 3;
    private const MAX_GLOBAL_HOUR = 60;
    private const MAX_LINKS       = 2;

    public function index()
    {
        return view('frontend/pesan', [
            'title' => 'Kirim Pesan',
            'desc'  => 'Sampaikan pertanyaan, saran, atau informasi kepada SMK SMTI Banda Aceh.',
        ]);
    }

    /** Soal verifikasi baru (tombol "Soal baru"). */
    public function soal()
    {
        return $this->response
            ->setHeader('Cache-Control', 'no-store')
            ->setJSON(['question' => (new PesanGuard())->challenge()]);
    }

    public function send()
    {
        $back = '/pesan#pesan';

        // 1. Honeypot: bot mengisi kolom tersembunyi. Berpura-pura sukses agar tidak mencoba lagi.
        if (trim((string) $this->request->getPost('website')) !== '') {
            return redirect()->to($back)->with('msg_success', 'Terima kasih! Pesan Anda sudah kami terima.');
        }

        // 2. Validasi bentuk data
        $name    = $this->clean((string) $this->request->getPost('name'), false);
        $email   = $this->clean((string) $this->request->getPost('email'), false);
        $phone   = $this->clean((string) $this->request->getPost('phone'), false);
        $subject = $this->clean((string) $this->request->getPost('subject'), false);
        $body    = $this->clean((string) $this->request->getPost('message'), true);

        $data = ['name' => $name, 'email' => $email, 'phone' => $phone, 'subject' => $subject, 'message' => $body];
        $ok   = $this->validateData($data, [
            'name'    => ['rules' => 'required|min_length[3]|max_length[100]', 'errors' => [
                'required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 3 karakter.', 'max_length' => 'Nama maksimal 100 karakter.']],
            'email'   => ['rules' => 'required|valid_email|max_length[150]', 'errors' => [
                'required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.', 'max_length' => 'Email maksimal 150 karakter.']],
            'phone'   => ['rules' => 'permit_empty|regex_match[/^[0-9+()\-\s]{6,20}$/]', 'errors' => [
                'regex_match' => 'Nomor telepon hanya boleh berisi angka, spasi, +, -, dan tanda kurung (6-20 karakter).']],
            'subject' => ['rules' => 'permit_empty|max_length[150]', 'errors' => ['max_length' => 'Subjek maksimal 150 karakter.']],
            'message' => ['rules' => 'required|min_length[10]|max_length[2000]', 'errors' => [
                'required' => 'Pesan wajib diisi.', 'min_length' => 'Pesan minimal 10 karakter.', 'max_length' => 'Pesan maksimal 2000 karakter.']],
        ]);
        if (! $ok) {
            $errors = $this->validator->getErrors();

            return $this->fail($back, (string) reset($errors));
        }
        if (strip_tags($body) !== $body || strip_tags($subject) !== $subject || strip_tags($name) !== $name) {
            return $this->fail($back, 'Pesan tidak boleh berisi kode HTML.');
        }
        if (preg_match_all('~(?:https?://|www\.)~i', $body . ' ' . $subject) > self::MAX_LINKS) {
            return $this->fail($back, 'Pesan berisi terlalu banyak tautan.');
        }

        // 3. Verifikasi soal hitung + jebakan waktu
        $error = (new PesanGuard())->verify((string) $this->request->getPost('verifikasi'));
        if ($error !== null) {
            return $this->fail($back, $error);
        }

        // 4. Pembatasan laju, deteksi pesan ganda, lalu simpan
        try {
            $messages = new MessageModel();
            $ip       = $this->request->getIPAddress();

            if ($messages->countByIpSince($ip, 3600) >= self::MAX_PER_IP_HOUR) {
                return $this->fail($back, 'Anda sudah mengirim beberapa pesan. Coba lagi dalam satu jam.');
            }
            if ($messages->countSince(3600) >= self::MAX_GLOBAL_HOUR) {
                return $this->fail($back, 'Layanan pesan sedang ramai. Silakan coba lagi nanti.');
            }

            $hash = hash('sha256', mb_strtolower(preg_replace('/\s+/u', ' ', $body)));
            if ($messages->hasDuplicate($hash, 86400)) {
                return $this->fail($back, 'Pesan yang sama sudah pernah kami terima.');
            }

            $messages->insert([
                'name'       => $name,
                'email'      => $email,
                'phone'      => $phone !== '' ? $phone : null,
                'subject'    => $subject !== '' ? $subject : null,
                'body'       => $body,
                'body_hash'  => $hash,
                'status'     => 'new',
                'ip_address' => $ip,
                'user_agent' => substr((string) $this->request->getUserAgent(), 0, 255),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Pesan pengunjung gagal disimpan: {0}', [$e->getMessage()]);

            return $this->fail($back, 'Pesan belum dapat dikirim saat ini. Silakan coba lagi nanti.');
        }

        return redirect()->to($back)->with('msg_success', 'Terima kasih! Pesan Anda sudah kami terima dan akan segera ditindaklanjuti.');
    }

    private function fail(string $back, string $message)
    {
        return redirect()->to($back)->withInput()->with('msg_error', $message);
    }

    /**
     * Normalisasi masukan: buang karakter kontrol dan UTF-8 rusak, rapikan spasi.
     * Satu baris (nama, email, dst.) tidak boleh berisi baris baru.
     */
    private function clean(string $value, bool $multiline): string
    {
        if (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
        }
        $value = str_replace("\r", '', $value);
        $value = preg_replace('/[^\P{C}\n\t]/u', '', $value) ?? '';
        if ($multiline) {
            $value = preg_replace("/\n{3,}/", "\n\n", $value) ?? $value;
        } else {
            $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        }

        return trim($value);
    }
}
