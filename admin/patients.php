<?php
require '../config.php';
require '../auth.php';

if ($_SESSION['user']['role'] !== 'admin') {
  header("Location: ../login.php");
  exit;
}

// Add Patients
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // CSRF check
  if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die("CSRF tidak valid");
  }

  // ambil & bersihkan input
  $name = trim($_POST['name'] ?? '');
  $nik = trim($_POST['nik'] ?? '');
  $gender = $_POST['gender'] ?? '';
  $dob = $_POST['dob'] ?? '';
  $address = trim($_POST['address'] ?? '');

  $username = trim($_POST['username'] ?? '');
  $passwordInput = $_POST['password'] ?? '';

  // validasi dasar
  if ($name === '' || $nik === '' || $username === '' || $passwordInput === '') {
    die("Data wajib diisi");
  }

  // hash password
  $password = password_hash($passwordInput, PASSWORD_DEFAULT);

  try {
    $pdo->beginTransaction();

    // insert pasien
    $stmt = $pdo->prepare("
      INSERT INTO patients (name, nik, gender, dob, address)
      VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $nik, $gender, $dob, $address]);

    $patient_id = $pdo->lastInsertId();

    // insert user login
    $stmt = $pdo->prepare("
      INSERT INTO users (username, password, role, patient_id)
      VALUES (?, ?, 'user', ?)
    ");
    $stmt->execute([$username, $password, $patient_id]);

    $pdo->commit();

    setFlash('success', 'Pasien berhasil ditambahkan');
    header("Location: patients.php");
    exit;
  } catch (Exception $e) {
    $pdo->rollBack();
    echo "Gagal: " . $e->getMessage();
  }
}
//Input Tensi
if (isset($_POST['submit_tensi'])) {

  if ($_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    die("CSRF tidak valid");
  }

  $patient_id = $_POST['patient_id'];
  $sys = $_POST['sys'];
  $dia = $_POST['dia'];
  $date = $_POST['date'];

  $stmt = $pdo->prepare("INSERT INTO records (patient_id, sys, dia, date) VALUES (?, ?, ?, ?)");
  $stmt->execute([$patient_id, $sys, $dia, $date]);

  setFlash('success', 'Data tensi berhasil disimpan');
  header("Location: patients.php");
  exit;
}

// search
$search = $_GET['search'] ?? '';

$query = "
SELECT p.*, 
(
    SELECT sys FROM records r 
    WHERE r.patient_id = p.id 
    ORDER BY date DESC LIMIT 1
) as last_sys,
(
    SELECT dia FROM records r 
    WHERE r.patient_id = p.id 
    ORDER BY date DESC LIMIT 1
) as last_dia
FROM patients p
WHERE p.name LIKE :search OR p.nik LIKE :search
";

$stmt = $pdo->prepare($query);
$stmt->execute(['search' => "%$search%"]);
$patients = $stmt->fetchAll();

// fungsi umur
function getAge($dob)
{
  return date('Y') - date('Y', strtotime($dob));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Data Pasien</title>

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

      <a href="../admin/dashboard.php" class="flex items-center gap-2 p-2 hover:bg-gray-100 rounded mb-2">
        <i class="fa fa-home"></i> Dashboard
      </a>

      <a href="patients.php" class="flex items-center gap-2 p-2 bg-blue-100 text-blue-600 rounded mb-2">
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
        <i class="fa fa-users"></i> Manajemen Data Pasien
      </h1>

      <button onclick="openModal()" class="bg-blue-600 text-white px-3 py-1 rounded text-sm md:text-base">
        <i class="fa fa-plus"></i> Tambah
      </button>
    </div>

    <div class="p-4 md:p-6">

      <!-- SEARCH -->
      <form method="GET" class="mb-4">
        <div class="flex items-center bg-white rounded shadow p-2">
          <i class="fa fa-search text-gray-400 mx-2"></i>
          <input type="text" name="search" value="<?= $search ?>"
            placeholder="Cari nama atau NIK..."
            class="w-full outline-none">
        </div>
      </form>

      <?php if ($msg = getFlash('success')): ?>
        <div id="alert-success" class="bg-green-100 text-green-700 p-3 rounded mb-4">
          <?= $msg ?>
        </div>
      <?php endif; ?>

      <!-- TABLE -->
      <div class="bg-white rounded shadow overflow-x-auto">

        <table class="min-w-full text-sm md:text-base">

          <thead class="text-gray-500 border-b">
            <tr class="text-left">
              <th class="p-3">Nama</th>
              <th class="p-3">NIK</th>
              <th class="p-3">Umur/JK</th>
              <th class="p-3">Status</th>
              <th class="p-3">Aksi</th>
            </tr>
          </thead>

          <tbody>
            <?php foreach ($patients as $p):
              $age = getAge($p['dob']);
              $status = '-';
              $color = 'gray';

              if ($p['last_sys']) {
                if ($p['last_sys'] >= 140 || $p['last_dia'] >= 90) {
                  $status = 'Hipertensi';
                  $color = 'red';
                } elseif ($p['last_sys'] >= 120) {
                  $status = 'Pra-Hipertensi';
                  $color = 'yellow';
                } else {
                  $status = 'Normal';
                  $color = 'green';
                }
              }
            ?>
              <tr class="border-b hover:bg-gray-50">

                <td class="p-3 font-semibold"><?= $p['name'] ?></td>
                <td class="p-3"><?= $p['nik'] ?></td>
                <td class="p-3"><?= $age ?> Th / <?= $p['gender'] ?></td>

                <td class="p-3">
                  <span class="px-2 py-1 rounded text-xs md:text-sm bg-<?= $color ?>-100 text-<?= $color ?>-600">
                    <?= $status ?>
                  </span>
                </td>

                <td class="p-3">
                  <button onclick="openTensiModal(<?= $p['id'] ?>, '<?= $p['name'] ?>')"
                    class="bg-blue-600 text-white px-3 py-1 rounded text-xs md:text-sm">
                    <i class="fa fa-heart-pulse"></i> Tensi
                  </button>
                </td>

              </tr>
            <?php endforeach; ?>
          </tbody>

        </table>
      </div>

    </div>
  </div>
</main>


  <!-- Modal Tambah Pasien -->
  <div id="modal-add-patient" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50 overflow-y-auto">

    <div class="sticky top-0 bg-white w-full max-w-lg rounded-xl shadow-lg p-6 relative max-h-[90vh] overflow-y-auto">

      <h2 class="text-xl font-bold mb-4">Tambah Pasien</h2>

      <form method="POST" action="patients.php" class="space-y-4">

        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

        <div>
          <label class="block text-sm">Nama</label>
          <input type="text" name="name" class="w-full border p-2 rounded" required>
        </div>

        <div>
          <label class="block text-sm">NIK</label>
          <input type="text" name="nik" class="w-full border p-2 rounded" required>
        </div>

        <div>
          <label class="block text-sm">Jenis Kelamin</label>
          <select name="gender" class="w-full border p-2 rounded">
            <option value="L">Laki-laki</option>
            <option value="P">Perempuan</option>
          </select>
        </div>

        <div>
          <label class="block text-sm">Tanggal Lahir</label>
          <input type="date" name="dob" class="w-full border p-2 rounded">
        </div>

        <div>
          <label class="block text-sm">Alamat</label>
          <textarea name="address" class="w-full border p-2 rounded"></textarea>
        </div>

        <hr>

        <h3 class="font-semibold">Akun Login</h3>

        <div>
          <label class="block text-sm">Username</label>
          <input type="text" name="username" class="w-full border p-2 rounded" required>
        </div>

        <div>
          <label class="block text-sm">Password</label>
          <input type="password" name="password" class="w-full border p-2 rounded" required>
        </div>

        <div class="flex justify-end gap-2 pt-4">
          <button type="button" onclick="closeModal()" class="px-4 py-2 bg-gray-300 rounded">Batal</button>
          <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Simpan</button>
        </div>

      </form>

    </div>
  </div>

  <!-- Modal Input Tensi -->
  <div id="modal-tensi" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50 overflow-y-auto">

    <div class="bg-white w-full max-w-lg rounded-xl p-6 relative max-h-[90vh] overflow-y-auto">

      <!-- Header -->
      <div class="flex justify-between items-center mb-4">
        <h2 class="text-lg font-bold">Input Hasil Skrining Tensi</h2>
        <button onclick="closeTensiModal()">✕</button>
      </div>

      <!-- Info pasien -->
      <div class="bg-gray-100 p-4 rounded mb-4">
        <p class="text-sm">Pasien</p>
        <h3 id="tensi-patient-name" class="font-semibold text-lg"></h3>
      </div>

      <!-- Form -->
      <form method="POST" action="patients.php" class="space-y-4">

        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="patient_id" id="tensi-patient-id">

        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="text-sm">Sistolik (mmHg)</label>
            <input type="number" name="sys" class="w-full border p-2 rounded" placeholder="Contoh: 120" required>
          </div>

          <div>
            <label class="text-sm">Diastolik (mmHg)</label>
            <input type="number" name="dia" class="w-full border p-2 rounded" placeholder="Contoh: 80" required>
          </div>
        </div>

        <div>
          <label class="text-sm">Tanggal Pemeriksaan</label>
          <input type="date" name="date" class="w-full border p-2 rounded" required>
        </div>

        <button type="submit" name="submit_tensi"
          class="w-full bg-blue-600 text-white py-2 rounded">
          Simpan Hasil
        </button>

      </form>

    </div>
  </div>

  <script>
    function openModal() {
      document.getElementById('modal-add-patient').classList.remove('hidden');
      document.body.classList.add('overflow-hidden');
    }

    function closeModal() {
      document.getElementById('modal-add-patient').classList.add('hidden');
      document.body.classList.remove('overflow-hidden');
    }

    function openTensiModal(id, name) {
      document.getElementById('modal-tensi').classList.remove('hidden');
      document.getElementById('modal-tensi').classList.add('flex');

      document.getElementById('tensi-patient-id').value = id;
      document.getElementById('tensi-patient-name').innerText = name;

      document.body.classList.add('overflow-hidden');
    }

    function closeTensiModal() {
      document.getElementById('modal-tensi').classList.add('hidden');
      document.getElementById('modal-tensi').classList.remove('flex');

      document.body.classList.remove('overflow-hidden');
    }
  </script>

  <script>
    setTimeout(() => {
      const alert = document.getElementById('alert-success');
      if (alert) {
        alert.style.display = 'none';
      }
    }, 3000);
  </script>
</body>

</html>