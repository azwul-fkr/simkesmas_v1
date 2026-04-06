<?php
require '../config.php';
require '../auth.php';

if ($_SESSION['user']['role'] !== 'admin') {
  header("Location: ../login.php");
  exit;
}

// Statistik
$totalPatients = $pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();

$hyper = $pdo->query("
    SELECT COUNT(*) FROM records 
    WHERE sys >= 140 OR dia >= 90
")->fetchColumn();

$programs = $pdo->query("SELECT COUNT(*) FROM programs")->fetchColumn();

// Pemeriksaan terbaru
$latest = $pdo->query("
    SELECT p.name, r.sys, r.dia, r.date
    FROM records r
    JOIN patients p ON r.patient_id = p.id
    ORDER BY r.date DESC
    LIMIT 5
")->fetchAll();

// Data grafik (rata-rata per tanggal)
$chartData = $pdo->query("
    SELECT date, 
    AVG(sys) as avg_sys, 
    AVG(dia) as avg_dia
    FROM records
    GROUP BY date
    ORDER BY date ASC
")->fetchAll();


?>
<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard Admin</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <!-- FONT AWESOME -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>

<body class="bg-gray-100">

  <!-- BUTTON MOBILE -->
  <button onclick="toggleSidebar()" class="md:hidden fixed top-4 left-4 z-50 bg-blue-600 text-white p-2 rounded">
    <i class="fa fa-bars"></i>
  </button>

  <!-- SIDEBAR -->
  <aside id="sidebar" class="fixed top-0 left-0 h-full w-64 bg-white shadow p-5 flex flex-col justify-between transform -translate-x-full md:translate-x-0 transition duration-300 z-40">

    <div>
      <h2 class="text-xl font-bold text-blue-600 mb-6">
        SIMKESMAS
      </h2>

      <a href="#" class="flex items-center gap-2 p-2 bg-blue-100 text-blue-600 rounded mb-2">
        <i class="fa fa-home"></i> Dashboard
      </a>

      <a href="patients.php" class="flex items-center gap-2 p-2 hover:bg-gray-100 rounded mb-2">
        <i class="fa fa-users"></i> Data Pasien
      </a>

      <a href="programs.php" class="flex items-center gap-2 p-2 hover:bg-gray-100 rounded">
        <i class="fa fa-calendar"></i> Program
      </a>
    </div>

    <div>
      <a href="../logout.php" class="flex items-center gap-2 p-2 text-red-600 hover:bg-red-50 rounded">
        <i class="fa fa-sign-out-alt"></i> Logout
      </a>
    </div>

  </aside>

  <!-- OVERLAY -->
  <div id="overlay" onclick="toggleSidebar()" class="hidden fixed inset-0 bg-black opacity-50 z-30 md:hidden"></div>

  <!-- MAIN -->
  <main class="md:ml-64">

    <!-- HEADER -->
    <div class="bg-white shadow px-6 py-3 flex justify-between items-center">
      <h1 class="font-semibold text-sm md:text-base">
        <i class="fa fa-hospital"></i> Dashboard Admin
      </h1>

      <div class="flex items-center gap-3">
        <div class="text-right">
          <div class="text-sm"><?= $_SESSION['user']['username'] ?></div>
          <div class="text-xs text-gray-500">Admin</div>
        </div>

        <div class="w-8 h-8 bg-blue-500 text-white flex items-center justify-center rounded-full">
          <?= strtoupper($_SESSION['user']['username'][0]) ?>
        </div>
      </div>
    </div>

    <div class="p-4 md:p-6">

      <!-- STAT -->
      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 md:gap-6 mb-6">

        <div class="bg-white p-4 md:p-5 rounded shadow border-l-4 border-blue-500">
          <p class="text-gray-500 text-sm">Total Warga</p>
          <h2 class="text-2xl md:text-3xl font-bold"><?= $totalPatients ?></h2>
        </div>

        <div class="bg-white p-4 md:p-5 rounded shadow border-l-4 border-red-500">
          <p class="text-gray-500 text-sm">Hipertensi</p>
          <h2 class="text-2xl md:text-3xl font-bold"><?= $hyper ?></h2>
        </div>

        <div class="bg-white p-4 md:p-5 rounded shadow border-l-4 border-green-500">
          <p class="text-gray-500 text-sm">Program</p>
          <h2 class="text-2xl md:text-3xl font-bold"><?= $programs ?></h2>
        </div>

      </div>

      <!-- CHART -->
      <div class="bg-white p-4 md:p-5 rounded shadow mb-6">
        <h3 class="mb-4 font-semibold flex items-center gap-2">
          <i class="fa fa-chart-line"></i> Trend Tekanan Darah
        </h3>

        <div class="relative h-64 md:h-80">
          <canvas id="chart"></canvas>
        </div>
      </div>

      <!-- LATEST -->
      <div class="bg-white p-4 md:p-5 rounded shadow">
        <h3 class="mb-4 font-semibold flex items-center gap-2">
          <i class="fa fa-clock"></i> Pemeriksaan Terbaru
        </h3>

        <?php foreach ($latest as $l):
          $status = 'Normal';
          $color = 'green';

          if ($l['sys'] >= 140 || $l['dia'] >= 90) {
            $status = 'Hipertensi';
            $color = 'red';
          } elseif ($l['sys'] >= 120) {
            $status = 'Pra-Hipertensi';
            $color = 'yellow';
          }
        ?>
          <div class="flex flex-col md:flex-row md:justify-between md:items-center gap-2 border-b py-3">

            <div>
              <p class="font-semibold"><?= $l['name'] ?></p>
              <p class="text-xs md:text-sm text-gray-500"><?= $l['date'] ?></p>
            </div>

            <div class="md:text-right">
              <p class="font-bold"><?= $l['sys'] ?>/<?= $l['dia'] ?></p>
              <span class="text-xs md:text-sm px-2 py-1 rounded bg-<?= $color ?>-100 text-<?= $color ?>-600">
                <?= $status ?>
              </span>
            </div>

          </div>
        <?php endforeach; ?>

      </div>

    </div>
  </main>

  <script>
    function toggleSidebar() {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('overlay');

      sidebar.classList.toggle('-translate-x-full');
      overlay.classList.toggle('hidden');
    }

    const ctx = document.getElementById('chart');

    const labels = <?= json_encode(array_column($chartData, 'date')) ?>;
    const sys = <?= json_encode(array_column($chartData, 'avg_sys')) ?>;
    const dia = <?= json_encode(array_column($chartData, 'avg_dia')) ?>;

    new Chart(ctx, {
      type: 'line',
      data: {
        labels: labels,
        datasets: [{
            label: 'Sistolik',
            data: sys,
            borderWidth: 2,
            tension: 0.4
          },
          {
            label: 'Diastolik',
            data: dia,
            borderWidth: 2,
            tension: 0.4
          }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false
      }
    });
  </script>

</body>

</html>