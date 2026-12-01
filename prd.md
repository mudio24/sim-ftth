# Product Requirements Document (PRD)

## Aplikasi Manajemen FTTH

**Versi:** 1.0\
**Tanggal:** 30 November 2026\
**Status:** Draft untuk acuan pengembangan\
**Platform:** Web Application + Progressive Web App (PWA)

## 1. Ringkasan Produk

Aplikasi Manajemen FTTH adalah aplikasi internal untuk membantu ISP
mengelola dan menelusuri data infrastruktur fiber-to-the-home (FTTH),
mulai dari OLT, PON, ODP, port ODP, hingga pelanggan.

Fokus utama aplikasi adalah memudahkan staf menemukan lokasi dan alamat
perangkat jaringan maupun pelanggan, mengetahui hubungan pelanggan
dengan perangkat jaringan, serta memantau kapasitas dan ketersediaan
port pada setiap ODP.

Aplikasi dikembangkan menggunakan proyek Laravel 12 yang sudah tersedia.
Aplikasi dapat digunakan melalui komputer dan smartphone serta dapat
dipasang sebagai PWA.

## 2. Latar Belakang dan Masalah

Data pelanggan dan jaringan saat ini tersedia dalam workbook Excel
dengan beberapa sheet yang memiliki fungsi berbeda. Struktur data
tersebar sehingga pencarian alamat OLT/ODP, identifikasi hubungan
pelanggan dengan perangkat, dan pemeriksaan ODP penuh membutuhkan proses
manual.

Masalah yang ingin diselesaikan: 1. Pencarian pelanggan dan alamat
perangkat jaringan belum terpusat. 2. Sulit menelusuri pelanggan
terhubung ke OLT, PON, ODP, dan port tertentu. 3. Sulit mengetahui ODP
yang masih tersedia, hampir penuh, atau penuh. 4. Data lokasi ODP perlu
dapat dilihat melalui koordinat GPS dan peta. 5. Perubahan koneksi
pelanggan perlu memiliki riwayat. 6. Petugas lapangan perlu mengakses
data melalui smartphone.

## 3. Tujuan Produk

### Tujuan utama

-   Menyatukan data pelanggan dan infrastruktur FTTH dalam satu
    aplikasi.
-   Mempercepat pencarian pelanggan, OLT, PON, dan ODP.
-   Menampilkan hubungan pelanggan dengan port dan perangkat jaringan.
-   Memantau kapasitas ODP secara otomatis berdasarkan data port.
-   Menyediakan peta lokasi ODP menggunakan GPS.
-   Menyediakan akses responsif melalui desktop dan smartphone.

### Tujuan pendukung

-   Menyediakan riwayat perubahan koneksi pelanggan.
-   Menyediakan catatan dan foto kondisi ODP.
-   Menyiapkan proses import data Excel yang dapat divalidasi.
-   Menyediakan pencatatan aktivitas pengguna.
-   Menyiapkan fondasi PWA untuk penggunaan lapangan.

### Bukan tujuan tahap awal

-   Mengirim konfigurasi atau perintah ke OLT, ONU, atau MikroTik.
-   Mengelola konfigurasi perangkat jaringan secara langsung.
-   Melakukan provisioning pelanggan otomatis.
-   Menggantikan sistem billing ISP.
-   Menentukan apakah pelanggan merupakan reseller.
-   Menyediakan sinkronisasi perubahan data pelanggan secara offline
    pada versi awal.

## 4. Pengguna dan Hak Akses

### Admin

-   Mengelola pengguna dan peran.
-   Mengelola seluruh data wilayah, OLT, PON, ODP, port, dan pelanggan.
-   Melakukan import dan export data.
-   Melihat riwayat aktivitas.
-   Mengelola konfigurasi aplikasi.

### Operator

-   Melihat dan mencari data jaringan serta pelanggan.
-   Mengelola data pelanggan dan infrastruktur sesuai izin.
-   Mencatat instalasi, perubahan koneksi, dan pemutusan pelanggan.
-   Melihat monitoring kapasitas ODP.

### Teknisi

-   Mencari pelanggan dan ODP.
-   Melihat alamat serta lokasi ODP.
-   Melihat ketersediaan port.
-   Melihat informasi koneksi sesuai hak akses.
-   Menambahkan foto, catatan, dan laporan kondisi ODP jika diizinkan.

Authorization harus ditegakkan di backend melalui middleware, policy,
atau mekanisme Laravel. Menyembunyikan tombol di antarmuka saja tidak
cukup.

## 5. Ruang Lingkup Fungsional

### 5.1 Dashboard

Menampilkan: - Total OLT. - Total PON. - Total ODP. - Total pelanggan. -
Jumlah ODP penuh. - Jumlah ODP hampir penuh. - Jumlah ODP maintenance
atau tidak aktif.

Angka harus dibaca dari database. Jika belum ada data, tampilkan nol dan
empty state.

### 5.2 Manajemen Wilayah

Data: nama, kode, deskripsi, status aktif.\
Fitur: daftar, tambah, ubah, aktif/nonaktif, serta melihat perangkat dan
pelanggan terkait.

### 5.3 Manajemen OLT

Data minimal: - Wilayah, nama, kode, merek, model. - IP address
opsional. - Alamat. - Latitude dan longitude opsional. - Deskripsi dan
status aktif.

Fitur: CRUD, pencarian berdasarkan nama/kode/wilayah/alamat, serta
daftar PON di bawah OLT.

### 5.4 Manajemen PON

Data: OLT induk, nomor PON, nama/label, deskripsi, status aktif.\
Fitur: CRUD dan daftar ODP. Nomor PON tidak boleh duplikat dalam OLT
yang sama.

### 5.5 Manajemen ODP

Data: - Wilayah dan PON induk. - Nama dan kode ODP. - Alamat/petunjuk
lokasi. - Latitude dan longitude. - Kapasitas port. - Deskripsi. -
Status active, maintenance, atau inactive.

Fitur: CRUD, pencarian, daftar port dan pelanggan, kapasitas, peta,
foto, serta catatan ODP.

### 5.6 Manajemen Port ODP

Status port: - `available` - `occupied` - `reserved` - `damaged`

Aturan: - Nomor port unik dalam satu ODP. - Port occupied harus terkait
dengan pelanggan yang menempatinya. - Satu port tidak boleh ditempati
lebih dari satu pelanggan aktif pada waktu yang sama. - Port reserved
dan damaged tidak ditawarkan sebagai port tersedia. - Perubahan status
port harus tercatat.

### 5.7 Manajemen Pelanggan

Data minimal: - Kode pelanggan, nama, telepon, alamat, wilayah. - Paket
layanan dan status koneksi. - Tanggal instalasi. - Port ODP yang
digunakan jika sudah terpasang. - Nomor seri ONU dan MAC address
opsional. - Catatan.

Status pelanggan: `active`, `isolated`, `inactive`, `pending`.

Fitur: - Daftar, detail, tambah, ubah, dan perubahan status. - Pencarian
berdasarkan kode, nama, telepon, alamat, ODP, dan wilayah. - Menampilkan
jalur OLT → PON → ODP → port. - Memindahkan pelanggan ke port/ODP
lain. - Mencatat instalasi dan pemutusan koneksi. - Menampilkan riwayat
koneksi.

Data pelanggan yang memiliki riwayat sebaiknya dinonaktifkan atau
menggunakan soft delete agar jejak historis tidak hilang.

### 5.8 Pencarian Terpusat

Pencarian menemukan: - Pelanggan berdasarkan kode, nama, telepon, dan
alamat. - OLT berdasarkan nama, kode, dan alamat. - PON berdasarkan
nomor atau OLT. - ODP berdasarkan nama, kode, alamat, dan wilayah.

Hasil menampilkan identitas pembeda dan tautan ke halaman detail.
Gunakan pencarian server-side dan pagination; jangan memuat seluruh data
ke browser.

### 5.9 Peta Jaringan

Gunakan Leaflet dan OpenStreetMap. - Marker ODP berdasarkan koordinat
GPS. - Informasi ringkas saat marker dipilih. - Tautan ke detail ODP. -
Filter wilayah, OLT, PON, dan status kapasitas. - Tautan membuka lokasi
melalui aplikasi peta perangkat.

ODP tanpa koordinat tetap tersedia dalam daftar tetapi belum memiliki
marker. Koordinat harus divalidasi.

### 5.10 Monitoring Kapasitas ODP

Kapasitas dihitung dari data port dan pelanggan, bukan angka manual yang
tidak diverifikasi.

Metrik: - Total port fisik. - Port occupied oleh pelanggan aktif. - Port
available. - Port reserved. - Port damaged. - Persentase pemakaian.

Rumus: `(jumlah port occupied / total kapasitas) × 100%`

Ambang status awal: - Tersedia: pemakaian kurang dari 70%. - Hampir
penuh: pemakaian 70% sampai kurang dari 100%. - Penuh: tidak ada port
usable yang tersisa. - Overcapacity: pelanggan aktif yang menempati ODP
melebihi kapasitas usable atau terdapat ketidaksesuaian integritas data.

Ambang harus dapat dikonfigurasi. Port reserved dan damaged tidak
dihitung sebagai port tersedia bagi pelanggan baru. Jika seluruh port
usable telah terisi, ODP penuh.

Jika ada pelanggan aktif tanpa port atau port occupied tanpa pelanggan
aktif, tampilkan sebagai anomali data.

### 5.11 Riwayat Koneksi

Catat: - Instalasi pelanggan. - Perpindahan port/ODP. - Perubahan status
koneksi. - Pemutusan dan aktivasi kembali.

Setiap riwayat menyimpan pengguna, waktu, port lama, port baru, jenis
tindakan, dan keterangan. Operasi perpindahan harus menggunakan database
transaction agar status pelanggan dan port konsisten.

### 5.12 Foto dan Catatan ODP

Pengguna berwenang dapat mengunggah foto, memberi caption, menambahkan
catatan kondisi, dan melihat catatan/foto sebelumnya. Validasi tipe,
ukuran, nama file, serta hak akses wajib diterapkan.

### 5.13 Import dan Export Excel

Workbook sumber yang telah diidentifikasi memiliki sheet: - `ALL ODP` -
`PONBAL HSGQ` - `PONBAL HIOSO` - `PONBAL GPON` - `RANCADAKA OLT 1` -
`SARMAJA OLT 2` - `KALIMUKTI` - `PMK G1 PON 1 - 8` - `PMK G1 PON 9-16` -
`PMK G2 PON 1-8` - `PUSAKA G1 PON 1-8` - `PUSAKA G1 PON 9-16` -
`RINCIK` - `HSGQ BONDAN 2` - `ODP FULL` - `ALAMAT`

Nama sheet tidak otomatis berarti seluruh isinya adalah baris pelanggan.
Import harus menyediakan preview dan pemetaan kolom per sheet.

Aturan: - Preview sebelum menyimpan. - Pilih sheet yang diproses. -
Pemetaan kolom. - Validasi data wajib dan koordinat. - Deteksi duplikasi
pelanggan/perangkat. - Catat jumlah berhasil dan gagal. - Simpan batch
dan rincian kesalahan. - Sediakan laporan baris gagal untuk diperbaiki
dan diimpor ulang.

Sheet rekap seperti `ALL ODP`, `ODP FULL`, dan statistik port tidak
boleh diperlakukan sebagai daftar pelanggan biasa. Sheet referensi
seperti `RINCIK` dan `ALAMAT` harus dianalisis sesuai isi kolomnya.

Workbook sumber diketahui memiliki informasi kredensial default ONU pada
sheet `ODP FULL`. Kredensial tersebut tidak boleh diimpor ke tabel
pelanggan atau ditampilkan pada halaman umum. Jika kelak dibutuhkan,
kelola dalam modul terpisah dengan enkripsi dan pembatasan akses ketat.

### 5.14 Log Aktivitas

Catat aktivitas penting seperti login/logout sesuai kebijakan,
pembuatan/perubahan/penonaktifan data, perubahan status port,
perpindahan pelanggan, import, dan perubahan hak akses. Jangan mencatat
password, token, atau kredensial rahasia.

## 6. Kebutuhan PWA dan Mobile

Aplikasi responsif dan dapat dipasang sebagai PWA pada browser/perangkat
yang mendukung.

Fitur: - Web App Manifest. - Ikon minimal 192×192 dan 512×512. - Mode
standalone. - Service Worker. - Halaman fallback offline. -
Pemberitahuan pembaruan aplikasi. - GPS dan kamera hanya setelah
tindakan pengguna dan izin diberikan.

Strategi offline versi awal: - Cache hanya aset statis seperti CSS,
JavaScript, ikon, dan font. - Jangan cache halaman atau respons yang
berisi data pelanggan/informasi jaringan sensitif. - Pencarian live,
perubahan data, perpindahan port, import, dan monitoring dilakukan
ketika online. - Belum ada sinkronisasi perubahan pelanggan offline.

PWA memerlukan secure context. Production harus menggunakan HTTPS dengan
sertifikat TLS valid. Jangan mengandalkan HTTP melalui IP LAN untuk
menguji seluruh kemampuan PWA.

Tampilan smartphone memprioritaskan pencarian pelanggan/ODP, detail
lokasi, informasi port, foto, dan catatan teknisi.

## 7. Arsitektur dan Teknologi

Stack: - Laravel 12. - PHP 8.3. - Blade + Livewire 3. - Tailwind CSS. -
Alpine.js. - MariaDB 11. - Leaflet + OpenStreetMap. - Chart.js bila
diperlukan. - Laravel Excel atau library kompatibel untuk
import/export. - Nginx. - Docker Compose. - Ubuntu Server 24.04 LTS pada
Proxmox VE.

Jangan menambahkan Vue atau Inertia.js.

Arsitektur deployment:

Proxmox VE → Ubuntu Server 24.04 VM → Docker Compose: - Nginx. -
Laravel + PHP-FPM. - MariaDB. - Queue worker bila diperlukan.

Alokasi awal VM: 4 vCPU, RAM 8 GB, disk virtual sekitar 100 GB dari
storage fisik 128 GB. Ini titik awal yang harus disesuaikan dengan
penggunaan aktual dan layanan lain di host.

MariaDB tidak boleh diekspos langsung ke internet. Gunakan persistent
volume, firewall, backup terjadwal, dan secret melalui environment yang
tidak masuk repository.

## 8. Model Data Utama

  Tabel                             Fungsi
  --------------------------------- --------------------
  `users`                           Pengguna dan peran
  `areas`                           Wilayah layanan
  `olts`                            Data OLT
  `pons`                            Data PON
  `odps`                            Data ODP
  `odp_ports`                       Port fisik ODP
  `customers`                       Data pelanggan
  `customer_connection_histories`   Riwayat koneksi
  `odp_capacity_histories`          Snapshot kapasitas
  `odp_notes`                       Catatan ODP
  `odp_photos`                      Foto ODP
  `activity_logs`                   Log aktivitas
  `import_batches`                  Batch import
  `import_errors`                   Kesalahan import

Relasi utama:

`Area → OLT → PON → ODP → ODP Port → Customer`

Area juga dapat berelasi langsung dengan ODP dan pelanggan sesuai
kebutuhan operasional.

Aturan integritas: - Kode pelanggan unik. - Kode OLT/ODP unik sesuai
aturan bisnis yang ditetapkan. - Nomor PON unik dalam OLT. - Nomor port
unik dalam ODP. - Satu port tidak dapat ditempati dua pelanggan aktif. -
Perubahan koneksi dan status port harus atomik. - Data historis tidak
hilang hanya karena pelanggan dinonaktifkan.

## 9. Halaman Aplikasi

1.  Login.
2.  Dashboard.
3.  Pencarian.
4.  Data Wilayah.
5.  Data OLT.
6.  Data PON.
7.  Data ODP.
8.  Data Port ODP.
9.  Data Pelanggan.
10. Peta Jaringan.
11. Monitoring Kapasitas ODP.
12. Riwayat Koneksi.
13. Catatan dan Foto ODP.
14. Import/Export Excel.
15. Log Aktivitas.
16. Manajemen Pengguna.
17. Pengaturan.

Halaman dikembangkan bertahap. Menu yang belum tersedia tidak boleh
menampilkan fungsi palsu atau menyatakan proses berhasil.

## 10. Kebutuhan Non-Fungsional

### Performa

-   Pagination pada daftar data.
-   Index untuk kolom pencarian dan foreign key.
-   Eager loading untuk menghindari N+1 query.
-   Batas ukuran hasil pencarian.
-   Queue untuk pekerjaan berat bila diperlukan.
-   Optimasi aset frontend.
-   Jangan memuat seluruh pelanggan ke browser.

### Keamanan

-   Autentikasi untuk seluruh halaman internal.
-   Authorization di server.
-   CSRF protection dan validasi input.
-   Rate limiting login.
-   HTTPS di production.
-   Secure session cookie.
-   Database tidak diekspos ke internet.
-   Validasi ukuran dan tipe upload.
-   Secret tidak disimpan di source code.
-   Debug mode nonaktif di production.
-   Backup database dan file secara rutin.

### Keandalan data

-   Foreign key dan constraint.
-   Transaction pada operasi pelanggan dan port.
-   Audit trail.
-   Validasi import sebelum penyimpanan.
-   Prosedur backup dan restore yang diuji.

### Kompatibilitas

-   Browser desktop modern.
-   Browser Android modern.
-   Browser iOS yang mendukung fitur PWA terkait.
-   Tampilan responsif pada layar kecil.

### Bahasa dan format

-   Antarmuka Bahasa Indonesia.
-   Format tanggal, waktu, nomor telepon, dan alamat disesuaikan dengan
    operasional Indonesia.
-   Zona waktu aplikasi `Asia/Jakarta`, kecuali operasional menetapkan
    zona waktu lain.

## 11. Tahapan Pengembangan

### Tahap 1 --- Fondasi

Audit proyek Laravel 12, setup database, migration/model inti, relasi
Eloquent, autentikasi/role, layout responsif, dashboard awal, service
kapasitas, PWA dasar, Docker Compose, dokumentasi deployment, dan
automated test dasar.

### Tahap 2 --- CRUD dan pencarian

CRUD wilayah, OLT, PON, ODP, port, pelanggan, pencarian terpusat, detail
jalur koneksi, dan riwayat perpindahan.

### Tahap 3 --- Import data Excel

Analisis workbook, preview, pemetaan kolom, validasi, deteksi duplikasi,
import batch, laporan kesalahan, dan export.

### Tahap 4 --- Monitoring dan fitur lapangan

Dashboard kapasitas, filter ODP penuh/hampir penuh, peta GPS,
foto/catatan ODP, tampilan mobile teknisi, tautan navigasi, dan riwayat
kapasitas.

### Tahap 5 --- Penyempurnaan dan production

Penyempurnaan PWA, notifikasi bila diperlukan, audit keamanan, optimasi
performa, backup/restore, deployment HTTPS production, dan monitoring
layanan.

## 12. Kriteria Penerimaan Produk

1.  Admin dapat mengelola data infrastruktur dan pelanggan sesuai hak
    akses.
2.  Pengguna dapat menemukan pelanggan dan alamat jaringan melalui
    pencarian.
3.  Detail pelanggan menunjukkan OLT, PON, ODP, dan port.
4.  Detail ODP menampilkan kapasitas dan status port yang konsisten.
5.  ODP tampil pada peta jika koordinat tersedia.
6.  Sistem menunjukkan ODP hampir penuh dan penuh.
7.  Perpindahan pelanggan mencatat riwayat dan menjaga konsistensi port.
8.  Import Excel memiliki preview, validasi, dan laporan kesalahan.
9.  Aplikasi dapat digunakan melalui desktop dan smartphone.
10. PWA dapat dipasang melalui HTTPS pada perangkat/browser yang
    mendukung.
11. Informasi pelanggan tidak disimpan dalam cache offline Service
    Worker.
12. Hak akses ditegakkan di backend.
13. Backup dan prosedur restore tersedia serta diuji.

## 13. Asumsi dan Hal yang Perlu Dikonfirmasi

-   Aturan keunikan kode OLT dan ODP.
-   Apakah kapasitas ODP selalu sama dengan jumlah port fisik atau dapat
    memiliki port cadangan.
-   Apakah pelanggan isolated tetap menempati port secara fisik.
-   Definisi operasional port reserved dan damaged.
-   Kolom sumber pelanggan pada setiap sheet Excel.
-   Apakah satu pelanggan dapat memiliki lebih dari satu
    layanan/koneksi.
-   Domain publik atau hostname.
-   Apakah akses internet langsung atau melalui VPN.
-   Kebijakan retensi log, foto, dan backup.

Hal yang belum dikonfirmasi tidak boleh dianggap fakta. Catat sebagai
keputusan yang perlu disepakati.

## 14. Prinsip Pengembangan

1.  Pertahankan proyek Laravel 12 yang sudah ada.
2.  Gunakan Blade + Livewire 3; jangan mencampur Vue/Inertia.
3.  Pisahkan business logic ke service yang sesuai.
4.  Utamakan konsistensi relasi pelanggan dan port.
5.  Jangan menghapus data historis sembarangan.
6.  Jangan mengimpor kredensial default ONU ke data pelanggan.
7.  Jangan menyimpan data pelanggan sensitif di cache offline.
8.  Jangan mengirim perintah konfigurasi ke perangkat jaringan sebagai
    bagian aplikasi ini.
9.  Implementasikan dan uji fitur secara bertahap.
10. Laporkan pekerjaan yang benar-benar selesai dan jangan mengklaim
    fitur berhasil jika belum diuji.
