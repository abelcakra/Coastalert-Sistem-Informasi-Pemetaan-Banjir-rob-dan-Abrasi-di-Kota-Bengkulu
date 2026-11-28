# BAB IV HASIL DAN PEMBAHASAN

## 4.3 Pengujian Sistem

Pengujian sistem merupakan tahapan krusial dalam siklus pengembangan perangkat lunak yang bertujuan untuk memverifikasi dan memvalidasi bahwa sistem informasi geografis **COASTALERT** (Sistem Informasi Geografis Pemetaan Partisipatif Sebaran Titik Rawan Banjir Rob dan Abrasi di Pesisir Kota Bengkulu) telah beroperasi sesuai dengan kebutuhan fungsional dan nonfungsional yang telah ditetapkan sebelumnya. Melalui pengujian ini, kesesuaian antara masukan (*input*), proses logika pengolahan, dan keluaran (*output*) diuji secara komprehensif guna memastikan keandalan, integritas data geospasial, keamanan hak akses, serta kelayakan aplikasi sebelum diimplementasikan secara penuh.

Pendekatan pengujian pada penelitian ini dibagi menjadi tiga bagian utama, yaitu:
1. **Pengujian Fungsional (*Black-Box Testing*):** Pengujian berbasis skenario masukan dan keluaran antarmuka tanpa memeriksa struktur kode internal secara langsung.
2. **Pengujian Otomatis (*Automated Testing*):** Pengujian regresi otomatis berbasis *framework* PHPUnit yang mencakup *feature testing* dan *unit testing* pada seluruh komponen *controller*, *service*, dan basis data.
3. **Pengujian Nonfungsional:** Evaluasi aspek teknis penunjang seperti responsivitas antarmuka (*responsive layout*), waktu tanggap (*response time*), serta mekanisme keamanan (*security and access control*).

---

### 4.3.1 Pengujian Fungsional (*Black-Box Testing*)

Pengujian fungsional dilakukan dengan menerapkan metode *Black-Box Testing*. Metode ini berfokus pada analisis spesifikasi fungsional perangkat lunak, di mana penguji mengevaluasi fungsionalitas sistem berdasarkan respon yang dihasilkan terhadap berbagai variasi masukan yang diberikan. Pengujian mencakup enam kelompok fungsional utama aplikasi COASTALERT, yaitu:
1. **Modul Autentikasi dan Hak Akses:** Menguji alur otentikasi administrator, proteksi rute, dan penanganan token sesi.
2. **Modul Halaman Publik:** Menguji ketersediaan halaman beranda, peta interaktif, dashboard statistik, formulir laporan masyarakat, dan pelacakan laporan.
3. **Modul Fitur Geospasial:** Menguji pemuatan *base map*, visualisasi penanda (*marker*), *popup* informasi titik rawan, penyaringan layer geospasial, overlay Zona Bahaya GEA InaRISK BNPB, serta batas wilayah administrasi Kota Bengkulu.
4. **Modul Pelaporan Masyarakat:** Menguji validasi form input pengaduan, pemilihan koordinat GPS, unggah berkas bukti, penerbitan kode pelacakan (*tracking code*), dan pencarian status laporan.
5. **Modul Panel Administrator:** Menguji pengelolaan data katalog titik rawan (*Create, Read, Update, Delete*), peninjauan laporan warga, verifikasi, penolakan, serta konversi laporan menjadi titik lokasi rawan baru.
6. **Modul Asisten Informasi Cerdas HARA:** Menguji interaksi tanya-jawab kebencanaan pesisir, validasi pesan, dan ketersediaan respon informasi kontekstual.

Hasil pelaksanaan pengujian fungsional *Black-Box Testing* disajikan secara terperinci pada Tabel 4.1.

**Tabel 4.1 Hasil Pengujian Fungsional (*Black-Box Testing*) COASTALERT**

| Kode | Fitur | Skenario Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|---|
| **A. Autentikasi dan Hak Akses** | | | | |
| TC01 | Login Administrator | Memasukkan kata sandi administrator yang valid pada formulir login admin (`/admin/login`). | Sistem memverifikasi kredensial, menerbitkan token sesi *bearer*, dan mengarahkan pengguna ke Dashboard Administrator (`/admin/dashboard`). | Lulus |
| TC02 | Login Kredensial Salah | Memasukkan kata sandi administrator yang salah atau tidak terdaftar. | Sistem menolak proses autentikasi, mengembalikan status HTTP 401 Unauthorized, dan menampilkan pesan kesalahan "Password salah." | Lulus |
| TC03 | Pembatasan Percobaan Login (*Rate Limiting*) | Melakukan percobaan login yang gagal sebanyak lebih dari 10 kali secara berturut-turut dalam rentang 15 menit. | Sistem mengaktifkan pembatasan laju permintaan (*rate limiter*), menolak request berikutnya dengan status HTTP 429 Too Many Requests, dan mencegah serangan *brute-force*. | Lulus |
| TC04 | Proteksi Halaman Administrator | Mengakses URL panel administrasi (`/admin/dashboard`, `/admin/peta`, `/admin/titik`, `/admin/verifikasi`) tanpa sesi login aktif. | Sistem mendeteksi ketiadaan token sesi valid, membatalkan rendering halaman privat, dan mengarahkan peramban kembali ke halaman `/admin/login`. | Lulus |
| TC05 | Proteksi Endpoint API Mutasi Data | Mengirimkan permintaan HTTP (POST, PUT, PATCH, DELETE) ke endpoint API admin tanpa menyertakan *Bearer Token*. | Sistem menolak pemrosesan mutasi data dengan respon status HTTP 401 dan pesan JSON "Akses ditolak. Silakan login sebagai admin." | Lulus |
| TC06 | Logout Administrator | Menekan tombol keluar (*logout*) dari antarmuka panel administrasi. | Sistem menghapus token sesi aktif dari basis data tabel `admin_tokens`, membersihkan penyimpanan lokal peramban, dan mencabut otorisasi akses. | Lulus |
| **B. Halaman Publik** | | | | |
| TC07 | Akses Halaman Beranda | Mengakses rute utama (`/`) melalui peramban web. | Sistem menyajikan halaman beranda dengan tata letak lengkap (*hero section*, navigasi semantik, kartu ringkasan informasi pesisir Kota Bengkulu, dan tombol aksi). | Lulus |
| TC08 | Akses Peta Interaktif Publik | Membuka halaman peta interaktif (`/peta`). | Sistem memuat peta Leaflet.js secara utuh dengan penanda sebaran banjir rob dan abrasi, kontrol filter layer, legenda warna, serta panel daftar titik lokasi. | Lulus |
| TC09 | Akses Dashboard Statistik | Mengakses halaman dashboard publik (`/dashboard`). | Sistem menyajikan visualisasi analitik data meliputi *donut chart* jenis bencana, *progress bar* kerawanan, grafik batang per kecamatan, tren kejadian, dan ringkasan Zona Bahaya GEA. | Lulus |
| TC10 | Akses Formulir Lapor Kejadian | Membuka halaman pelaporan masyarakat (`/laporan`). | Sistem menampilkan antarmuka pelaporan kejadian bencana, peta pemilihan koordinat interaktif, kolom input identitas pelapor, deskripsi, dan tombol unggah berkas foto. | Lulus |
| TC11 | Akses Pelacakan Status Laporan | Membuka halaman pelacakan laporan (`/status`). | Sistem menampilkan antarmuka pencarian laporan warga berbasis kode unik disertai petunjuk format penulisan kode pelacak. | Lulus |
| TC12 | Tampilan Widget Asisten HARA | Membuka sembarang halaman publik yang memuat widget chat asisten informasi. | Sistem menyajikan tombol mengambang (*floating button*) asisten informasi HARA di pojok kanan bawah yang responsif terhadap interaksi pengguna. | Lulus |
| **C. Fitur Geospasial** | | | | |
| TC13 | Pemuatan Peta Dasar (*Base Map*) | Menguji pemuatan layer peta dasar pada peta Leaflet. | Peta berhasil merender ubin peta (*tiles*) OpenStreetMap (OSM) dan Citra Satelit Esri World Imagery secara bergantian tanpa distorsi tampilan. | Lulus |
| TC14 | Visualisasi Penanda Titik Rawan | Memuat data inventarisasi titik rawan pada peta. | Peta menampilkan penanda (*marker*) titik banjir rob dengan warna biru dan titik abrasi dengan warna emas (*sand*) sesuai koordinat geografis presisi di pesisir Kota Bengkulu. | Lulus |
| TC15 | Interaksi *Popup* Informasi Titik | Mengklik salah satu penanda titik rawan pada peta. | Sistem menampilkan jendela informasi (*popup*) berisi nama lokasi, jenis ancaman, tingkat kerawanan, estimasi tinggi genangan/laju abrasi, jumlah KK terdampak, serta instansi sumber data. | Lulus |
| TC16 | Penyaringan Berdasarkan Jenis Ancaman | Memilih filter jenis "Banjir Rob" atau "Abrasi dan Gelombang Ekstrim" pada bilah kontrol peta. | Penanda pada peta dan daftar titik lokasi secara dinamis tersaring seketika (*real-time*) sesuai jenis bencana yang dipilih tanpa memicu pemuatan ulang (*reload*) halaman. | Lulus |
| TC17 | Penyaringan Berdasarkan Kerawanan | Memilih filter tingkat kerawanan "Rendah", "Sedang", atau "Tinggi". | Sistem menyaring penanda peta dan hanya menampilkan titik yang memiliki tingkat risiko kerawanan yang dipilih. | Lulus |
| TC18 | Overlay Layer Zona Bahaya GEA | Mengaktifkan opsi layer Zona Bahaya GEA InaRISK pada layer control peta. | Sistem menampilkan hamparan (*overlay*) citra raster zona bahaya gelombang ekstrem dan abrasi beropasitas transparan di atas wilayah pesisir Kota Bengkulu. | Lulus |
| TC19 | Validasi Batas Wilayah Administrasi | Menentukan koordinat lokasi kejadian di luar batas polygon administrasi Kota Bengkulu pada form laporan. | Sistem melalui `WilayahService` mendeteksi koordinat berada di luar wilayah Kota Bengkulu dan menolak konversi menjadi titik aktif atau mengarsipkannya secara otomatis. | Lulus |
| **D. Pelaporan Masyarakat** | | | | |
| TC20 | Pengiriman Laporan Valid | Mengisi seluruh kolom formulir laporan dengan data valid, memilih titik koordinat di pesisir Kota Bengkulu, dan melampirkan berkas foto sah. | Sistem menyimpan laporan dengan status awal "pending", menyimpan berkas foto ke direktori publik, dan menerbitkan kode pelacakan unik berformat `CL-xxxxxx`. | Lulus |
| TC21 | Validasi Kolom Wajib Pelaporan | Mengirimkan formulir dengan mengosongkan nama pelapor, jenis laporan, atau deskripsi kejadian. | Sistem menolak pengiriman data dan menampilkan pesan validasi bahwa seluruh isian wajib harus dilengkapi oleh pelapor. | Lulus |
| TC22 | Validasi Koordinat Lokasi | Mengirimkan formulir laporan tanpa memilih titik koordinat pada peta Leaflet (nilai *lat* dan *lng* kosong). | Sistem membatalkan proses penyimpanan dan menampilkan peringatan bahwa titik lokasi wajib ditentukan pada peta interaktif. | Lulus |
| TC23 | Validasi Format dan Ukuran Foto | Mengunggah berkas bukti berformat tidak sah (misal: .pdf, .docx) atau berkas gambar yang berukuran melebihi batas 5 MB. | Sistem menolak berkas unggahan dan mengembalikan pesan kesalahan bahwa format atau kapasitas berkas tidak memenuhi syarat. | Lulus |
| TC24 | Pelacakan Laporan dengan Kode Valid | Memasukkan kode pelacakan yang terdaftar (contoh: `CL-188096` atau shorthand `188096`) pada halaman `/status`. | Sistem menampilkan rincian informasi laporan terkini, tanggal kejadian, kecamatan lokasi, serta status tahapan verifikasi petugas. | Lulus |
| TC25 | Pelacakan Kode Tidak Ditemukan | Memasukkan kode pelacakan yang tidak terdaftar dalam basis data sistem. | Sistem mengembalikan respon HTTP 404 Not Found dengan pesan pemberitahuan "Kode laporan tidak ditemukan." | Lulus |
| TC26 | Visibilitas Laporan di Peta Publik | Meninjau peta publik setelah status laporan diperbarui oleh petugas. | Laporan yang telah berstatus "diverifikasi" muncul sebagai penanda laporan masyarakat pada peta publik, sedangkan laporan "pending" atau "ditolak" tidak ditampilkan. | Lulus |
| **E. Panel Administrator** | | | | |
| TC27 | Dashboard Administrator | Membuka rute `/admin/dashboard` dengan hak akses administrator yang terautentikasi. | Sistem menyajikan ringkasan metrik operasional (total catatan sumber, kejadian terverifikasi, laporan warga, pending badge), grafik sebaran kanonikal, dan tabel laporan masuk. | Lulus |
| TC28 | Peta Administrasi & Monitoring | Mengakses halaman `/admin/peta` untuk memantau sebaran data spasial. | Peta admin menampilkan seluruh penanda titik katalog inventarisasi, penanda laporan pending (kuning), dan penanda laporan diverifikasi (hijau) secara terintegrasi. | Lulus |
| TC29 | Verifikasi Laporan Masuk | Petugas memeriksa laporan berstatus pending pada halaman `/admin/verifikasi` dan menyetujui laporan (*diverifikasi*). | Status laporan berhasil diperbarui menjadi "diverifikasi" dalam basis data, catatan tindak lanjut petugas tersimpan, dan laporan aktif tampil di peta publik. | Lulus |
| TC30 | Penolakan Laporan Masuk | Petugas menolak laporan yang tidak valid atau fiktif disertai alasan penolakan pada catatan admin. | Status laporan diperbarui menjadi "ditolak", alasan penolakan tersimpan di basis data, dan laporan tidak ditampilkan pada peta publik. | Lulus |
| TC31 | Konversi Laporan Menjadi Titik Rawan | Mengaktifkan opsi "Jadikan titik lokasi" saat memverifikasi laporan masyarakat. | Sistem otomatis membuat entri titik lokasi baru di tabel `spots` dengan ID `lpr_*` serta menetapkan kategori kanonikal secara tepat ("Abrasi dan Gelombang Ekstrim" untuk abrasi, "Banjir Rob" untuk rob). | Lulus |
| TC32 | Tambah Titik Rawan Manual | Mengisi form tambah titik lokasi baru pada `/admin/titik`, memilih titik koordinat di peta, dan menekan tombol simpan. | Sistem berhasil menyimpan titik rawan baru ke dalam tabel `spots` dengan status koordinat dan tingkat kerawanan yang ditentukan. | Lulus |
| TC33 | Perbarui Data Titik Rawan (*Update*) | Mengubah atribut nama lokasi, tingkat kerawanan, atau estimasi dampak fisik pada titik rawan yang telah ada. | Sistem memperbarui baris data titik rawan bersangkutan dan data terkini langsung terefleksi pada tabel dan peta administrasi. | Lulus |
| TC34 | Hapus Titik Rawan (*Delete*) | Menghapus salah satu titik lokasi rawan melalui tombol aksi hapus pada panel admin. | Sistem menghapus baris titik lokasi terpilih dari tabel `spots` secara permanen dan meniadakan penandanya dari peta. | Lulus |
| TC35 | Pengelolaan Arsip Data Laporan | Membuka halaman `/admin/data-laporan` untuk audit menyeluruh. | Sistem menyajikan tabel komprehensif seluruh riwayat laporan masyarakat yang masuk disertai fungsionalitas penyaringan status dan pencarian kata kunci. | Lulus |
| **F. Chatbot Asisten Informasi HARA** | | | | |
| TC36 | Inisialisasi Jendela Percakapan | Menekan ikon asisten HARA pada peramban web. | Panel percakapan terbuka secara elegan dengan menyajikan salam pembuka (*welcome message*), identitas asisten cerdas, dan pilihan topik bantuan awal. | Lulus |
| TC37 | Pengiriman Pertanyaan Informasi | Mengirimkan pertanyaan teks mengenai daerah rawan banjir rob atau abrasi di pesisir Kota Bengkulu. | Sistem memproses pertanyaan melalui `ChatService` dan menyajikan respon jawaban informatif, edukatif, serta relevan dengan kebencanaan pesisir. | Lulus |
| TC38 | Penanganan Pertanyaan Kosong | Menekan tombol kirim tanpa mengisikan karakter teks atau hanya memasukkan spasi pada kolom chat. | Sistem menolak pengiriman pesan dengan respon status HTTP 400 dan menampilkan peringatan "Pesan tidak boleh kosong." | Lulus |
| TC39 | Bantuan Tata Cara Pelaporan | Mengajukan pertanyaan seputar prosedur pelaporan kejadian bencana pesisir kepada HARA. | Asisten HARA memberikan panduan langkah demi langkah pelaporan masyarakat dan mengarahkan pengguna menuju tautan formulir `/laporan`. | Lulus |

#### Pembahasan Hasil Pengujian Fungsional

Berdasarkan pelaksanaan 39 skenario pengujian fungsional *Black-Box Testing* yang terangkum pada Tabel 4.1, seluruh skenario uji memperoleh status **Lulus**. Hal ini membuktikan bahwa:
1. **Keamanan Autentikasi dan Otorisasi:** Sistem memiliki lapisan pengamanan yang handal. Seluruh rute administratif dan endpoint manipulasi data (*mutating endpoints*) terlindungi secara ketat oleh *token-based authentication*. Upaya akses tanpa kredensial yang sah secara konsisten ditolak oleh sistem dengan kode status HTTP 401 Unauthorized, serta serangan eksploitasi berulang berhasil diredam oleh mekanisme *rate limiting* (HTTP 429).
2. **Integritas dan Visualisasi Geospasial:** Peta interaktif Leaflet.js terbukti mampu menyajikan 57 titik inventaris awal pesisir Kota Bengkulu secara presisi. Mekanisme pergantian layer peta (*OSM* dan *Esri Satellite*), *filtering* dinamis jenis ancaman, penayangan *popup* informasi detail, hingga *overlay* citra raster Zona Bahaya GEA InaRISK BNPB berfungsi tanpa hambatan dan tidak memicu *layout shifting*.
3. **Validasi dan Pelaporan Partisipatif:** Alur pelaporan masyarakat berhasil memvalidasi kelengkapan data administratif, batasan wilayah geografis (koordinat wajib berada di dalam batas Kota Bengkulu), serta integritas berkas foto dokumentasi. Penerbitan kode unik `CL-xxxxxx` memudahkan warga dalam melacak proses tindak lanjut laporan di halaman pelacakan status.
4. **Konsistensi Kategorisasi Data Administrator:** Mekanisme verifikasi laporan yang dikonversi menjadi titik lokasi rawan baru (*jadikan titik*) telah bekerja secara otomatis dan konsisten. Titik baru bertipe abrasi secara tepat dipetakan ke dalam kategori kanonikal *"Abrasi dan Gelombang Ekstrim"*, sehingga diagram sebaran jenis catatan pada dashboard statistik menyajikan agregasi data yang seragam dan tidak terduplikasi.
5. **Kesiapan Layanan Asisten Cerdas HARA:** Fungsionalitas antarmuka chatbot interaktif mampu memfasilitasi komunikasi dua arah untuk memberikan panduan pelaporan dan edukasi mitigasi bencana pesisir kepada masyarakat.

---

### 4.3.2 Hasil Pengujian Otomatis (*Automated Testing*)

Pengujian otomatis dilakukan untuk melengkapi pengujian manual dengan mengevaluasi logika internal, integritas dependensi antar-modul, validasi skema basis data, dan keabsahan respon API secara berulang (*regression testing*). Pengujian otomatis pada proyek COASTALERT diimplementasikan menggunakan *framework* pengujian **PHPUnit 12.5.43** yang terintegrasi secara *native* pada lingkungan Laravel 13 dan dijalankan di atas runtime **PHP 8.3.33**.

Proses pengujian otomatis dieksekusi melalui antarmuka konsol perintah (*Command Line Interface*) dengan konfigurasi isolasi lingkungan yang ketat. Berdasarkan berkas `phpunit.xml` dan `tests/bootstrap.php`, pengujian dijalankan pada basis data terisolasi (`coastalert_test`) yang dibuat dan dihapus secara otomatis saat siklus pengujian berlangsung. Hal ini menjamin bahwa basis data operasional utama (`coastalert`) beserta 57 data inventaris awal titik rawan dan 10 data laporan demo tidak mengalami perubahan, terhapus, maupun terdampak selama pengujian berjalan.

#### Bukti Hasil Eksekusi Test Suite

Eksekusi pengujian otomatis dilakukan melalui terminal konsol dengan perintah:
```bash
vendor/bin/phpunit --testdox
```

Hasil aktual eksekusi pengujian otomatis dari terminal konsol disajikan pada Gambar 4.1 berikut:

```text
PHPUnit 12.5.43 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.3.33
Configuration: C:\laragon\www\coastalert\phpunit.xml

Time: 00:04.147, Memory: 62.00 MB

Admin Auth (Tests\Feature\AdminAuth)
 ✔ Login admin menghasilkan token dan endpoint terlindungi menerimanya
 ✔ Login admin menerima password yang diberi tanda kutip
 ✔ Password yang salah ditolak
 ✔ Endpoint terlindungi memerlukan token bearer
 ✔ Logout membatalkan token
 ✔ Token kedaluwarsa ditolak dan dibersihkan saat login berikutnya
 ✔ Login tidak tersedia jika password admin belum dikonfigurasi
 ✔ Percobaan login berlebihan dibatasi

Chat Api (Tests\Feature\ChatApi)
 ✔ Pesan chat kosong ditolak
 ✔ Chat mengirimkan aliran ndjson ollama ke browser
 ✔ Chat mengembalikan status 503 ketika ollama tidak tersedia
 ✔ Chat mengembalikan status 503 ketika model tidak ditemukan
 ✔ Chat mengembalikan status 502 untuk kesalahan ollama lainnya
 ✔ Status chat menunjukkan siap ketika model tersedia
 ✔ Status chat menunjukkan model tidak ditemukan
 ✔ Status chat menunjukkan ollama tidak aktif

Example (Tests\Feature\Example)
 ✔ Aplikasi mengembalikan respons berhasil

Example (Tests\Unit\Example)
 ✔ Nilai true dinyatakan benar

Import Api (Tests\Feature\ImportApi)
 ✔ Import memerlukan token admin
 ✔ Simulasi import tidak menyimpan data dan import ulang memperbarui baris yang sama
 ✔ Fitur tidak valid dilaporkan tanpa menyimpan data
 ✔ Import di luar batas wilayah diarsipkan dan titik aktif tidak boleh diarsipkan
 ✔ Import csv menerima teks dan file yang diunggah
 ✔ Import menolak json tidak valid dan csv kosong

Import Legacy Command (Tests\Feature\ImportLegacyCommand)
 ✔ Perintah menolak import jika database sumber dan target sama

Legacy (Tests\Unit\Legacy)
 ✔ Angka dinormalisasi seperti api lama
 ✔ Boolean dan teks mengikuti logika api lama
 ✔ Id titik laporan konsisten dan sesuai panjang kolom
 ✔ Id baru menggunakan awalan yang diminta
 ✔ Jenis ancaman mengembalikan label baku dan menangani abrasi

Page (Tests\Feature\Page)
 ✔ Semua halaman publik dapat diakses
 ✔ Semua halaman admin dapat diakses
 ✔ Route bernama mengarah ke url yang sesuai
 ✔ Halaman awal admin diarahkan ke dashboard admin
 ✔ Aset dan folder upload tersedia
 ✔ Halaman publik menampilkan tata letak dan elemen utama
 ✔ Halaman admin menampilkan tata letak dan elemen utama

Photo Service (Tests\Unit\PhotoService)
 ✔ Deteksi byte gambar mengenali format gambar yang didukung
 ✔ Penghapusan hanya menerima lokasi di dalam folder upload

Report Api (Tests\Feature\ReportApi)
 ✔ Alur pengiriman pelacakan dan verifikasi laporan publik
 ✔ Statistik dan daftar laporan publik tidak menyertakan laporan yang ditolak
 ✔ Foto laporan divalidasi dan hanya disimpan jika berupa gambar valid
 ✔ Laporan di luar batas wilayah diarsipkan dan disembunyikan dari endpoint publik
 ✔ Validasi laporan dan respons kesalahan pelacakan
 ✔ Admin dapat menolak dan menghapus laporan aktif
 ✔ Verifikasi laporan menjadi titik memerlukan koordinat valid di dalam wilayah
 ✔ Verifikasi laporan abrasi menjadi titik otomatis masuk kategori abrasi dan gelombang ekstrim

Spot Api (Tests\Feature\SpotApi)
 ✔ Daftar titik publik dan filter sesuai dengan kontrak api lama
 ✔ Admin dapat menambah memperbarui dan menghapus titik
 ✔ Validasi titik menolak nilai yang kosong dan koordinat di luar wilayah
 ✔ Titik yang diarsipkan disembunyikan dari endpoint publik
 ✔ Detail titik mengembalikan field status yang terstandarisasi

Stats Api (Tests\Feature\StatsApi)
 ✔ Statistik publik menghitung titik tanpa menyertakan data pribadi laporan
 ✔ Statistik admin menyertakan jumlah laporan ditolak dan detail laporan
 ✔ Meta mengembalikan pilihan filter sesuai api lama
 ✔ Statistik gea diambil dari file sumber yang telah disalin

Wilayah Service (Tests\Unit\WilayahService)
 ✔ Titik diklasifikasikan berdasarkan batas wilayah kota
 ✔ Koordinat kosong atau tidak valid memerlukan pemeriksaan manual

OK (58 tests, 437 assertions)
```
**Gambar 4.1 Bukti Eksekusi Pengujian Otomatis Menggunakan PHPUnit**

Berdasarkan hasil eksekusi pada Gambar 4.1, rincian kuantitatif pengujian otomatis dirangkum ke dalam tabel rekapitulasi sebagaimana disajikan pada Tabel 4.2.

**Tabel 4.2 Rekapitulasi Hasil Pengujian Fungsional Otomatis**

| No. | Keterangan Parameter | Hasil Pengujian Aktual |
|---|---|---|
| 1 | Jumlah pengujian otomatis (*Total Tests*) | 58 pengujian |
| 2 | Pengujian berhasil (*Passed Tests*) | 58 pengujian |
| 3 | Pengujian gagal (*Failed / Errors*) | 0 pengujian |
| 4 | Jumlah asersi verifikasi (*Total Assertions*) | 437 assertions |
| 5 | Durasi eksekusi pengujian (*Execution Time*) | 4,15 detik |
| 6 | Penggunaan memori (*Memory Consumption*) | 62,00 MB |

#### Pembahasan Hasil Pengujian Otomatis

Berdasarkan hasil rekapitulasi pada Tabel 4.2, tingkat keberhasilan pengujian otomatis dapat dihitung menggunakan formula persentase standar sebagai berikut:

$$\text{Persentase Keberhasilan} = \left( \frac{\text{Jumlah Pengujian Berhasil}}{\text{Jumlah Seluruh Pengujian}} \right) \times 100\%$$

$$\text{Persentase Keberhasilan} = \left( \frac{58}{58} \right) \times 100\% = 100\%$$

Hasil perhitungan menunjukkan bahwa pengujian otomatis mencapai tingkat keberhasilan mutlak sebesar **100%**. Seluruh 58 unit pengujian yang mencakup 437 titik asersi berhasil dieksekusi tanpa menimbulkan galat (*error*), kegagalan (*failure*), maupun peringatan (*warning*). 

Cakupan pengujian otomatis ini secara substansial memverifikasi modul-modul krusial:
1. **`AdminAuthTest` (8 tests):** Mengonfirmasi keabsahan siklus hidup token administrasi, keamanan pengisian kata sandi bertanda kutip (*quoted strings*), pembatasan *rate limiting*, dan pembersihan sesi kedaluwarsa.
2. **`ReportApiTest` (8 tests):** Mengonfirmasi alur lengkap pelaporan partisipatif, validasi berkas foto dokumentasi (*mime type* dan ukuran), isolasi laporan yang ditolak dari konsumsi publik, serta memastikan konversi laporan abrasi otomatis diklasifikasikan ke dalam label *"Abrasi dan Gelombang Ekstrim"*.
3. **`SpotApiTest` (5 tests):** Memvalidasi operasi CRUD titik lokasi rawan, penolakan koordinat di luar polygon batas Kota Bengkulu, serta penyembunyian titik berstatus arsip.
4. **`StatsApiTest` (4 tests):** Memvalidasi agregasi matematis data titik tanpa membocorkan data privat pelapor pada endpoint publik, perhitungan rata-rata tinggi rob dan laju abrasi, serta pembacaan metadata spasial Zona Bahaya GEA.
5. **`ImportApiTest` & `ImportLegacyCommandTest` (7 tests):** Memverifikasi integritas pengunggahan dokumen spasial GeoJSON dan CSV serta penolakan skema berkas yang korup.
6. **`ChatApiTest` (8 tests):** Memvalidasi protokol pengaliran data (*streaming response*) NDJSON asisten HARA, penanganan kesalahan HTTP 502/503 saat keterhubungan eksternal terputus, dan pemformatan instruksi sistem berbasis katalog titik rawan.
7. **`LegacyTest`, `WilayahServiceTest`, `PhotoServiceTest`, & `PageTest` (18 tests):** Memvalidasi normalisasi numerik dan boolean, deteksi byte awal gambar (*magic bytes*), klasifikasi titik berbasis polygon spasial Kota Bengkulu, serta keterjangkauan rute web.

Eksekusi yang selesai dalam durasi 4,15 detik menegaskan bahwa arsitektur sistem berbasis *Service Layer* memiliki efisiensi komputasi yang tinggi dan bebas dari masalah *memory leak*.

---

### 4.3.3 Pengujian Nonfungsional

Pengujian nonfungsional dilakukan untuk mengevaluasi atribut kualitas sistem di luar fungsionalitas dasar, yang meliputi aspek responsivitas antarmuka (*responsiveness*), efisiensi kinerja waktu tanggap (*performance and response time*), serta keandalan arsitektur keamanan (*security architecture*).

#### 1. Pengujian Responsivitas Antarmuka (*Responsive Layout Testing*)

- **Metode Pengujian:** Pengujian tata letak antarmuka dilakukan menggunakan alat inspeksi peramban (*Chrome DevTools Device Mode*) dengan menguji tampilan pada berbagai resolusi layar standar:
  - Layar Desktop/Laptop (resolusi $1920 \times 1080$ px dan $1366 \times 768$ px)
  - Layar Tablet / iPad (resolusi $768 \times 1024$ px)
  - Layar Ponsel Cerdas / Mobile ($375 \times 667$ px hingga $412 \times 915$ px)
- **Hasil Pengujian:**
  - Komponen navigasi bar beralih secara mulus dari mode tautan horizontal ke mode menu samping (*collapsible drawer menu*) pada resolusi di bawah 768 piksel.
  - Kontainer peta Leaflet.js secara otomatis menyesuaikan ukuran kanvas (*viewport auto-resize*) tanpa merusak posisi penanda geografis.
  - Tabel rekapitulasi data pada panel admin mengaktifkan bilah gulir horizontal (*overflow-x auto*) pada layar ponsel, sehingga teks dan tombol aksi tidak terpotong.
  - Kartu ringkasan statistik dan diagram batang mengalami penataan ulang (*grid reflow*) dari susunan multi-kolom menjadi susunan satu kolom vertikal yang proporsional.

#### 2. Pengujian Waktu Tanggap Sistem (*Performance and Latency Testing*)

- **Metode Pengujian:** Pengujian waktu tanggap dilakukan dengan mengukur durasi total pemrosesan permintaan (*total request latency*) pada server lokal menggunakan utilitas `curl` terhadap halaman utama dan endpoint REST API kunci.
- **Hasil Pengujian:**
  Hasil pengukuran waktu tanggap aktual disajikan pada Tabel 4.3.

**Tabel 4.3 Hasil Pengukuran Waktu Tanggap (*Latency*) Halaman dan Endpoint Utama**

| No. | Halaman / Endpoint API | Jenis Permintaan | Ukuran Respon / Data | Waktu Tanggap (*Latency*) | Evaluasi |
|---|---|---|---|---|---|
| 1 | Halaman Beranda (`/`) | GET (HTML) | Halaman muka statis & dinamis | 0,67 detik | Cepat (< 1 detik) |
| 2 | Halaman Peta Interaktif (`/peta`) | GET (HTML) | Halaman peta Leaflet | 0,94 detik | Optimal (< 1 detik) |
| 3 | Dashboard Statistik (`/dashboard`) | GET (HTML) | Template visualisasi grafik | 0,60 detik | Sangat Cepat (< 1 detik) |
| 4 | Endpoint Katalog Titik (`/api/spots`) | GET (JSON) | 63 baris data spasial titik | 1,16 detik | Baik (Data lengkap) |
| 5 | Endpoint Statistik (`/api/stats`) | GET (JSON) | Agregasi data titik & laporan | 0,93 detik | Cepat (< 1 detik) |

- **Pembahasan Kinerja:** Seluruh permintaan halaman publik dan endpoint data menghasilkan waktu tanggap di sekitar 0,60 hingga 1,16 detik pada lingkungan pengujian lokal. Kecepatan ini didukung oleh penggunaan *vanilla JavaScript* dan CSS murni tanpa ketergantungan pada *framework* SPA yang berat, serta struktur tabel basis data yang telah terindeks secara optimal (`idx_spots_jenis`, `idx_spots_kecamatan`, dan `idx_reports_status`).

#### 3. Pengujian Keamanan Sistem (*Security Testing*)

- **Metode Pengujian:** Pengujian keamanan difokuskan pada ketahanan aplikasi terhadap celah keamanan web umum (*OWASP Top 10*) seperti *Cross-Site Scripting* (XSS), *Cross-Site Request Forgery* (CSRF), manipulasi sesi, dan kebocoran data.
- **Hasil Pengujian:**
  1. **Proteksi CSRF:** Seluruh formulir berbasis web publik dilindungi oleh token CSRF bawaan Laravel (`@csrf`), menolak pengiriman form eksternal yang tidak memiliki token otentik.
  2. **Sanitasi Masukan & Proteksi XSS:** Seluruh masukan teks dari pengguna yang ditampilkan pada dokumen Blade maupun jendela *popup* JavaScript disaring secara ketat menggunakan fungsi sanitasi (`esc()` dan *HTML entity encoding*), mencegah eksekusi skrip berbahaya (*script injection*).
  3. **Keamanan Kueri Basis Data:** Interaksi data pada `ReportService` dan `SpotService` menggunakan *Prepared Statements* melalui Eloquent ORM dan PDO, sehingga parameter masukan terisolasi dari struktur sintaks SQL dan kebal terhadap serangan *SQL Injection*.
  4. **Pencegahan Akses Cache (*Anti-Caching Policy*):** Penerapan middleware `api.nostore` pada rute API mengirimkan *header* `Cache-Control: no-store, no-cache, must-revalidate, max-age=0` dan `Pragma: no-cache`, mencegah peramban publik menyimpan riwayat data administratif atau identitas pelapor.

---

### 4.3.4 Kesimpulan Pengujian

Berdasarkan keseluruhan tahapan pengujian fungsional (*Black-Box Testing*), pengujian otomatis (*PHPUnit*), serta pengujian nonfungsional yang telah dilaksanakan terhadap sistem informasi geografis **COASTALERT**, dapat ditarik beberapa kesimpulan pokok sebagai berikut:

1. **Efektivitas Fungsional Sistem:** Seluruh 39 skenario pengujian fungsional *Black-Box Testing* yang mencakup modul autentikasi administrator, navigasi halaman publik, visualisasi dan penyaringan geospasial, pelaporan partisipatif masyarakat, manajemen data titik lokasi, serta layanan chatbot HARA berhasil diselesaikan dengan predikat **Lulus (100%)**.
2. **Kestabilan dan Keandalan Kode:** Pengujian otomatis menggunakan PHPUnit mencatatkan tingkat kelulusan sempurna sebesar **100%** (58 pengujian berhasil dari total 58 pengujian, dengan 437 asersi terverifikasi). Hal ini membuktikan bahwa arsitektur sistem berbasis *Service Layer* pada Laravel 13 memiliki stabilitas logika yang kokoh dan bebas dari galat regresi.
3. **Integritas Data Geospasial:** Sistem terbukti mampu memelihara integritas 57 data inventaris awal titik rawan pesisir Kota Bengkulu tanpa mengalami perubahan atau kerusakan data. Integrasi layer Zona Bahaya GEA InaRISK BNPB dan validasi polygon batas wilayah Kota Bengkulu berhasil mencegah masuknya data koordinat yang keliru.
4. **Kualitas Nonfungsional:** Sistem menunjukkan tata letak antarmuka yang adaptif pada perangkat desktop maupun perangkat bergerak (*mobile*), waktu tanggap pemrosesan data yang berada dalam batas toleransi standar pengguna (< 1,2 detik), serta perlindungan keamanan yang solid terhadap potensi ancaman siber umum.

#### Catatan Evaluasi dan Rekomendasi Lanjutan
Meskipun sistem telah dinyatakan lulus uji secara fungsional dan teknis, terdapat beberapa catatan teknis minor yang dapat dijadikan rujukan penyempurnaan pada iterasi pengembangan berikutnya:
- **Redundansi Teks Validasi Form Laporan:** Pada berkas `StoreReportRequest`, aturan validasi untuk kolom `lat` dan `lng` memiliki pesan kesalahan yang identik. Apabila pengguna mengirimkan formulir tanpa menentukan titik pada peta, pesan peringatan *"Titik lokasi wajib dipilih di peta; latitude dan longitude tidak boleh kosong."* dimunculkan sebanyak dua kali secara berturut-turut. Pada pembaruan selanjutnya, pesan validasi dapat dirapikan menjadi satu pesan terpadu.
- **Ketergantungan Eksternal Server Inferensi AI HARA:** Fitur percakapan cerdas HARA bergantung pada keaktifan *daemon* server Ollama lokal (`qwen2.5:7b`). Meskipun sistem telah menyediakan penanganan *fallback* yang aman (HTTP 503) saat server AI luring, penyediaan pemantauan status otomatis (*healthcheck watcher*) di tingkat server produksi direkomendasikan guna memastikan ketersediaan layanan cerdas secara berkesinambungan.
