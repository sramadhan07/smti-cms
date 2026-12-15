<?php

namespace App\Libraries;

/**
 * Verifikasi anti-spam untuk formulir pesan:
 *  - soal hitung sederhana yang disimpan di session (sekali pakai, kedaluwarsa 15 menit),
 *  - jebakan waktu: formulir yang dikirim kurang dari 3 detik setelah dimuat ditolak.
 */
class PesanGuard
{
    private const KEY         = 'pesan_guard';
    private const TTL         = 900;
    private const MIN_SECONDS = 3;

    /** Buat soal baru dan simpan jawabannya di session. */
    public function challenge(): string
    {
        $a  = random_int(2, 9);
        $b  = random_int(1, 9);
        $op = random_int(0, 1) === 1 ? '+' : '-';
        if ($op === '-' && $b > $a) {
            [$a, $b] = [$b, $a];
        }
        $answer = $op === '+' ? $a + $b : $a - $b;

        session()->set(self::KEY, ['answer' => (string) $answer, 'issued' => time()]);

        return $a . ' ' . $op . ' ' . $b;
    }

    /** Mengembalikan pesan error, atau null jika verifikasi lolos. Soal hangus setelah dicek. */
    public function verify(string $input): ?string
    {
        $guard = session()->get(self::KEY);
        session()->remove(self::KEY);

        if (! is_array($guard) || ! isset($guard['answer'], $guard['issued'])) {
            return 'Verifikasi tidak ditemukan. Silakan isi soal verifikasi yang baru.';
        }

        $age = time() - (int) $guard['issued'];
        if ($age > self::TTL) {
            return 'Soal verifikasi sudah kedaluwarsa. Silakan jawab soal yang baru.';
        }
        if ($age < self::MIN_SECONDS) {
            return 'Formulir dikirim terlalu cepat. Tunggu sebentar lalu coba lagi.';
        }

        $input = trim($input);
        if (! preg_match('/^-?\d{1,3}$/', $input) || ! hash_equals((string) $guard['answer'], (string) (int) $input)) {
            return 'Jawaban verifikasi salah. Silakan coba lagi.';
        }

        return null;
    }
}
