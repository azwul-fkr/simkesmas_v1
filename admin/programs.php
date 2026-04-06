<?php
require '../config.php';

// HANDLE TAMBAH PROGRAM
if (isset($_POST['submit_program'])) {

  if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die("CSRF tidak valid");
  }

  $stmt = $pdo->prepare("INSERT INTO programs (name, date, schedule) VALUES (?, ?, ?)");
  $stmt->execute([
    $_POST['name'],
    $_POST['date'],
    $_POST['schedule']
  ]);

  $_SESSION['success'] = "Program berhasil ditambahkan";
  header("Location: programs.php");
  exit;
}

// FETCH PROGRAM
$stmt = $pdo->query("
  SELECT p.*, COUNT(pt.id) as total_peserta
  FROM programs p
  LEFT JOIN participations pt ON pt.program_id = p.id
  GROUP BY p.id
  ORDER BY p.date DESC
");
$programs = $stmt->fetchAll();

// FETCH DETAIL (JIKA ADA)
$detailProgram = null;
$detailPeserta = [];

if (isset($_GET['detail'])) {
  $id = $_GET['detail'];

  $stmt = $pdo->prepare("SELECT * FROM programs WHERE id=?");
  $stmt->execute([$id]);
  $detailProgram = $stmt->fetch();

  $stmt = $pdo->prepare("
    SELECT patients.name 
    FROM participations 
    JOIN patients ON patients.id = participations.patient_id
    WHERE program_id = ?
  ");
  $stmt->execute([$id]);
  $detailPeserta = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Program Kesehatan</title>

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
        <i class="fa fa-home"></i> Dashboard
      </a>

      <a href="patients.php" class="flex items-center gap-2 p-2 hover:bg-gray-100 rounded mb-2">
        <i class="fa fa-users"></i> Data Pasien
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
        <i class="fa fa-calendar"></i> Program Kesehatan
      </h1>

      <button onclick="openModal()" class="bg-blue-600 text-white px-3 py-1 rounded text-sm md:text-base">
        <i class="fa fa-plus"></i> Tambah
      </button>
    </div>

    <div class="p-4 md:p-6">

      <!-- NOTIF -->
      <?php if (isset($_SESSION['success'])): ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4">
          <?= $_SESSION['success'];
          unset($_SESSION['success']); ?>
        </div>
      <?php endif; ?>

      <!-- TABLE -->
      <div class="bg-white rounded-xl shadow overflow-x-auto">

        <table class="min-w-full text-sm md:text-base">

          <thead>
            <tr class="border-b text-gray-500 text-left">
              <th class="p-3">Program</th>
              <th class="p-3">Tanggal</th>
              <th class="p-3">Jadwal</th>
              <th class="p-3">Peserta</th>
              <th class="p-3">Aksi</th>
            </tr>
          </thead>

          <tbody>
            <?php foreach ($programs as $p): ?>
              <tr class="border-b hover:bg-gray-50">

                <td class="p-3 font-semibold"><?= $p['name'] ?></td>
                <td class="p-3"><?= $p['date'] ?></td>
                <td class="p-3"><?= $p['schedule'] ?></td>
                <td class="p-3">
                  <span class="bg-blue-100 text-blue-600 px-2 py-1 rounded text-xs md:text-sm">
                    <?= $p['total_peserta'] ?> Peserta
                  </span>
                </td>

                <td class="p-3">
                  <a href="?detail=<?= $p['id'] ?>"
                    class="border px-3 py-1 rounded text-sm hover:bg-gray-100">
                    <i class="fa fa-eye"></i> Detail
                  </a>
                </td>

              </tr>
            <?php endforeach; ?>
          </tbody>

        </table>
      </div>

    </div>
  </main>

  <!-- MODAL TAMBAH -->
  <div id="modal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">

    <div class="bg-white p-6 rounded-xl w-full max-w-md">

      <h2 class="font-bold mb-4 flex items-center gap-2">
        <i class="fa fa-plus"></i> Buat Program
      </h2>

      <form method="POST">

        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <input type="text" name="name" placeholder="Nama Program"
          class="w-full border p-2 mb-3 rounded" required>

        <input type="date" name="date"
          class="w-full border p-2 mb-3 rounded" required>

        <input type="text" name="schedule" placeholder="07:00 WIB"
          class="w-full border p-2 mb-3 rounded" required>

        <div class="flex justify-end gap-2">
          <button type="button" onclick="closeModal()" class="bg-gray-300 px-3 py-2 rounded">Batal</button>
          <button type="submit" name="submit_program" class="bg-blue-600 text-white px-3 py-2 rounded">Simpan</button>
        </div>

      </form>
    </div>
  </div>

  <!-- MODAL DETAIL -->
  <?php if ($detailProgram): ?>
    <div class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">

      <div class="bg-white p-6 rounded-xl w-full max-w-lg">

        <div class="flex justify-between mb-4">
          <h2 class="font-bold flex items-center gap-2">
            <i class="fa fa-eye"></i> Detail Program
          </h2>
          <a href="programs.php">✕</a>
        </div>

        <h3 class="font-semibold text-lg"><?= $detailProgram['name'] ?></h3>
        <p class="text-sm">Tanggal: <?= $detailProgram['date'] ?></p>
        <p class="text-sm mb-4">Jadwal: <?= $detailProgram['schedule'] ?></p>

        <h4 class="font-semibold mb-2">Peserta</h4>

        <?php if (count($detailPeserta) > 0): ?>
          <ul class="list-disc pl-5">
            <?php foreach ($detailPeserta as $p): ?>
              <li><?= $p['name'] ?></li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="text-gray-500">Belum ada peserta</p>
        <?php endif; ?>

      </div>
    </div>
  <?php endif; ?>

  <script>
    function toggleSidebar() {
      const sidebar = document.getElementById('sidebar');
      const overlay = document.getElementById('overlay');

      sidebar.classList.toggle('-translate-x-full');
      overlay.classList.toggle('hidden');
    }

    function openModal() {
      document.getElementById('modal').classList.remove('hidden');
      document.getElementById('modal').classList.add('flex');
    }

    function closeModal() {
      document.getElementById('modal').classList.add('hidden');
    }
  </script>

</body>

</html>