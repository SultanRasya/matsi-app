<?php $title = "Matsi App - Beranda"; include 'includes/header.php'; ?>

<div class="card">
  <h2>Selamat datang 👋</h2>
  <p class="muted desc-text">Aplikasi bantu untuk mata kuliah Matematika/Riset Operasi (Program Linear). Pilih salah satu metode di bawah untuk mulai menghitung.</p>
</div>

<div class="nav-cards">
  <a class="card" href="simpleks.php">
    <h2>🧮 Metode Simpleks</h2>
    <p class="muted desc-text">Selesaikan program linear dengan tabel simpleks (metode Big-M). Mendukung jumlah variabel &amp; kendala bebas, jenis kendala &le;, &ge;, =, serta tujuan maksimum/minimum. Menampilkan tabel setiap iterasi sampai optimal.</p>
    <span class="btn">Buka &rarr;</span>
  </a>
  <a class="card" href="grafik.php">
    <h2>📈 Metode Grafik</h2>
    <p class="muted desc-text">Selesaikan program linear 2 variabel secara grafis. Menampilkan tabel titik-titik pojok (iterasi), grafik daerah feasible, dan solusi optimal.</p>
    <span class="btn">Buka &rarr;</span>
  </a>
</div>

<?php include 'includes/footer.php'; ?>
