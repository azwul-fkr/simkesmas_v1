<?php
session_start();
require '../config.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
  header("Location: ../login.php");
  exit;
}

$pid = $_SESSION['user']['patient_id'];

$stmt = $pdo->prepare("SELECT * FROM patients WHERE id=?");
$stmt->execute([$pid]);
$patient = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM records WHERE patient_id=? ORDER BY date DESC");
$stmt->execute([$pid]);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

function status($s, $d)
{
  if ($s < 120 && $d < 80) return "Normal";
  if ($s < 140 && $d < 90) return "Pra-Hipertensi";
  return "Hipertensi";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Riwayat</title>

  <script src="https://cdn.tailwindcss.com"></script>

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

    <!-- MENU -->
    <div>
      <h2 class="text-xl font-bold text-blue-600 mb-6">
         SIMKESMAS
      </h2>

      <a href="dashboard.php" class="flex items-center gap-2 p-2 hover:bg-gray-100 rounded mb-2">
        <i class="fa fa-home"></i> Ringkasan
      </a>

      <a href="history.php" class="flex items-center gap-2 p-2 bg-blue-100 text-blue-600 rounded mb-2">
        <i class="fa fa-chart-line"></i> Riwayat
      </a>

      <a href="programs.php" class="flex items-center gap-2 p-2 hover:bg-gray-100 rounded">
        <i class="fa fa-calendar"></i> Program
      </a>
    </div>

    <!-- LOGOUT -->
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

      <div class="bg-white p-4 md:p-5 rounded-xl shadow">

        <h2 class="text-lg md:text-xl font-bold mb-4 flex items-center gap-2">
          <i class="fa fa-chart-line"></i> Riwayat Pemeriksaan
        </h2>

        <!-- TABLE WRAPPER -->
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm md:text-base">

            <thead class="border-b text-gray-500">
              <tr class="text-left">
                <th class="py-2 px-2">Tanggal</th>
                <th class="py-2 px-2">Sistolik</th>
                <th class="py-2 px-2">Diastolik</th>
                <th class="py-2 px-2">Kategori</th>
              </tr>
            </thead>

            <tbody>
              <?php foreach ($data as $d): $s = status($d['sys'], $d['dia']); ?>
                <tr class="border-b hover:bg-gray-50">
                  <td class="py-2 px-2"><?= $d['date'] ?></td>
                  <td class="py-2 px-2"><?= $d['sys'] ?></td>
                  <td class="py-2 px-2"><?= $d['dia'] ?></td>
                  <td class="py-2 px-2">
                    <span class="px-3 py-1 rounded-full text-xs md:text-sm
                    <?= $s == 'Normal' ? 'bg-green-200 text-green-700' : '' ?>
                    <?= $s == 'Pra-Hipertensi' ? 'bg-yellow-200 text-yellow-700' : '' ?>
                    <?= $s == 'Hipertensi' ? 'bg-red-200 text-red-700' : '' ?>">
                      <?= $s ?>
                    </span>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>

          </table>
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
  </script>

</body>

</html>