<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] === 'admin' ? 'admin/dashboard.php' : 'siswa/dashboard.php'));
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'login') {
            $username = $_POST['username'];
            $password = $_POST['password'];

            $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND password = ?");
            $stmt->execute([$username, $password]);
            $user = $stmt->fetch();

            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                header("Location: " . ($user['role'] === 'admin' ? 'admin/dashboard.php' : 'siswa/dashboard.php'));
                exit();
            } else {
                $error = 'Username atau password salah!';
            }
        } elseif ($_POST['action'] === 'register') {
            $username = $_POST['username'];
            $password = $_POST['password'];
            $nama_lengkap = $_POST['nama_lengkap'];
            $kelas = $_POST['kelas'];

            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'user')");
                $stmt->execute([$username, $password]);
                $user_id = $pdo->lastInsertId();

                $stmt = $pdo->prepare("INSERT INTO students (user_id, nama_lengkap, kelas) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, $nama_lengkap, $kelas]);

                $pdo->commit();
                $success = 'Registrasi berhasil! Silakan login.';
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Registrasi gagal: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Pendaftaran Ekstrakurikuler</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
            background-image: url('else/sekul.jpg');
            background-size: cover;
            min-height: 100vh;
        }
        marquee {
            background-color: #2196f3;
            color: #fff;
            padding: 10px;
            font-weight: bold;
            font-size: 1.05rem;
            letter-spacing: 0.5px;
        }
        .container-ekskul {
            background-color: #ffffffee;
            padding: 32px 24px 24px 24px;
            border-radius: 10px;
            box-shadow: 0 8px 32px rgba(30, 64, 175, 0.13);
            max-width: 480px;
            margin: 40px auto 0 auto;
            animation: fadeInLogin 0.8s cubic-bezier(.23,1.01,.32,1);
        }
        @keyframes fadeInLogin {
            from { opacity: 0; transform: translateY(40px); }
            to { opacity: 1; transform: none; }
        }
        h1 {
            text-align: center;
            color: #1565c0;
            margin-bottom: 18px;
            font-size: 1.5rem;
        }
        .tab {
            display: flex;
            justify-content: center;
            margin-bottom: 1.5rem;
        }
        .tab button {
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
        .tab button.active, .tab button:hover {
            background: #e3f2fd;
            color: #1565c0;
        }
        .form-section {
            display: none;
            animation: fadeInTabLogin 0.5s;
        }
        .form-section.active {
            display: block;
        }
        @keyframes fadeInTabLogin {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: none; }
        }
        table {
            width: 100%;
            margin-top: 0.5rem;
        }
        td {
            padding: 10px 6px;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #b3c6e0;
            border-radius: 4px;
            box-sizing: border-box;
            font-size: 1rem;
            background: #f8fafc;
            transition: border 0.2s;
        }
        input[type="text"]:focus, input[type="password"]:focus {
            border: 1.5px solid #1a73e8;
            outline: none;
            background: #fff;
        }
        .button-container {
            display: flex;
            justify-content: center;
            margin-top: 18px;
            gap: 10px;
        }
        input[type="submit"], input[type="reset"] {
            background-color: #1a73e8;
            color: white;
            padding: 10px 0;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 48%;
            font-size: 1.08rem;
            font-weight: 600;
            transition: background 0.2s, box-shadow 0.2s, transform 0.18s;
        }
        input[type="submit"]:hover, input[type="reset"]:hover {
            background-color: #1565c0;
            box-shadow: 0 2px 8px rgba(30, 64, 175, 0.10);
            transform: translateY(-2px) scale(1.03);
        }
        .alert {
            padding: 0.8rem 1rem;
            border-radius: 7px;
            margin-bottom: 1.2rem;
            font-size: 0.98rem;
            text-align: center;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        .info {
            display: none;
            position: absolute;
            background-color: #fff;
            border: 1px solid #b3c6e0;
            padding: 10px;
            z-index: 1000;
            width: 250px;
            font-size: 0.97rem;
            color: #1a237e;
        }
        .info-text {
            margin-top: 10px;
            display: inline-block;
            color: #1976d2;
            cursor: pointer;
            font-size: 0.97rem;
        }
        @media (max-width: 600px) {
            .container-ekskul {
                padding: 1.2rem 0.5rem 1rem 0.5rem;
            }
        }
    </style>
</head>
<body>
    <marquee>Setiap siswa wajib mengikuti setidaknya 1 ekstrakurikuler</marquee>
    <div class="container-ekskul">
        <h1>Sistem Pendaftaran Ekstrakurikuler</h1>
        <div class="tab">
            <button id="loginTab" class="active" onclick="switchTab('login')">Login</button>
            <button id="registerTab" onclick="switchTab('register')">Register</button>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php elseif ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <div id="loginForm" class="form-section active">
            <form method="POST">
                <input type="hidden" name="action" value="login">
                <table>
                    <tr>
                        <td>Username:</td>
                        <td><input type="text" name="username" required autocomplete="username"></td>
                    </tr>
                    <tr>
                        <td>Password:</td>
                        <td><input type="password" name="password" required autocomplete="current-password"></td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <div class="button-container">
                                <input type="submit" value="Login">
                                <input type="reset" value="Reset">
                            </div>
                        </td>
                    </tr>
                </table>
            </form>
        </div>
        <div id="registerForm" class="form-section">
            <form method="POST">
                <input type="hidden" name="action" value="register">
                <table>
                    <tr>
                        <td>Username:</td>
                        <td><input type="text" name="username" required autocomplete="username"></td>
                    </tr>
                    <tr>
                        <td>Password:</td>
                        <td><input type="password" name="password" required autocomplete="new-password"></td>
                    </tr>
                    <tr>
                        <td>Nama Lengkap:</td>
                        <td><input type="text" name="nama_lengkap" required></td>
                    </tr>
                    <tr>
                        <td>Kelas:</td>
                        <td>
                            <select name="kelas" required style="width:100%;padding:8px;border:1px solid #b3c6e0;border-radius:4px;box-sizing:border-box;font-size:1rem;background:#f8fafc;transition:border 0.2s;">
                                <option value="">Pilih Kelas</option>
                                <option value="X IPA 1">X IPA 1</option>
                                <option value="X IPA 2">X IPA 2</option>
                                <option value="X IPS 1">X IPS 1</option>
                                <option value="X IPS 2">X IPS 2</option>
                                <option value="XI IPA 1">XI IPA 1</option>
                                <option value="XI IPA 2">XI IPA 2</option>
                                <option value="XI IPS 1">XI IPS 1</option>
                                <option value="XI IPS 2">XI IPS 2</option>
                                <option value="XII IPA 1">XII IPA 1</option>
                                <option value="XII IPA 2">XII IPA 2</option>
                                <option value="XII IPS 1">XII IPS 1</option>
                                <option value="XII IPS 2">XII IPS 2</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2">
                            <div class="button-container">
                                <input type="submit" value="Register">
                                <input type="reset" value="Reset">
                            </div>
                        </td>
                    </tr>
                </table>
            </form>
        </div>
    </div>
    <script>
        function switchTab(tab) {
            document.getElementById('loginTab').classList.remove('active');
            document.getElementById('registerTab').classList.remove('active');
            document.getElementById('loginForm').classList.remove('active');
            document.getElementById('registerForm').classList.remove('active');
            if (tab === 'login') {
                document.getElementById('loginTab').classList.add('active');
                document.getElementById('loginForm').classList.add('active');
            } else {
                document.getElementById('registerTab').classList.add('active');
                document.getElementById('registerForm').classList.add('active');
            }
        }
    </script>
</body>
</html> 