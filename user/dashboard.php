<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
  header("Location: ../login.php");
  exit;
}

$pid = $_SESSION['user']['patient_id'];

/* PASIEN */
$stmt = $pdo->prepare("SELECT * FROM patients WHERE id=?");
$stmt->execute([$pid]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

/* RECORD */
$stmt = $pdo->prepare("SELECT * FROM records WHERE patient_id=? ORDER BY date ASC");
$stmt->execute([$pid]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* LAST */
$last = end($records);
$sys = $last['sys'] ?? 0;
$dia = $last['dia'] ?? 0;
$date = $last['date'] ?? '-';

/* STATUS */
function status($s, $d)
{
  if ($s < 120 && $d < 80) return "Normal";
  if ($s < 140 && $d < 90) return "Pra-Hipertensi";
  return "Hipertensi";
}
$status = status($sys, $dia);

/* UMUR */
$age = (new DateTime())->diff(new DateTime($patient['dob']))->y;
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <!-- FONT AWESOME -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

</head>

<body class="bg-gray-100">

  <!-- MOBILE BUTTON -->
  <button onclick="toggleSidebar()" class="md:hidden fixed top-4 left-4 z-50 bg-blue-600 text-white p-2 rounded">
    <i class="fa fa-bars"></i>
  </button>

  <!-- SIDEBAR -->
  <aside id="sidebar" class="fixed top-0 left-0 h-full w-64 bg-white shadow p-5 flex flex-col justify-between transform -translate-x-full md:translate-x-0 transition duration-300 z-40">

    <!-- MENU ATAS -->
    <div>
      <h2 class="text-xl font-bold text-blue-600 mb-6">
        SIMKESMAS
      </h2>

      <a href="dashboard.php" class="flex items-center gap-2 p-2 bg-blue-100 text-blue-600 rounded mb-2">
        <i class="fa fa-home"></i> Ringkasan
      </a>

      <a href="history.php" class="flex items-center gap-2 p-2 hover:bg-gray-100 rounded mb-2">
        <i class="fa fa-chart-line"></i> Riwayat
      </a>

      <a href="programs.php" class="flex items-center gap-2 p-2 hover:bg-gray-100 rounded">
        <i class="fa fa-calendar"></i> Program
      </a>
    </div>

    <!-- LOGOUT BAWAH -->
    <div>
      <a href="../logout.php" class="flex items-center gap-2 p-2 text-red-600 hover:bg-red-50 rounded">
        <i class="fa fa-sign-out-alt"></i> Logout
      </a>
    </div>

  </aside>

  <!-- OVERLAY MOBILE -->
  <div id="overlay" onclick="toggleSidebar()" class="hidden fixed inset-0 bg-black opacity-50 z-30 md:hidden"></div>

  <!-- MAIN -->
  <main class="md:ml-64 transition-all">

    <!-- HEADER -->
    <div class="bg-white shadow px-6 py-3 flex justify-between items-center">

      <h1 class="font-semibold text-sm md:text-base">
        <i class="fa fa-hospital"></i> Puskesmas Sehat Sentosa
      </h1>

      <div class="flex items-center gap-3">
        <div class="text-right">
          <div class="text-sm"><?= $patient['name'] ?></div>
          <div class="text-xs text-gray-500">Pasien</div>
        </div>

        <div class="w-8 h-8 bg-blue-500 text-white flex items-center justify-center rounded-full">
          <?= strtoupper($patient['name'][0]) ?>
        </div>
      </div>
    </div>

    <div class="p-4 md:p-6">

      <!-- IDENTITAS -->
      <div class="bg-white p-4 md:p-5 rounded-xl shadow mb-6">
        <h2 class="font-semibold mb-2 flex items-center gap-2">
          <i class="fa fa-id-card"></i> Identitas
        </h2>
        <p>NIK: <?= $patient['nik'] ?></p>
        <p>Umur: <?= $age ?> Tahun</p>
        <p>Alamat: <?= $patient['address'] ?></p>
      </div>

      <!-- STATUS -->
      <div class="bg-white p-5 rounded-xl shadow mb-6 text-center">
        <h2 class="text-gray-500 flex justify-center items-center gap-2">
          <i class="fa fa-heart-pulse"></i> Status Tekanan Darah
        </h2>

        <div class="text-4xl md:text-5xl font-bold mt-2">
          <?= $sys ?>/<?= $dia ?>
        </div>

        <span class="mt-3 inline-block px-4 py-1 rounded-full text-sm
        <?= $status == 'Normal' ? 'bg-green-200 text-green-700' : '' ?>
        <?= $status == 'Pra-Hipertensi' ? 'bg-yellow-200 text-yellow-700' : '' ?>
        <?= $status == 'Hipertensi' ? 'bg-red-200 text-red-700' : '' ?>">
          <?= $status ?>
        </span>

        <p class="text-sm text-gray-500 mt-2">
          <i class="fa fa-calendar"></i> <?= $date ?>
        </p>
      </div>

      <!-- GRAFIK -->
      <div class="bg-white p-4 md:p-5 rounded-xl shadow">
        <h2 class="mb-3 font-semibold flex items-center gap-2">
          <i class="fa fa-chart-line"></i> Grafik Perkembangan
        </h2>

        <div class="relative h-64 md:h-80">
          <canvas id="chart"></canvas>
        </div>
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

    /* CHART */
    const data = <?= json_encode($records) ?>;

    new Chart(document.getElementById('chart'), {
      type: 'line',
      data: {
        labels: data.map(d => d.date),
        datasets: [{
            label: 'Sistolik',
            data: data.map(d => d.sys),
            borderWidth: 2
          },
          {
            label: 'Diastolik',
            data: data.map(d => d.dia),
            borderWidth: 2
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