<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? $title : 'PrintDekat - Layanan Cetak Terdekat'; ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts (Poppins) -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f8f9fa;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .main-content {
            flex: 1;
        }
        .navbar-brand {
            font-weight: 700;
            color: #0d6efd !important;
        }
        .card-custom {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .card-custom:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }
        .btn-primary-custom {
            background-color: #0d6efd;
            border: none;
            border-radius: 8px;
            padding: 8px 18px;
            font-weight: 500;
        }
        .btn-primary-custom:hover {
            background-color: #0b5ed7;
        }
    </style>
<link rel="stylesheet" href="../assets/mobile.css"></head>
<body>

    <!-- Navbar Utama -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand fs-4" href="dashboard.php">
                <i class="fa-solid fa-print me-2"></i>PrintDekat
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto ms-lg-4">
                    <li class="nav-item">
                        <a class="nav-link fw-medium" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-medium" href="pesanan.php">Pesanan Saya</a>
                    </li>
                </ul>

                <div class="d-flex align-items-center gap-3 mt-3 mt-lg-0">
                    <!-- Tombol Keranjang -->
                    <a href="keranjang.php" class="btn btn-outline-primary position-relative rounded-pill px-3">
                        <i class="fa-solid fa-cart-shopping me-1"></i> Keranjang
                        <?php if (isset($_SESSION['keranjang']) && count($_SESSION['keranjang']) > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                <?= count($_SESSION['keranjang']); ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- Akun dan Logout: dibuat langsung agar selalu bisa diklik tanpa JavaScript Bootstrap -->
                    <a href="profil.php" class="btn btn-light rounded-pill px-3 text-decoration-none">
                        <i class="fa-regular fa-user me-1"></i> Profil
                    </a>
                    <a href="../logout.php" class="btn pd-logout-btn px-3">
                        <i class="fa-solid fa-right-from-bracket me-1"></i> Keluar
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Pembuka Container Utama -->
    <div class="main-content py-4">