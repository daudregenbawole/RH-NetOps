# RH-NetOps

Aplikasi berbasis **Laravel** dan **MySQL** untuk mendukung operasional TI dan jaringan (*IT & Network Operations*), mencakup pengelolaan inventaris perangkat jaringan, alokasi IP, serta manajemen tiket insiden berbasis *Service Level Agreement* (SLA) dan pelacakan akar masalah.

---

## Ringkasan Proyek

RH-NetOps dirancang untuk membantu pencatatan operasional infrastruktur jaringan dan penanganan gangguan secara lebih terstruktur—mulai dari pendataan perangkat dan alamat IP hingga pemantauan status tiket, waktu respons/penyelesaian (SLA), serta dokumentasi penyelesaian insiden.

---

## Fitur Utama

* **Manajemen Inventaris Perangkat Jaringan:** Pencatatan perangkat (seperti *router*, *switch*, *access point*, perangkat nirkabel/radio, atau perangkat pendukung jaringan lainnya), lokasi, dan status operasional.
* **Manajemen Alokasi IP:** Pelacakan penggunaan alamat IP dan pemetaan relasi dengan perangkat atau segmen jaringan.
* **Ticketing & Pelacakan SLA:** Pencatatan tiket insiden/gangguan, prioritas, penanggung jawab, pemantauan target SLA, dan riwayat penanganan.
* **Root Cause & Riwayat Insiden:** Dokumentasi penyebab gangguan dan langkah perbaikan agar mudah ditelusuri kembali.

---

## Tech Stack

* **Backend & Framework:** PHP, Laravel
* **Database:** MySQL
* **Frontend / UI:** Blade / CSS / JavaScript *(sesuaikan jika memakai Tailwind, Bootstrap, atau komponen lainnya)*

---

## Instalasi Lokal (Development)

1. **Clone repositori**
   ```bash
   git clone [https://github.com/daudregenbawole/RH-NetOps.git](https://github.com/daudregenbawole/RH-NetOps.git)
   cd RH-NetOps