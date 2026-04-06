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

$programs = $pdo->query("SELECT * FROM programs")->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
SELECT programs.* FROM participations
JOIN programs ON programs.id=participations.program_id
WHERE patient_id=?
");
$stmt->execute([$pid]);
$joined = $stmt->fetchAll(PDO::FETCH_ASSOC);

$joined_ids = array_column($joined, 'id');

if (isset($_POST['program_id'])) {
  $id = $_POST['program_id'];

  if (!in_array($id, $joined_ids)) {
    $pdo->prepare("INSERT INTO participations(program_id,patient_id) VALUES(?,?)")
      ->execute([$id, $pid]);
  }

  header("Location: programs.php");
  exit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Program</title>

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

    <div>
      <h2 class="text-xl font-bold text-blue-600 mb-6">
        SIMKESMAS
      </h2>

      <a href="dashboard.php" class="flex items-center gap-2 p-2 hover:bg-gray-100 rounded mb-2">
        <i class="fa fa-home"></i> Ringkasan
      </a>

      <a href="history.php" class="flex items-center gap-2 p-2 hover:bg-gray-100 rounded mb-2">
        <i class="fa fa-chart-line"></i> Riwayat
      </a>

      <a href="programs.php" class="flex items-center gap-2 p-2 bg-blue-100 text-blue-600 rounded">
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

      <!-- LIST PROGRAM -->
      <div class="bg-white p-4 md:p-5 rounded-xl shadow mb-6">
        <h2 class="font-semibold mb-4 flex items-center gap-2">
          <i class="fa fa-list"></i> Daftar Program
        </h2>

        <?php foreach ($programs as $p): ?>
          <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 border-b py-3">

            <div>
              <div class="font-semibold"><?= $p['name'] ?></div>
              <div class="text-sm text-gray-500">
                <i class="fa fa-calendar"></i> <?= $p['date'] ?> |
                <i class="fa fa-clock"></i> <?= $p['schedule'] ?>
              </div>
            </div>

            <form method="POST">
              <input type="hidden" name="program_id" value="<?= $p['id'] ?>">

              <button class="px-4 py-1 rounded text-sm
              <?= in_array($p['id'], $joined_ids) ? 'bg-gray-300 text-gray-600' : 'bg-blue-500 text-white hover:bg-blue-600' ?>">

                <i class="fa <?= in_array($p['id'], $joined_ids) ? 'fa-check' : 'fa-plus' ?>"></i>
                <?= in_array($p['id'], $joined_ids) ? ' Terdaftar' : ' Daftar' ?>
              </button>
            </form>

          </div>
        <?php endforeach; ?>
      </div>

      <!-- PROGRAM SAYA -->
      <div class="bg-white p-4 md:p-5 rounded-xl shadow">
        <h2 class="font-semibold mb-4 flex items-center gap-2">
          <i class="fa fa-user-check"></i> Program Saya
        </h2>

        <div class="overflow-x-auto">
          <table class="min-w-full text-sm md:text-base">

            <thead class="border-b text-gray-500">
              <tr class="text-left">
                <th class="py-2 px-2">Program</th>
                <th class="py-2 px-2">Tanggal</th>
                <th class="py-2 px-2">Status</th>
              </tr>
            </thead>

            <tbody>
              <?php foreach ($joined as $j): ?>
                <tr class="border-b hover:bg-gray-50">
                  <td class="py-2 px-2"><?= $j['name'] ?></td>
                  <td class="py-2 px-2"><?= $j['date'] ?></td>
                  <td class="py-2 px-2">
                    <span class="bg-green-200 text-green-700 px-3 py-1 rounded-full text-xs md:text-sm">
                      Terdaftar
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