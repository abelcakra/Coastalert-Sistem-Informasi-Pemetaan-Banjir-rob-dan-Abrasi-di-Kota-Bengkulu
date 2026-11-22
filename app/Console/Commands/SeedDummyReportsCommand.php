<?php

namespace App\Console\Commands;

use App\Models\Report;
use App\Models\Spot;
use App\Services\ReportService;
use App\Services\WilayahService;
use Illuminate\Console\Command;
use Throwable;

/**
 * Membuat 10 laporan dummy untuk demo/testing CoastAlert.
 *
 * Laporan dibuat melalui ReportService agar validasi, kode laporan, dan
 * aturan bisnis yang sama dengan laporan warga tetap dipakai. Seluruh
 * laporan berstatus pending dan tidak pernah membuat/mengubah data spots.
 *
 * Penanda dummy yang stabil adalah awalan kontak "0800-0000-" (bukan nomor
 * seluler nyata). Perintah aman dijalankan berulang: laporan dengan kontak
 * yang sudah ada akan dilewati.
 */
class SeedDummyReportsCommand extends Command
{
    protected $signature = 'coastalert:seed-dummy-reports
        {--force : Izinkan pembuatan data demo di lingkungan production}';

    protected $description = 'Buat 10 laporan dummy (5 banjir rob, 5 abrasi) untuk demo; aman dijalankan berulang.';

    private const KONTAK_DUMMY = [
        '0800-0000-0001',
        '0800-0000-0002',
        '0800-0000-0003',
        '0800-0000-0004',
        '0800-0000-0005',
        '0800-0000-0006',
        '0800-0000-0007',
        '0800-0000-0008',
        '0800-0000-0009',
        '0800-0000-0010',
    ];

    public function handle(ReportService $reports, WilayahService $wilayah): int
    {
        if (app()->environment('production') && ! $this->option('force')) {
            $this->error('Perintah ini tidak dijalankan di production tanpa opsi --force.');

            return self::FAILURE;
        }

        $spotSebelum = Spot::query()->count();
        $dibuat = 0;
        $dilewati = 0;
        $gagal = 0;

        foreach ($this->dataDummy() as $data) {
            if (Report::query()->where('kontak', $data['kontak'])->exists()) {
                $dilewati++;
                $this->line('Lewati (sudah ada): '.$data['kontak'].' - '.$data['namaPelapor']);

                continue;
            }

            $lokasi = $wilayah->klasifikasi($data['lat'], $data['lng']);
            if ($lokasi->status !== 'dalam') {
                $gagal++;
                $this->error('Gagal: koordinat di luar Kota Bengkulu untuk '.$data['namaPelapor'].'.');

                continue;
            }

            try {
                $hasil = $reports->buat($data, null);
            } catch (Throwable $e) {
                $gagal++;
                $this->error('Gagal: '.$data['namaPelapor'].' - '.$e->getMessage());

                continue;
            }

            if ($hasil['errors'] !== []) {
                $gagal++;
                $this->error('Gagal: '.$data['namaPelapor'].' - '.implode(' ', $hasil['errors']));

                continue;
            }

            $laporan = $hasil['hasil']['data'];
            $dibuat++;
            $this->info('Dibuat: '.$laporan->kode.' - '.$laporan->jenis.' - '.$laporan->namaPelapor);
        }

        $spotSesudah = Spot::query()->count();
        $totalDummy = Report::query()->whereIn('kontak', self::KONTAK_DUMMY)->count();
        $pendingDummy = Report::query()
            ->whereIn('kontak', self::KONTAK_DUMMY)
            ->where('status', 'pending')
            ->count();
        $robDummy = Report::query()
            ->whereIn('kontak', self::KONTAK_DUMMY)
            ->where('jenis', 'rob')
            ->count();
        $abrasiDummy = Report::query()
            ->whereIn('kontak', self::KONTAK_DUMMY)
            ->where('jenis', 'abrasi')
            ->count();

        $this->newLine();
        $this->line('Dibuat   : '.$dibuat);
        $this->line('Dilewati : '.$dilewati);
        $this->line('Gagal    : '.$gagal);
        $this->line('Total dummy di reports: '.$totalDummy.' (rob '.$robDummy.', abrasi '.$abrasiDummy.', pending '.$pendingDummy.')');
        $this->line('Jumlah spots sebelum/sesudah: '.$spotSebelum.'/'.$spotSesudah);

        if ($spotSesudah !== $spotSebelum) {
            $this->error('PERINGATAN: jumlah spots berubah. Periksa kembali data titik rawan.');

            return self::FAILURE;
        }

        if ($gagal > 0) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dataDummy(): array
    {
        return [
            [
                'jenis' => 'rob',
                'namaPelapor' => 'Dummy Rob 01',
                'kontak' => '0800-0000-0001',
                'alamat' => 'Jl. Pasar Bengkulu No. 12, Kel. Malabero',
                'kecamatan' => 'Teluk Segara',
                'lat' => -3.789792,
                'lng' => 102.255961,
                'deskripsi' => 'Air laut masuk ke permukaan jalan setinggi mata kaki saat pasang malam. Sekitar 20 rumah terdampak dan warga menahan air dengan karung pasir.',
                'tanggal' => '2026-11-03',
            ],
            [
                'jenis' => 'rob',
                'namaPelapor' => 'Dummy Rob 02',
                'kontak' => '0800-0000-0002',
                'alamat' => 'Jl. Sumur Melele No. 8, Kel. Sumur Melele',
                'kecamatan' => 'Teluk Segara',
                'lat' => -3.794654,
                'lng' => 102.249179,
                'deskripsi' => 'Rob merendam halaman dan dapur warga sejak pukul 05.00. Air surut menjelang siang, tetapi meninggalkan lumpur di jalan lingkungan.',
                'tanggal' => '2026-11-06',
            ],
            [
                'jenis' => 'rob',
                'namaPelapor' => 'Dummy Rob 03',
                'kontak' => '0800-0000-0003',
                'alamat' => 'Jl. Anggut Bawah No. 21, Kel. Anggut Bawah',
                'kecamatan' => 'Ratu Samban',
                'lat' => -3.806172,
                'lng' => 102.262850,
                'deskripsi' => 'Jalan lingkungan tergenang air laut setinggi 30 cm. Akses kendaraan roda dua terganggu dan beberapa pedagang menutup lapaknya.',
                'tanggal' => '2026-11-09',
            ],
            [
                'jenis' => 'rob',
                'namaPelapor' => 'Dummy Rob 04',
                'kontak' => '0800-0000-0004',
                'alamat' => 'Jl. Lempuing No. 5, Kel. Lempuing',
                'kecamatan' => 'Ratu Agung',
                'lat' => -3.824025,
                'lng' => 102.278064,
                'deskripsi' => 'Air pasang meluap ke permukiman dekat pantai. Warga memindahkan barang elektronik ke tempat yang lebih tinggi dan meminta pompa air.',
                'tanggal' => '2026-11-12',
            ],
            [
                'jenis' => 'rob',
                'namaPelapor' => 'Dummy Rob 05',
                'kontak' => '0800-0000-0005',
                'alamat' => 'Jl. Teluk Sepang No. 17, Kel. Teluk Sepang',
                'kecamatan' => 'Kampung Melayu',
                'lat' => -3.913102,
                'lng' => 102.272764,
                'deskripsi' => 'Banjir rob menggenangi jalan penghubung antar-RT selama sekitar dua jam pada pagi hari. Ketinggian air diperkirakan 25 cm.',
                'tanggal' => '2026-11-15',
            ],
            [
                'jenis' => 'abrasi',
                'namaPelapor' => 'Dummy Abrasi 01',
                'kontak' => '0800-0000-0006',
                'alamat' => 'Jl. Pasar Bengkulu No. 3, Kel. Pasar Bengkulu',
                'kecamatan' => 'Sungai Serut',
                'lat' => -3.776960,
                'lng' => 102.263020,
                'deskripsi' => 'Garis pantai mundur sekitar 2 meter setelah gelombang tinggi. Beberapa pohon kelapa tumbang dan menutup sebagian jalur pejalan kaki.',
                'tanggal' => '2026-11-07',
            ],
            [
                'jenis' => 'abrasi',
                'namaPelapor' => 'Dummy Abrasi 02',
                'kontak' => '0800-0000-0007',
                'alamat' => 'Jl. Bajak No. 9, Kel. Malabero',
                'kecamatan' => 'Teluk Segara',
                'lat' => -3.783163,
                'lng' => 102.259853,
                'deskripsi' => 'Abrasi menggerus badan jalan pesisir. Muncul retakan selebar 10 cm di tepi pantai dan warga memasang penanda sementara.',
                'tanggal' => '2026-11-10',
            ],
            [
                'jenis' => 'abrasi',
                'namaPelapor' => 'Dummy Abrasi 03',
                'kontak' => '0800-0000-0008',
                'alamat' => 'Jl. Pasar Berkas No. 14, Kel. Pasar Berkas',
                'kecamatan' => 'Teluk Segara',
                'lat' => -3.800375,
                'lng' => 102.254719,
                'deskripsi' => 'Bibir pantai terkikis dan tiang pagar pembatas hampir roboh setelah gelombang besar. Warga menghindari area tersebut saat pasang.',
                'tanggal' => '2026-11-13',
            ],
            [
                'jenis' => 'abrasi',
                'namaPelapor' => 'Dummy Abrasi 04',
                'kontak' => '0800-0000-0009',
                'alamat' => 'Jl. Anggut Bawah No. 30, Kel. Anggut Bawah',
                'kecamatan' => 'Ratu Samban',
                'lat' => -3.805799,
                'lng' => 102.260043,
                'deskripsi' => 'Warga melaporkan hilangnya lahan pekarangan sekitar 1,5 meter akibat abrasi bertahap dalam beberapa bulan terakhir.',
                'tanggal' => '2026-11-18',
            ],
            [
                'jenis' => 'abrasi',
                'namaPelapor' => 'Dummy Abrasi 05',
                'kontak' => '0800-0000-0010',
                'alamat' => 'Jl. Teluk Sepang No. 24, Kel. Teluk Sepang',
                'kecamatan' => 'Kampung Melayu',
                'lat' => -3.918468,
                'lng' => 102.267325,
                'deskripsi' => 'Abrasi dan gelombang ekstrem merusak tanggul sederhana serta menutup akses perahu nelayan. Diperlukan penanganan darurat sebelum musim hujan.',
                'tanggal' => '2026-11-20',
            ],
        ];
    }
}
