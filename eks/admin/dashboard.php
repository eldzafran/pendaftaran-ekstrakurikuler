<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_ekskul':
                $nama_ekskul = $_POST['nama_ekskul'];
                $deskripsi = $_POST['deskripsi'];
                $mentor = $_POST['mentor'];
                $nomor_mentor = $_POST['nomor_mentor'];
                $jadwal = $_POST['jadwal'];
                $lokasi = $_POST['lokasi'];
                
                // Handle thumbnail upload
                $thumbnail = '';
                if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === 0) {
                    $upload_dir = '../uploads/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    $file_extension = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
                    $thumbnail = 'uploads/' . uniqid() . '.' . $file_extension;
                    move_uploaded_file($_FILES['thumbnail']['tmp_name'], '../' . $thumbnail);
                }

                $stmt = $pdo->prepare("INSERT INTO extracurricular (nama_ekskul, deskripsi, thumbnail, mentor, nomor_mentor, jadwal, lokasi) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$nama_ekskul, $deskripsi, $thumbnail, $mentor, $nomor_mentor, $jadwal, $lokasi]);
                break;

            case 'edit_ekskul':
                $id = $_POST['id'];
                $nama_ekskul = $_POST['nama_ekskul'];
                $deskripsi = $_POST['deskripsi'];
                $mentor = $_POST['mentor'];
                $nomor_mentor = $_POST['nomor_mentor'];
                $jadwal = $_POST['jadwal'];
                $lokasi = $_POST['lokasi'];
                
                // Handle thumbnail upload
                $thumbnail = $_POST['current_thumbnail'];
                if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === 0) {
                    $upload_dir = '../uploads/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    $file_extension = pathinfo($_FILES['thumbnail']['name'], PATHINFO_EXTENSION);
                    $thumbnail = 'uploads/' . uniqid() . '.' . $file_extension;
                    move_uploaded_file($_FILES['thumbnail']['tmp_name'], '../' . $thumbnail);
                }

                $stmt = $pdo->prepare("UPDATE extracurricular SET nama_ekskul = ?, deskripsi = ?, thumbnail = ?, mentor = ?, nomor_mentor = ?, jadwal = ?, lokasi = ? WHERE id = ?");
                $stmt->execute([$nama_ekskul, $deskripsi, $thumbnail, $mentor, $nomor_mentor, $jadwal, $lokasi, $id]);
                break;

            case 'delete_ekskul':
                $id = $_POST['id'];
                $stmt = $pdo->prepare("DELETE FROM extracurricular WHERE id = ?");
                $stmt->execute([$id]);
                break;

            case 'update_status':
                $registration_id = $_POST['registration_id'];
                $status = $_POST['status'];
                $stmt = $pdo->prepare("UPDATE registrations SET status = ? WHERE id = ?");
                $stmt->execute([$status, $registration_id]);
                break;
        }
    }
}

// Fetch data for display
$ekskul_list = $pdo->query("
    SELECT e.*, 
           COUNT(r.id) as total_peserta,
           SUM(CASE WHEN r.status = 'approved' THEN 1 ELSE 0 END) as peserta_aktif
    FROM extracurricular e 
    LEFT JOIN registrations r ON e.id = r.ekskul_id
    GROUP BY e.id 
    ORDER BY e.created_at DESC
")->fetchAll();

$students = $pdo->query("
    SELECT s.*, u.username,
           GROUP_CONCAT(
               CONCAT(e.nama_ekskul, ' (', r.status, ')')
               SEPARATOR ', '
           ) as ekskul_list
    FROM students s 
    JOIN users u ON s.user_id = u.id 
    LEFT JOIN registrations r ON s.id = r.student_id
    LEFT JOIN extracurricular e ON r.ekskul_id = e.id
    GROUP BY s.id 
    ORDER BY s.kelas, s.nama_lengkap
")->fetchAll();

$registrations = $pdo->query("
    SELECT r.*, s.nama_lengkap, s.kelas, e.nama_ekskul 
    FROM registrations r 
    JOIN students s ON r.student_id = s.id 
    JOIN extracurricular e ON r.ekskul_id = e.id 
    ORDER BY r.created_at DESC
")->fetchAll();

// Add new SQL query for mentors
$mentors = $pdo->query("
    SELECT DISTINCT mentor, nomor_mentor,
           GROUP_CONCAT(DISTINCT nama_ekskul) as ekskul_list,
           COUNT(DISTINCT e.id) as total_ekskul,
           COUNT(DISTINCT CASE WHEN r.status = 'approved' THEN r.id END) as total_peserta
    FROM extracurricular e
    LEFT JOIN registrations r ON e.id = r.ekskul_id
    GROUP BY mentor, nomor_mentor
    ORDER BY mentor
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Sistem Ekstrakurikuler</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: #f4f6fa;
            min-height: 100vh;
        }

        .navbar {
            background: #1a73e8;
            color: white;
            padding: 1.2rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.07);
        }

        .navbar h1 {
            font-size: 2rem;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .navbar a {
            color: white;
            text-decoration: none;
            padding: 0.6rem 1.2rem;
            border-radius: 6px;
            background: rgba(255,255,255,0.13);
            font-weight: 500;
            transition: background 0.2s;
        }
        .navbar a:hover {
            background: rgba(255,255,255,0.25);
        }

        .container {
            max-width: 1300px;
            margin: 2.5rem auto;
            padding: 0 1.5rem;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 2rem;
            margin-bottom: 2.5rem;
        }

        .card {
            background: white;
            border-radius: 14px;
            padding: 2rem 1.5rem 1.5rem 1.5rem;
            box-shadow: 0 4px 24px rgba(30, 64, 175, 0.07);
            min-width: 0;
            opacity: 0;
            transform: translateY(30px);
            animation: fadeInUp 0.7s cubic-bezier(.23,1.01,.32,1) forwards;
            animation-delay: 0.1s;
        }

        .card h2 {
            font-size: 1.3rem;
            font-weight: 600;
            color: #1a73e8;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .card h2::after {
            content: '';
            flex: 1;
            height: 2px;
            background: #e3e8f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0.5rem;
        }

        th, td {
            padding: 0.7rem 0.6rem;
            text-align: left;
        }

        th {
            background: #f4f6fa;
            font-weight: 700;
            color: #1a237e;
            border-bottom: 2px solid #e3e8f0;
        }

        td {
            border-bottom: 1px solid #e3e8f0;
            vertical-align: top;
            font-size: 0.98rem;
        }

        .btn {
            padding: 0.45rem 1.1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.97rem;
            font-weight: 500;
            transition: background 0.2s, color 0.2s, box-shadow 0.2s, transform 0.18s;
            margin-right: 0.3rem;
        }
        .btn-primary {
            background: #1a73e8;
            color: white;
        }
        .btn-primary:hover {
            background: #1761c7;
        }
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        .btn-danger:hover {
            background: #b52a37;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-success:hover {
            background: #218838;
        }

        .status-badge {
            display: inline-block;
            padding: 0.28rem 0.7rem;
            border-radius: 5px;
            font-size: 0.92rem;
            font-weight: 500;
            margin: 0.18rem 0 0.18rem 0;
            transition: background 0.2s, color 0.2s, box-shadow 0.2s, transform 0.18s;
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
        .status-none {
            background: #e2e3e5;
            color: #383d41;
        }
        .status-withdraw_requested {
            background: #ffeeba;
            color: #856404;
        }
        .mentor-ekskul-badge {
            display: inline-block;
            padding: 0.22rem 0.7rem;
            background: #e3f2fd;
            color: #1565c0;
            border-radius: 4px;
            font-size: 0.92rem;
            margin: 0.18rem 0.18rem 0.18rem 0;
            font-weight: 500;
            transition: background 0.2s, color 0.2s, box-shadow 0.2s, transform 0.18s;
        }

        @media (max-width: 900px) {
            .container {
                padding: 0 0.5rem;
            }
            .grid {
                grid-template-columns: 1fr;
            }
        }

        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(30, 64, 175, 0.18);
            justify-content: center;
            align-items: center;
            transition: background 0.3s;
        }
        .modal.active {
            display: flex;
            animation: fadeInModalBg 0.3s;
        }
        @keyframes fadeInModalBg {
            from { background: rgba(30, 64, 175, 0); }
            to { background: rgba(30, 64, 175, 0.18); }
        }
        .modal-content {
            background: #fff;
            padding: 2.2rem 2rem 1.5rem 2rem;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(30, 64, 175, 0.13);
            width: 95%;
            max-width: 480px;
            position: relative;
            opacity: 0;
            transform: translateY(30px);
            animation: fadeInUp 0.7s cubic-bezier(.23,1.01,.32,1) forwards;
            animation-delay: 0.05s;
        }
        .modal-content h2 {
            font-size: 1.2rem;
            font-weight: 600;
            color: #1a73e8;
            margin-bottom: 1.2rem;
        }
        .form-group {
            margin-bottom: 1.1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.4rem;
            color: #1a237e;
            font-weight: 500;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 0.5rem 0.7rem;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 1rem;
            background: #f8fafc;
            transition: border 0.2s;
        }
        .form-group input:focus, .form-group textarea:focus {
            border: 1.5px solid #1a73e8;
            outline: none;
            background: #fff;
        }
        .modal-content button {
            margin-right: 0.5rem;
            margin-top: 0.2rem;
        }
        @media (max-width: 600px) {
            .modal-content {
                padding: 1.2rem 0.7rem 1rem 0.7rem;
            }
        }

        /* Animasi Fade-in untuk card dan modal */
        .card, .modal-content {
            opacity: 0;
            transform: translateY(30px);
            animation: fadeInUp 0.7s cubic-bezier(.23,1.01,.32,1) forwards;
        }
        .card { animation-delay: 0.1s; }
        .modal-content { animation-delay: 0.05s; }
        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: none;
            }
        }

        /* Animasi hover pada tombol dan badge */
        .btn, .status-badge, .mentor-ekskul-badge {
            transition: background 0.2s, color 0.2s, box-shadow 0.2s, transform 0.18s;
        }
        .btn:hover, .mentor-ekskul-badge:hover {
            box-shadow: 0 2px 8px rgba(30, 64, 175, 0.10);
            transform: translateY(-2px) scale(1.04);
        }
        .status-badge:hover {
            filter: brightness(1.08);
            transform: scale(1.07);
        }

        .admin-tabs {
            display: flex;
            gap: 1.2rem;
            margin: 0 auto 2rem auto;
            max-width: 1300px;
            padding: 0 1.5rem;
        }
        .admin-tab-btn {
            background: none;
            border: none;
            font-size: 1.08rem;
            font-weight: 600;
            color: #1a73e8;
            padding: 0.7rem 1.5rem;
            border-radius: 8px 8px 0 0;
            cursor: pointer;
            transition: background 0.18s, color 0.18s;
        }
        .admin-tab-btn.active, .admin-tab-btn:hover {
            background: #e3f2fd;
            color: #1565c0;
        }
        .admin-tab-content {
            display: none;
            animation: fadeInTab 0.5s;
        }
        .admin-tab-content.active {
            display: block;
        }
        @keyframes fadeInTab {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: none; }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <h1>Admin Dashboard</h1>
        <a href="../logout.php">Logout</a>
    </nav>

    <div class="admin-tabs">
        <button class="admin-tab-btn active" onclick="showTab('ekskul')">Daftar Ekstrakurikuler</button>
        <button class="admin-tab-btn" onclick="showTab('siswa')">Data Siswa</button>
        <button class="admin-tab-btn" onclick="showTab('pendaftaran')">Pendaftaran Ekskul</button>
        <button class="admin-tab-btn" onclick="showTab('mentor')">Data Mentor</button>
        <button class="admin-tab-btn" onclick="showTab('peserta')">Peserta per Ekskul</button>
    </div>

    <div class="container">
        <div class="grid">
            <div id="tab-ekskul" class="admin-tab-content active">
                <div class="card">
                    <h2>Daftar Ekstrakurikuler</h2>
                    <button class="btn btn-primary" onclick="showModal('add-ekskul-modal')">Tambah Ekskul</button>
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Mentor</th>
                                <th>Kontak</th>
                                <th>Jadwal</th>
                                <th>Lokasi</th>
                                <th>Total Peserta</th>
                                <th>Peserta Aktif</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ekskul_list as $ekskul): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($ekskul['nama_ekskul']); ?></td>
                                <td><?php echo htmlspecialchars($ekskul['mentor']); ?></td>
                                <td><?php echo htmlspecialchars($ekskul['nomor_mentor']); ?></td>
                                <td><?php echo htmlspecialchars($ekskul['jadwal']); ?></td>
                                <td><?php echo htmlspecialchars($ekskul['lokasi']); ?></td>
                                <td><?php echo $ekskul['total_peserta']; ?></td>
                                <td><?php echo $ekskul['peserta_aktif']; ?></td>
                                <td>
                                    <button class="btn btn-primary" onclick="showEditModal(<?php echo htmlspecialchars(json_encode($ekskul)); ?>)">Edit</button>
                                    <button class="btn btn-danger" onclick="deleteEkskul(<?php echo $ekskul['id']; ?>)">Hapus</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div id="tab-siswa" class="admin-tab-content">
                <div class="card">
                    <h2>Data Siswa</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Username</th>
                                <th>Ekstrakurikuler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['nama_lengkap']); ?></td>
                                <td><?php echo htmlspecialchars($student['kelas']); ?></td>
                                <td><?php echo htmlspecialchars($student['username']); ?></td>
                                <td>
                                    <?php if ($student['ekskul_list']): ?>
                                        <?php 
                                        $ekskul_array = explode(', ', $student['ekskul_list']);
                                        foreach ($ekskul_array as $ekskul) {
                                            list($nama, $status) = explode(' (', rtrim($ekskul, ')'));
                                            $status_class = '';
                                            switch($status) {
                                                case 'approved':
                                                    $status_class = 'status-approved';
                                                    $status_text = 'Disetujui';
                                                    break;
                                                case 'pending':
                                                    $status_class = 'status-pending';
                                                    $status_text = 'Menunggu';
                                                    break;
                                                case 'rejected':
                                                    $status_class = 'status-rejected';
                                                    $status_text = 'Ditolak';
                                                    break;
                                                case 'withdraw_requested':
                                                    $status_class = 'status-withdraw_requested';
                                                    $status_text = 'Pengunduran';
                                                    break;
                                                default:
                                                    $status_class = '';
                                                    $status_text = ucfirst($status);
                                            }
                                            echo '<span class="status-badge ' . $status_class . '">' . 
                                                 htmlspecialchars($nama) . ' - ' . $status_text . 
                                                 '</span><br>';
                                        }
                                        ?>
                                    <?php else: ?>
                                        <span class="status-badge status-none">Belum mengikuti ekskul</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div id="tab-pendaftaran" class="admin-tab-content">
                <div class="card">
                    <h2>Pendaftaran Ekskul</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Siswa</th>
                                <th>Ekskul</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registrations as $reg): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($reg['nama_lengkap']); ?> (<?php echo htmlspecialchars($reg['kelas']); ?>)</td>
                                <td><?php echo htmlspecialchars($reg['nama_ekskul']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $reg['status']; ?>">
                                        <?php 
                                        switch($reg['status']) {
                                            case 'pending':
                                                echo 'Menunggu Persetujuan';
                                                break;
                                            case 'approved':
                                                echo 'Disetujui';
                                                break;
                                            case 'rejected':
                                                echo 'Ditolak';
                                                break;
                                            case 'withdraw_requested':
                                                echo 'Pengunduran Diri';
                                                break;
                                            default:
                                                echo ucfirst($reg['status']);
                                        }
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($reg['status'] === 'pending'): ?>
                                    <button class="btn btn-success" onclick="updateStatus(<?php echo $reg['id']; ?>, 'approved')">Setuju</button>
                                    <button class="btn btn-danger" onclick="updateStatus(<?php echo $reg['id']; ?>, 'rejected')">Tolak</button>
                                    <?php elseif ($reg['status'] === 'withdraw_requested'): ?>
                                    <button class="btn btn-success" onclick="updateStatus(<?php echo $reg['id']; ?>, 'withdrawn')">Setujui Pengunduran</button>
                                    <button class="btn btn-danger" onclick="updateStatus(<?php echo $reg['id']; ?>, 'approved')">Tolak Pengunduran</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div id="tab-mentor" class="admin-tab-content">
                <div class="card">
                    <h2>Data Mentor</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>Nama Mentor</th>
                                <th>Nomor Kontak</th>
                                <th>Ekstrakurikuler</th>
                                <th>Total Peserta</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mentors as $mentor): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($mentor['mentor']); ?></td>
                                <td><?php echo htmlspecialchars($mentor['nomor_mentor']); ?></td>
                                <td>
                                    <?php 
                                    $ekskul_array = explode(',', $mentor['ekskul_list']);
                                    foreach ($ekskul_array as $ekskul) {
                                        echo '<span class="mentor-ekskul-badge">' . htmlspecialchars(trim($ekskul)) . '</span>';
                                    }
                                    ?>
                                </td>
                                <td><?php echo $mentor['total_peserta']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div id="tab-peserta" class="admin-tab-content">
                <div class="card">
                    <h2>Peserta per Ekskul</h2>
                    <?php foreach ($ekskul_list as $ekskul): ?>
                    <div style="margin-bottom:2.5rem;">
                        <h3 style="color:#1a73e8;margin-bottom:0.5rem;">Ekskul: <?php echo htmlspecialchars($ekskul['nama_ekskul']); ?></h3>
                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Siswa</th>
                                    <th>Kelas</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            $stmt = $pdo->prepare("SELECT s.nama_lengkap, s.kelas, r.status FROM registrations r JOIN students s ON r.student_id = s.id WHERE r.ekskul_id = ? ORDER BY s.nama_lengkap");
                            $stmt->execute([$ekskul['id']]);
                            $peserta = $stmt->fetchAll();
                            if (count($peserta) === 0) {
                                echo '<tr><td colspan=\'3\'><em>Belum ada pendaftar</em></td></tr>';
                            } else {
                                foreach ($peserta as $p) {
                                    $status_class = '';
                                    $status_text = '';
                                    switch($p['status']) {
                                        case 'approved': $status_class = 'status-approved'; $status_text = 'Disetujui'; break;
                                        case 'pending': $status_class = 'status-pending'; $status_text = 'Menunggu'; break;
                                        case 'rejected': $status_class = 'status-rejected'; $status_text = 'Ditolak'; break;
                                        case 'withdraw_requested': $status_class = 'status-withdraw_requested'; $status_text = 'Pengunduran'; break;
                                        case 'withdrawn': $status_class = 'status-none'; $status_text = 'Ditarik'; break;
                                        default: $status_class = ''; $status_text = ucfirst($p['status']); break;
                                    }
                                    echo '<tr>';
                                    echo '<td>' . htmlspecialchars($p['nama_lengkap']) . '</td>';
                                    echo '<td>' . htmlspecialchars($p['kelas']) . '</td>';
                                    echo '<td><span class="status-badge ' . $status_class . '">' . $status_text . '</span></td>';
                                    echo '</tr>';
                                }
                            }
                            ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Ekskul -->
    <div id="add-ekskul-modal" class="modal">
        <div class="modal-content">
            <h2>Tambah Ekstrakurikuler</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add_ekskul">
                <div class="form-group">
                    <label for="nama_ekskul">Nama Ekstrakurikuler</label>
                    <input type="text" id="nama_ekskul" name="nama_ekskul" required>
                </div>
                <div class="form-group">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" required></textarea>
                </div>
                <div class="form-group">
                    <label for="mentor">Nama Mentor</label>
                    <input type="text" id="mentor" name="mentor" required>
                </div>
                <div class="form-group">
                    <label for="nomor_mentor">Nomor Mentor</label>
                    <input type="text" id="nomor_mentor" name="nomor_mentor" required>
                </div>
                <div class="form-group">
                    <label for="jadwal">Jadwal</label>
                    <input type="text" id="jadwal" name="jadwal" required>
                </div>
                <div class="form-group">
                    <label for="lokasi">Lokasi</label>
                    <input type="text" id="lokasi" name="lokasi" required>
                </div>
                <div class="form-group">
                    <label for="thumbnail">Thumbnail</label>
                    <input type="file" id="thumbnail" name="thumbnail" accept="image/*" required>
                </div>
                <button type="submit" class="btn btn-primary">Simpan</button>
                <button type="button" class="btn btn-danger" onclick="hideModal('add-ekskul-modal')">Batal</button>
            </form>
        </div>
    </div>

    <!-- Add Edit Modal -->
    <div id="edit-ekskul-modal" class="modal">
        <div class="modal-content">
            <h2>Edit Ekstrakurikuler</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit_ekskul">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="current_thumbnail" id="edit_current_thumbnail">
                <div class="form-group">
                    <label for="edit_nama_ekskul">Nama Ekstrakurikuler</label>
                    <input type="text" id="edit_nama_ekskul" name="nama_ekskul" required>
                </div>
                <div class="form-group">
                    <label for="edit_deskripsi">Deskripsi</label>
                    <textarea id="edit_deskripsi" name="deskripsi" required></textarea>
                </div>
                <div class="form-group">
                    <label for="edit_mentor">Nama Mentor</label>
                    <input type="text" id="edit_mentor" name="mentor" required>
                </div>
                <div class="form-group">
                    <label for="edit_nomor_mentor">Nomor Mentor</label>
                    <input type="text" id="edit_nomor_mentor" name="nomor_mentor" required>
                </div>
                <div class="form-group">
                    <label for="edit_jadwal">Jadwal</label>
                    <input type="text" id="edit_jadwal" name="jadwal" required>
                </div>
                <div class="form-group">
                    <label for="edit_lokasi">Lokasi</label>
                    <input type="text" id="edit_lokasi" name="lokasi" required>
                </div>
                <div class="form-group">
                    <label for="edit_thumbnail">Thumbnail (Biarkan kosong jika tidak ingin mengubah)</label>
                    <input type="file" id="edit_thumbnail" name="thumbnail" accept="image/*">
                </div>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <button type="button" class="btn btn-danger" onclick="hideModal('edit-ekskul-modal')">Batal</button>
            </form>
        </div>
    </div>

    <script>
        function showModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function hideModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function deleteEkskul(id) {
            if (confirm('Apakah Anda yakin ingin menghapus ekstrakurikuler ini?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_ekskul">
                    <input type="hidden" name="id" value="${id}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function updateStatus(registrationId, status) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.innerHTML = `
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="registration_id" value="${registrationId}">
                <input type="hidden" name="status" value="${status}">
            `;
            document.body.appendChild(form);
            form.submit();
        }

        function showEditModal(ekskul) {
            document.getElementById('edit_id').value = ekskul.id;
            document.getElementById('edit_nama_ekskul').value = ekskul.nama_ekskul;
            document.getElementById('edit_deskripsi').value = ekskul.deskripsi;
            document.getElementById('edit_mentor').value = ekskul.mentor;
            document.getElementById('edit_nomor_mentor').value = ekskul.nomor_mentor;
            document.getElementById('edit_jadwal').value = ekskul.jadwal;
            document.getElementById('edit_lokasi').value = ekskul.lokasi;
            document.getElementById('edit_current_thumbnail').value = ekskul.thumbnail;
            showModal('edit-ekskul-modal');
        }

        function showTab(tab) {
            document.querySelectorAll('.admin-tab-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelectorAll('.admin-tab-content').forEach(tabContent => tabContent.classList.remove('active'));
            document.querySelector(`[onclick*="showTab('${tab}')"]`).classList.add('active');
            document.getElementById('tab-' + tab).classList.add('active');
        }
    </script>
</body>
</html> 