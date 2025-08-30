<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../index.php");
    exit();
}

// Get student information
$stmt = $pdo->prepare("SELECT s.* FROM students s WHERE s.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$student = $stmt->fetch();

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'register') {
            $ekskul_id = $_POST['ekskul_id'];
            
            // Check if already registered
            $stmt = $pdo->prepare("SELECT * FROM registrations WHERE student_id = ? AND ekskul_id = ?");
            $stmt->execute([$student['id'], $ekskul_id]);
            if (!$stmt->fetch()) {
                $stmt = $pdo->prepare("INSERT INTO registrations (student_id, ekskul_id) VALUES (?, ?)");
                $stmt->execute([$student['id'], $ekskul_id]);
            }
        } elseif ($_POST['action'] === 'withdraw') {
            $registration_id = $_POST['registration_id'];
            $stmt = $pdo->prepare("UPDATE registrations SET status = 'withdraw_requested' WHERE id = ? AND student_id = ?");
            $stmt->execute([$registration_id, $student['id']]);
        }
    }
}

// Get all extracurricular activities
$ekskul_list = $pdo->query("SELECT * FROM extracurricular ORDER BY nama_ekskul")->fetchAll();

// Get student's registrations
$stmt = $pdo->prepare("
    SELECT r.*, e.nama_ekskul, e.jadwal, e.lokasi, e.mentor 
    FROM registrations r 
    JOIN extracurricular e ON r.ekskul_id = e.id 
    WHERE r.student_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$student['id']]);
$registrations = $stmt->fetchAll();

// Get list of registered ekskul IDs for this student
$registered_ekskul_ids = array_map(function($reg) {
    return $reg['ekskul_id'];
}, $registrations);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - Sistem Ekstrakurikuler</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f5f5f5;
            min-height: 100vh;
        }

        .header {
            background: #1a237e;
            color: white;
            padding: 1rem 0;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .navbar {
            background: #283593;
            padding: 1rem 0;
            text-align: center;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            margin: 0 0.5rem;
            border-radius: 4px;
            transition: background 0.3s;
        }

        .navbar a:hover {
            background: rgba(255,255,255,0.1);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .welcome-section {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }

        .welcome-section h2 {
            color: #1a237e;
            margin-bottom: 1rem;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
        }

        .card {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .card-content {
            padding: 1.5rem;
        }

        .card h3 {
            color: #1a237e;
            margin-bottom: 1rem;
        }

        .card p {
            color: #666;
            margin-bottom: 0.5rem;
        }

        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: #1a237e;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            transition: background 0.3s;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .btn:hover {
            background: #283593;
        }

        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-top: 0.5rem;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background: #d4edda;
            color: #155724;
        }

        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .section-title {
            color: #1a237e;
            margin: 2rem 0 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #1a237e;
        }

        /* Add modal styles if not already present */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
        }

        .modal.active {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
        }

        .btn-disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .status-withdraw_requested {
            background: #e2e3e5;
            color: #383d41;
        }

        .withdraw-btn {
            background: #dc3545;
            margin-top: 0.5rem;
        }

        .withdraw-btn:hover {
            background: #c82333;
        }

        /* Animasi Fade-in untuk card, modal, dan badge */
        .card, .modal-content, .welcome-section {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeInUpSiswa 0.8s cubic-bezier(.23,1.01,.32,1) forwards;
        }
        .welcome-section { animation-delay: 0.05s; }
        .card { animation-delay: 0.15s; }
        .modal-content { animation-delay: 0.1s; }
        @keyframes fadeInUpSiswa {
            to {
                opacity: 1;
                transform: none;
            }
        }

        /* Hover dan transisi pada card ekskul */
        .grid .card {
            transition: box-shadow 0.22s, transform 0.18s;
        }
        .grid .card:hover {
            box-shadow: 0 8px 32px rgba(30, 64, 175, 0.13);
            transform: translateY(-4px) scale(1.03);
            z-index: 2;
        }

        /* Transisi badge dan tombol */
        .status-badge, .btn {
            transition: background 0.2s, color 0.2s, box-shadow 0.2s, transform 0.18s;
        }
        .status-badge:hover {
            filter: brightness(1.09);
            transform: scale(1.08);
        }
        .btn:hover {
            box-shadow: 0 2px 8px rgba(30, 64, 175, 0.10);
            transform: translateY(-2px) scale(1.04);
        }

        /* Modal fade-in overlay */
        .modal {
            transition: background 0.3s;
        }
        .modal.active {
            animation: fadeInModalBgSiswa 0.3s;
        }
        @keyframes fadeInModalBgSiswa {
            from { background: rgba(26,35,126,0); }
            to { background: rgba(26,35,126,0.18); }
        }
    </style>
</head>
<body>
    <header class="header">
        <h1>Sistem Ekstrakurikuler</h1>
        <p>SMA Negeri 1 Contoh</p>
    </header>

    <nav class="navbar">
        <a href="#ekskul">Daftar Ekstrakurikuler</a>
        <a href="#pendaftaran">Pendaftaran Saya</a>
        <a href="../logout.php">Logout</a>
    </nav>

    <div class="container">
        <section class="welcome-section">
            <h2>Selamat Datang, <?php echo htmlspecialchars($student['nama_lengkap']); ?>!</h2>
            <p>Kelas: <?php echo htmlspecialchars($student['kelas']); ?></p>
        </section>

        <h2 class="section-title" id="ekskul">Daftar Ekstrakurikuler</h2>
        <div class="grid">
            <?php foreach ($ekskul_list as $ekskul): ?>
            <div class="card">
                <?php if ($ekskul['thumbnail']): ?>
                <img src="../<?php echo htmlspecialchars($ekskul['thumbnail']); ?>" alt="<?php echo htmlspecialchars($ekskul['nama_ekskul']); ?>">
                <?php endif; ?>
                <div class="card-content">
                    <h3><?php echo htmlspecialchars($ekskul['nama_ekskul']); ?></h3>
                    <p><strong>Mentor:</strong> <?php echo htmlspecialchars($ekskul['mentor']); ?></p>
                    <p><strong>Jadwal:</strong> <?php echo htmlspecialchars($ekskul['jadwal']); ?></p>
                    <p><strong>Lokasi:</strong> <?php echo htmlspecialchars($ekskul['lokasi']); ?></p>
                    <p><strong>Kontak:</strong> <?php echo htmlspecialchars($ekskul['nomor_mentor']); ?></p>
                    <form method="POST" style="margin-top: 1rem;" id="register-form-<?php echo $ekskul['id']; ?>">
                        <input type="hidden" name="action" value="register">
                        <input type="hidden" name="ekskul_id" value="<?php echo $ekskul['id']; ?>">
                        <?php if (in_array($ekskul['id'], $registered_ekskul_ids)): ?>
                            <button type="button" class="btn btn-disabled" disabled>Sudah Terdaftar</button>
                        <?php else: ?>
                            <button type="button" class="btn" onclick="confirmRegistration(<?php echo $ekskul['id']; ?>, '<?php echo htmlspecialchars($ekskul['nama_ekskul']); ?>')">Daftar Ekskul</button>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <h2 class="section-title" id="pendaftaran">Pendaftaran Saya</h2>
        <div class="grid">
            <?php foreach ($registrations as $reg): ?>
            <div class="card">
                <div class="card-content">
                    <h3><?php echo htmlspecialchars($reg['nama_ekskul']); ?></h3>
                    <p><strong>Jadwal:</strong> <?php echo htmlspecialchars($reg['jadwal']); ?></p>
                    <p><strong>Lokasi:</strong> <?php echo htmlspecialchars($reg['lokasi']); ?></p>
                    <p><strong>Mentor:</strong> <?php echo htmlspecialchars($reg['mentor']); ?></p>
                    <span class="status-badge status-<?php echo $reg['status']; ?>">
                        Status: <?php echo ucfirst($reg['status']); ?>
                    </span>
                    <?php if ($reg['status'] === 'approved'): ?>
                    <form method="POST" style="margin-top: 1rem;">
                        <input type="hidden" name="action" value="withdraw">
                        <input type="hidden" name="registration_id" value="<?php echo $reg['id']; ?>">
                        <button type="button" class="btn withdraw-btn" onclick="confirmWithdrawal(<?php echo $reg['id']; ?>, '<?php echo htmlspecialchars($reg['nama_ekskul']); ?>')">Undur Diri</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirmation-modal" class="modal">
        <div class="modal-content">
            <h2>Konfirmasi Pendaftaran</h2>
            <p>Apakah Anda yakin ingin mendaftar ke ekskul <span id="ekskul-name"></span>?</p>
            <div style="margin-top: 1rem; text-align: right;">
                <button type="button" class="btn btn-danger" onclick="hideModal('confirmation-modal')">Batal</button>
                <button type="button" class="btn btn-primary" onclick="submitRegistration()">Ya, Daftar</button>
            </div>
        </div>
    </div>

    <!-- Withdrawal Confirmation Modal -->
    <div id="withdrawal-modal" class="modal">
        <div class="modal-content">
            <h2>Konfirmasi Pengunduran Diri</h2>
            <p>Apakah Anda yakin ingin mengundurkan diri dari ekskul <span id="withdraw-ekskul-name"></span>?</p>
            <p style="color: #dc3545; margin-top: 1rem;">Pengunduran diri Anda akan memerlukan persetujuan dari admin.</p>
            <div style="margin-top: 1rem; text-align: right;">
                <button type="button" class="btn btn-danger" onclick="hideModal('withdrawal-modal')">Batal</button>
                <button type="button" class="btn btn-primary" onclick="submitWithdrawal()">Ya, Undur Diri</button>
            </div>
        </div>
    </div>

    <script>
        let currentFormId = null;
        let currentWithdrawalId = null;

        function confirmRegistration(ekskulId, ekskulName) {
            currentFormId = ekskulId;
            document.getElementById('ekskul-name').textContent = ekskulName;
            showModal('confirmation-modal');
        }

        function confirmWithdrawal(registrationId, ekskulName) {
            currentWithdrawalId = registrationId;
            document.getElementById('withdraw-ekskul-name').textContent = ekskulName;
            showModal('withdrawal-modal');
        }

        function submitRegistration() {
            if (currentFormId) {
                document.getElementById('register-form-' + currentFormId).submit();
            }
            hideModal('confirmation-modal');
        }

        function submitWithdrawal() {
            if (currentWithdrawalId) {
                const form = document.querySelector(`form input[name="registration_id"][value="${currentWithdrawalId}"]`).closest('form');
                form.submit();
            }
            hideModal('withdrawal-modal');
        }

        function showModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function hideModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }
    </script>
</body>
</html> 