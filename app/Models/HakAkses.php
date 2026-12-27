<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Hak akses per peran (Role-Based Access Control).
 *
 * Daftar fitur dan pilihan tingkatnya ditulis di FITUR. Tabel hak_akses hanya menyimpan
 * pilihan yang diubah Super Admin; selama belum diubah, yang berlaku adalah nilai "bawaan".
 */
#[Table('hak_akses')]
#[Fillable(['peran', 'fitur', 'tingkat'])]
class HakAkses extends Model
{
    public const TIDAK = 'tidak';

    public const LIHAT = 'lihat';

    public const KELOLA = 'kelola';

    /** Nama tingkat untuk ditampilkan. */
    public const LABEL_TINGKAT = [
        self::TIDAK => 'Tidak tampil',
        self::LIHAT => 'Lihat saja',
        self::KELOLA => 'Lihat & kelola',
    ];

    /** Urutan tingkat: kelola mencakup lihat. */
    public const URUTAN_TINGKAT = [self::TIDAK => 0, self::LIHAT => 1, self::KELOLA => 2];

    /**
     * Fitur data poktan yang selalu dapat DILIHAT Super Admin (mode pantau), tidak dapat diubah.
     * Super Admin (PPL/BPP) mendampingi dan menyetujui RDKK, jadi perlu melihat datanya;
     * yang mengisi dan mengubah tetap ketua poktan.
     */
    public const PANTAU_SUPER_ADMIN = [
        'petani', 'lahan', 'musim_tanam', 'penggunaan_lahan', 'realisasi_tanam', 'estimasi',
        'rdkk', 'kuota_resmi', 'transaksi', 'pemantauan', 'cetak', 'laporan', 'rekap_rdkk',
    ];

    /** Peran yang hak aksesnya dapat diatur Super Admin. */
    public const PERAN_DIATUR = [User::PERAN_POKTAN, User::PERAN_GAPOKTAN];

    /**
     * Daftar fitur, dikelompokkan menurut urutan alur kerja.
     *
     *  - "atur"  : peran yang tingkatnya boleh diubah Super Admin, beserta nilai bawaan dan pilihannya.
     *  - "tetap" : peran yang tingkatnya dikunci (tidak dapat diubah).
     *
     * Peran yang tidak disebut sama sekali tidak dapat membuka fitur tersebut, karena datanya
     * memang bukan milik peran itu (misalnya gapoktan tidak punya data petani sendiri).
     * Pilihan "kelola" hanya ada pada fitur yang memang memiliki proses tambah/ubah/hapus.
     */
    public const FITUR = [
        'petani' => [
            'label' => 'Data Petani',
            'kelompok' => '1. Data Anggota',
            'keterangan' => 'Identitas anggota sesuai blangko RDKK.',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::KELOLA, 'pilihan' => [self::TIDAK, self::LIHAT, self::KELOLA]]],
        ],
        'lahan' => [
            'label' => 'Bidang Lahan',
            'kelompok' => '1. Data Anggota',
            'keterangan' => 'Bidang lahan garapan per petani (SPPT, luas, status).',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::KELOLA, 'pilihan' => [self::TIDAK, self::LIHAT, self::KELOLA]]],
        ],
        'musim_tanam' => [
            'label' => 'Musim Tanam',
            'kelompok' => '2. Musim & Pola Tanam',
            'keterangan' => 'MT 1, MT 2, dan MT 3 setiap tahun.',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::KELOLA, 'pilihan' => [self::TIDAK, self::LIHAT, self::KELOLA]]],
        ],
        'penggunaan_lahan' => [
            'label' => 'Rencana Tanam (Ajuan)',
            'kelompok' => '2. Musim & Pola Tanam',
            'keterangan' => 'Komoditas dan luas tanam setiap bidang per MT untuk ajuan RDKK, termasuk terapkan pola tanam.',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::KELOLA, 'pilihan' => [self::TIDAK, self::LIHAT, self::KELOLA]]],
        ],
        'realisasi_tanam' => [
            'label' => 'Realisasi Tanam',
            'kelompok' => '2. Musim & Pola Tanam',
            'keterangan' => 'Yang benar-benar ditanam di lapangan, dibandingkan dengan rencana.',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::KELOLA, 'pilihan' => [self::TIDAK, self::LIHAT, self::KELOLA]]],
        ],
        'estimasi' => [
            'label' => 'Estimasi Pupuk',
            'kelompok' => '3. Perhitungan (Rule-Based System)',
            'keterangan' => 'Hasil perhitungan kebutuhan pupuk; tidak ada isian.',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::LIHAT, 'pilihan' => [self::TIDAK, self::LIHAT]]],
        ],
        'rdkk' => [
            'label' => 'Master RDKK',
            'kelompok' => '4. RDKK & Kuota',
            'keterangan' => 'Status RDKK tahunan: disusun, diserahkan, ditetapkan.',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::KELOLA, 'pilihan' => [self::TIDAK, self::LIHAT, self::KELOLA]]],
        ],
        'kuota_resmi' => [
            'label' => 'Kuota Resmi',
            'kelompok' => '4. RDKK & Kuota',
            'keterangan' => 'Alokasi resmi per petani dari PDF RDKK.',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::KELOLA, 'pilihan' => [self::TIDAK, self::LIHAT, self::KELOLA]]],
        ],
        'transaksi' => [
            'label' => 'Transaksi Penebusan',
            'kelompok' => '5. Penebusan & Pemantauan',
            'keterangan' => 'Pencatatan dan verifikasi penebusan pupuk di kios.',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::KELOLA, 'pilihan' => [self::TIDAK, self::LIHAT, self::KELOLA]]],
        ],
        'pemantauan' => [
            'label' => 'Pemantauan Sisa Kuota',
            'kelompok' => '5. Penebusan & Pemantauan',
            'keterangan' => 'Sisa kuota per petani; gapoktan melihat semua poktan anggotanya.',
            'atur' => [
                User::PERAN_POKTAN => ['bawaan' => self::LIHAT, 'pilihan' => [self::TIDAK, self::LIHAT]],
                User::PERAN_GAPOKTAN => ['bawaan' => self::LIHAT, 'pilihan' => [self::TIDAK, self::LIHAT]],
            ],
        ],
        'cetak' => [
            'label' => 'Cetak Dokumen Ajuan',
            'kelompok' => '6. Dokumen & Laporan',
            'keterangan' => 'Cetak RDKK dan blangko per petani.',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::LIHAT, 'pilihan' => [self::TIDAK, self::LIHAT]]],
        ],
        'laporan' => [
            'label' => 'Laporan Poktan',
            'kelompok' => '6. Dokumen & Laporan',
            'keterangan' => 'Laporan penebusan, perbandingan, dan transaksi.',
            'atur' => [User::PERAN_POKTAN => ['bawaan' => self::LIHAT, 'pilihan' => [self::TIDAK, self::LIHAT]]],
        ],
        'rekap_rdkk' => [
            'label' => 'Rekap RDKK Tingkat Desa',
            'kelompok' => '6. Dokumen & Laporan',
            'keterangan' => 'Rekapitulasi RDKK semua poktan anggota (Lampiran 2 Pedoman RDKK).',
            'atur' => [User::PERAN_GAPOKTAN => ['bawaan' => self::LIHAT, 'pilihan' => [self::TIDAK, self::LIHAT]]],
        ],
        'aturan_dosis' => [
            'label' => 'Aturan Dosis',
            'kelompok' => '7. Referensi Master Umum',
            'keterangan' => 'Basis aturan RBS per kecamatan. Diubah hanya oleh Super Admin.',
            'tetap' => [User::PERAN_SUPER_ADMIN => self::KELOLA],
            'atur' => [
                User::PERAN_POKTAN => ['bawaan' => self::LIHAT, 'pilihan' => [self::TIDAK, self::LIHAT]],
                User::PERAN_GAPOKTAN => ['bawaan' => self::TIDAK, 'pilihan' => [self::TIDAK, self::LIHAT]],
            ],
        ],
        'kios' => [
            'label' => 'Kios (Titik Serah)',
            'kelompok' => '7. Referensi Master Umum',
            'keterangan' => 'Daftar kios penebusan. Diubah hanya oleh Super Admin.',
            'tetap' => [User::PERAN_SUPER_ADMIN => self::KELOLA],
            'atur' => [
                User::PERAN_POKTAN => ['bawaan' => self::LIHAT, 'pilihan' => [self::TIDAK, self::LIHAT]],
                User::PERAN_GAPOKTAN => ['bawaan' => self::TIDAK, 'pilihan' => [self::TIDAK, self::LIHAT]],
            ],
        ],
        'profil' => [
            'label' => 'Profil Poktan & Kata Sandi',
            'kelompok' => '8. Akun',
            'keterangan' => 'Selalu tersedia agar ketua dapat mengganti kata sandinya.',
            'tetap' => [User::PERAN_POKTAN => self::KELOLA],
        ],
    ];
}