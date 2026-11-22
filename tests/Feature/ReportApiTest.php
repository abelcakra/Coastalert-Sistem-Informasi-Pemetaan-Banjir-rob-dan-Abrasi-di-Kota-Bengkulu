<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\Spot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\Concerns\MakesCoastAlertData;
use Tests\TestCase;

class ReportApiTest extends TestCase
{
    use MakesCoastAlertData;
    use RefreshDatabase;

    private string $uploadDir = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->uploadDir = storage_path('framework/testing/uploads-'.uniqid());
        config(['coastalert.upload_dir' => $this->uploadDir]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->uploadDir);

        parent::tearDown();
    }

    /**
     * Membuat data laporan yang valid untuk pengujian.
     *
     * @return array<string, mixed>
     */
    private function validReport(array $overrides = []): array
    {
        return array_merge([
            'namaPelapor' => 'Warga Uji',
            'jenis' => 'rob',
            'deskripsi' => 'Air laut masuk ke permukiman.',
            'lat' => -3.772786,
            'lng' => 102.262581,
            'kontak' => '08123456789',
            'alamat' => 'Jalan Uji Nomor 1',
            'kecamatan' => 'Sungai Serut',
            'tanggal' => '2025-03-04',
        ], $overrides);
    }

    public function test_alur_pengiriman_pelacakan_dan_verifikasi_laporan_publik(): void
    {
        $created = $this->postJson('/api/reports', $this->validReport());

        $created->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('diarsipkan', false)
            ->assertJsonStructure(['data' => ['id', 'kode'], 'pesan']);

        $id = (string) $created->json('data.id');
        $kode = (string) $created->json('data.kode');
        $this->assertMatchesRegularExpression('/^CL-\d{6}$/', $kode);

        $this->getJson('/api/reports/publik')
            ->assertOk()
            ->assertJsonPath('jumlah', 0);

        $tracked = $this->getJson('/api/reports/lacak/'.$kode)->assertOk();
        $tracked->assertJsonPath('data.kode', $kode)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.kecamatan', 'Sungai Serut');
        $this->assertArrayNotHasKey('alamat', $tracked->json('data'));
        $this->assertArrayNotHasKey('namaPelapor', $tracked->json('data'));
        $this->assertArrayNotHasKey('kontak', $tracked->json('data'));

        $this->getJson('/api/reports/lacak/'.substr($kode, 3))
            ->assertOk()
            ->assertJsonPath('data.kode', $kode);

        $admin = $this->withHeaders($this->adminHeaders())->getJson('/api/reports');
        $admin->assertOk()
            ->assertJsonPath('jumlah', 1)
            ->assertJsonPath('data.0.id', $id)
            ->assertJsonPath('data.0.status', 'pending');

        $verified = $this->withHeaders($this->adminHeaders())
            ->patchJson('/api/reports/'.$id, [
                'status' => 'diverifikasi',
                'catatanAdmin' => 'Sudah dicek petugas.',
                'jadikanTitik' => true,
            ]);

        $verified->assertOk()
            ->assertJsonPath('data.status', 'diverifikasi')
            ->assertJsonPath('spotDibuat', true)
            ->assertJsonPath('spot.id', 'lpr_'.$id);

        $spotId = (string) $verified->json('spot.id');
        $this->assertDatabaseHas('spots', ['id' => $spotId, 'jenis' => 'rob', 'jenisAncaman' => 'Banjir Rob', 'terverifikasi' => 1]);

        $second = $this->withHeaders($this->adminHeaders())
            ->patchJson('/api/reports/'.$id, [
                'status' => 'diverifikasi',
                'jadikanTitik' => true,
            ]);

        $second->assertOk()
            ->assertJsonPath('spotDibuat', false)
            ->assertJsonPath('spot.id', $spotId)
            ->assertJsonPath('pesan', 'Laporan sudah memiliki titik; tidak ada titik baru yang dibuat.');

        $this->assertSame(1, Spot::query()->where('id', $spotId)->count());

        $this->getJson('/api/reports/publik')
            ->assertOk()
            ->assertJsonPath('jumlah', 1)
            ->assertJsonPath('data.0.id', $id);

        $stats = $this->getJson('/api/stats')->assertOk();
        $stats->assertJsonPath('ringkasan.totalLaporan', 1)
            ->assertJsonPath('ringkasan.laporanTerverifikasi', 1)
            ->assertJsonPath('ringkasan.laporanPending', 0);
    }

    public function test_statistik_dan_daftar_laporan_publik_tidak_menyertakan_laporan_yang_ditolak(): void
    {
        $this->makeReport(['id' => 'rp_pending', 'status' => 'pending']);
        $this->makeReport(['id' => 'rp_verified', 'status' => 'diverifikasi']);
        $this->makeReport(['id' => 'rp_rejected', 'status' => 'ditolak']);

        $this->getJson('/api/reports/publik')
            ->assertOk()
            ->assertJsonPath('jumlah', 1)
            ->assertJsonPath('data.0.id', 'rp_verified');

        $publicStats = $this->getJson('/api/stats')->assertOk();
        $publicStats->assertJsonPath('ringkasan.totalLaporan', 2)
            ->assertJsonPath('ringkasan.laporanPending', 1)
            ->assertJsonPath('ringkasan.laporanTerverifikasi', 1);
        $this->assertArrayNotHasKey('laporanDitolak', $publicStats->json('ringkasan'));
        $this->assertArrayNotHasKey('terverifikasi', $publicStats->json('laporan'));
        $this->assertArrayNotHasKey('menunggu', $publicStats->json('laporan'));

        $adminStats = $this->withHeaders($this->adminHeaders())->getJson('/api/stats/admin')->assertOk();
        $adminStats->assertJsonPath('ringkasan.totalLaporan', 3)
            ->assertJsonPath('ringkasan.laporanDitolak', 1);
        $adminStats->assertJsonCount(1, 'laporan.terverifikasi')
            ->assertJsonCount(1, 'laporan.menunggu')
            ->assertJsonCount(3, 'laporan.terbaru');
    }

    public function test_foto_laporan_divalidasi_dan_hanya_disimpan_jika_berupa_gambar_valid(): void
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Wl2Z7sAAAAASUVORK5CYII=',
            true,
        );

        $valid = $this->post('/api/reports', $this->validReport([
            'foto' => UploadedFile::fake()->createWithContent('foto.png', (string) $png),
        ]), ['Accept' => 'application/json']);

        $valid->assertCreated();
        $foto = (string) $valid->json('data.foto');
        $this->assertMatchesRegularExpression('#^/uploads/laporan_[^/]+\.png$#', $foto);
        $this->assertFileExists($this->uploadDir.DIRECTORY_SEPARATOR.basename($foto));

        $this->post('/api/reports', $this->validReport([
            'foto' => UploadedFile::fake()->createWithContent('foto.png', 'bukan gambar'),
        ]), ['Accept' => 'application/json'])
            ->assertStatus(400)
            ->assertJsonPath('error', 'Isi berkas tidak sesuai dengan tipe gambar yang diunggah.');

        $this->assertCount(1, File::files($this->uploadDir));
    }

    public function test_laporan_di_luar_batas_wilayah_diarsipkan_dan_disembunyikan_dari_endpoint_publik(): void
    {
        $created = $this->postJson('/api/reports', $this->validReport([
            'lat' => -6.2,
            'lng' => 106.8,
            'kecamatan' => 'Di luar kota',
        ]));

        $created->assertCreated()
            ->assertJsonPath('diarsipkan', true)
            ->assertJsonPath('data.statusLokasi', 'luar');
        $id = (string) $created->json('data.id');
        $kode = (string) $created->json('data.kode');

        $this->getJson('/api/reports/publik')->assertOk()->assertJsonPath('jumlah', 0);
        $this->getJson('/api/stats')->assertOk()->assertJsonPath('ringkasan.totalLaporan', 0);

        $this->withHeaders($this->adminHeaders())
            ->getJson('/api/reports')
            ->assertOk()
            ->assertJsonPath('jumlah', 0);

        $this->withHeaders($this->adminHeaders())
            ->getJson('/api/reports?arsip=1')
            ->assertOk()
            ->assertJsonPath('jumlah', 1)
            ->assertJsonPath('data.0.id', $id);

        $this->getJson('/api/reports/lacak/'.$kode)
            ->assertOk()
            ->assertJsonPath('data.status', 'pending');

        $this->withHeaders($this->adminHeaders())
            ->patchJson('/api/reports/'.$id, ['status' => 'diverifikasi'])
            ->assertStatus(404);

        $this->withHeaders($this->adminHeaders())
            ->deleteJson('/api/reports/'.$id)
            ->assertStatus(404);
    }

    public function test_validasi_laporan_dan_respons_kesalahan_pelacakan(): void
    {
        $this->postJson('/api/reports', [])
            ->assertStatus(400)
            ->assertJsonStructure(['error']);

        $this->postJson('/api/reports', $this->validReport([
            'lat' => 10,
            'lng' => 200,
        ]))->assertStatus(400);

        $this->getJson('/api/reports/lacak/BAD')->assertStatus(400)
            ->assertJsonPath('error', 'Format kode laporan tidak valid. Contoh: CL-123456.');

        $this->getJson('/api/reports/lacak/CL-000000')->assertStatus(404)
            ->assertJsonPath('error', 'Kode laporan tidak ditemukan.');
    }

    public function test_admin_dapat_menolak_dan_menghapus_laporan_aktif(): void
    {
        $report = $this->makeReport(['id' => 'rp_delete']);
        $headers = $this->adminHeaders();

        $this->withHeaders($headers)->patchJson('/api/reports/rp_delete', [
            'status' => 'ditolak',
            'catatanAdmin' => 'Bukan kejadian rob.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'ditolak')
            ->assertJsonPath('data.catatanAdmin', 'Bukan kejadian rob.');

        $this->withHeaders($headers)->patchJson('/api/reports/rp_delete', [
            'status' => 'status-tidak-valid',
        ])->assertStatus(400)
            ->assertJsonPath('error', 'Status tidak valid.');

        $this->withHeaders($headers)->deleteJson('/api/reports/'.$report->id)
            ->assertOk()
            ->assertExactJson(['ok' => true]);

        $this->assertDatabaseMissing('reports', ['id' => 'rp_delete']);
    }

    public function test_verifikasi_laporan_menjadi_titik_memerlukan_koordinat_valid_di_dalam_wilayah(): void
    {
        $this->makeReport([
            'id' => 'rp_outside',
            'lat' => -6.2,
            'lng' => 106.8,
        ]);

        $this->withHeaders($this->adminHeaders())
            ->patchJson('/api/reports/rp_outside', [
                'status' => 'diverifikasi',
                'jadikanTitik' => true,
            ])->assertStatus(404);
    }

    public function test_verifikasi_laporan_abrasi_menjadi_titik_otomatis_masuk_kategori_abrasi_dan_gelombang_ekstrim(): void
    {
        $created = $this->postJson('/api/reports', $this->validReport([
            'jenis' => 'abrasi',
            'deskripsi' => 'Pengikisan bibir pantai.',
        ]))->assertCreated();

        $id = (string) $created->json('data.id');

        $verified = $this->withHeaders($this->adminHeaders())
            ->patchJson('/api/reports/'.$id, [
                'status' => 'diverifikasi',
                'jadikanTitik' => true,
            ])->assertOk();

        $spotId = (string) $verified->json('spot.id');
        $this->assertDatabaseHas('spots', [
            'id' => $spotId,
            'jenis' => 'abrasi',
            'jenisAncaman' => 'Abrasi dan Gelombang Ekstrim',
            'terverifikasi' => 1,
        ]);

        $stats = $this->withHeaders($this->adminHeaders())->getJson('/api/stats/admin')->assertOk();
        $this->assertSame(1, $stats->json('perJenisAncaman.Abrasi dan Gelombang Ekstrim'));
        $this->assertArrayNotHasKey('Abrasi', $stats->json('perJenisAncaman'));
    }
}
