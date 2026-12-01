<?php
function renderVerifierHeader($title, $description, $activePage) {
    $name = $_SESSION['user_name'] ?? 'Verifier';
    $role = ($_SESSION['user_role'] ?? 'verifier') === 'admin'
        ? 'Administrator'
        : 'Product Registration Administrator';
    $initial = strtoupper(substr($name, 0, 1));
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($title); ?> - SoapVerify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2c7da0;
            --primary-dark: #1f5e7a;
            --secondary-color: #61a5c2;
            --dark-color: #2c3e50;
            --gradient-start: #2c7da0;
            --gradient-end: #61a5c2;
            --sidebar-width: 260px;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f0f2f5; color: var(--dark-color); font-family: 'Poppins', sans-serif; }
        .sidebar {
            position: fixed; inset: 0 auto 0 0; width: var(--sidebar-width); height: 100vh;
            overflow-y: auto; color: #fff;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            box-shadow: 2px 0 10px rgba(0,0,0,.1); z-index: 1050; transition: transform .3s ease;
        }
        .sidebar-header { padding: 25px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,.1); }
        .sidebar-header h3 { margin: 0; font-size: 1.3rem; font-weight: 700; }
        .sidebar-header p { margin: 5px 0 0; opacity: .8; font-size: .75rem; }
        .sidebar-profile { padding: 18px 15px; text-align: center; border-bottom: 1px solid rgba(255,255,255,.1); }
        .sidebar-avatar, .top-avatar {
            width: 42px; height: 42px; display: inline-flex; align-items: center; justify-content: center;
            border-radius: 50%; color: #fff; font-weight: 600;
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
        }
        .sidebar-profile .sidebar-avatar { background: rgba(255,255,255,.2); }
        .sidebar-menu { padding: 15px 0; }
        .sidebar-menu .menu-item {
            display: flex; align-items: center; gap: 12px; padding: 12px 20px;
            border-left: 3px solid transparent; color: rgba(255,255,255,.9);
            text-decoration: none; font-size: .92rem; transition: all .2s ease;
        }
        .sidebar-menu .menu-item:hover, .sidebar-menu .menu-item.active {
            background: rgba(255,255,255,.15); border-left-color: #fff; color: #fff;
        }
        .sidebar-menu .menu-item i { width: 20px; }
        .main-content { width: calc(100% - var(--sidebar-width)); min-height: 100vh; margin-left: var(--sidebar-width); padding: 20px; }
        .top-navbar {
            display: flex; align-items: center; justify-content: space-between; gap: 15px;
            padding: 15px 20px; margin-bottom: 20px; background: #fff; border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,.05);
        }
        .page-title h2 { margin: 0; font-size: 1.4rem; font-weight: 600; }
        .page-title p { margin: 0; color: #7f8c8d; font-size: .82rem; }
        .top-user { display: flex; align-items: center; gap: 10px; }
        .menu-toggle { display: none; }
        .card { border: 0; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,.05); margin-bottom: 20px; }
        .card-body { padding: 20px; }
        .btn-primary { border: 0; background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end)); }
        .btn-primary:hover { background: linear-gradient(135deg, var(--primary-dark), var(--gradient-start)); }
        .table th { color: #6c757d; font-weight: 600; white-space: nowrap; }
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { width: 100%; margin-left: 0; padding: 14px; }
            .menu-toggle { display: inline-block; }
        }
        @media (max-width: 576px) {
            .top-navbar { align-items: flex-start; flex-direction: column; }
            .page-title h2 { font-size: 1.15rem; }
            .card-body { padding: 15px; }
        }
    </style>
</head>
<body>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fas fa-soap"></i> SoapVerify</h3>
        <p>Product Registration Administrator</p>
    </div>
    <div class="sidebar-profile">
        <div class="sidebar-avatar"><?php echo htmlspecialchars($initial); ?></div>
        <div class="fw-semibold mt-2"><?php echo htmlspecialchars($name); ?></div>
        <small><?php echo htmlspecialchars($role); ?></small>
    </div>
    <nav class="sidebar-menu">
        <a class="menu-item <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a class="menu-item <?php echo $activePage === 'submissions' ? 'active' : ''; ?>" href="submissions.php"><i class="fas fa-clipboard-check"></i> Submissions</a>
        <a class="menu-item <?php echo $activePage === 'codes' ? 'active' : ''; ?>" href="codes.php"><i class="fas fa-key"></i> Manufacturer Codes</a>
        <hr class="mx-3 border-light opacity-25">
        <a class="menu-item" href="../dashboard.php"><i class="fas fa-user"></i> User Panel</a>
        <a class="menu-item" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</aside>
<main class="main-content">
    <header class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="menu-toggle btn btn-light" id="menuToggle" aria-label="Toggle navigation"><i class="fas fa-bars"></i></button>
            <div class="page-title">
                <h2><?php echo htmlspecialchars($title); ?></h2>
                <p><?php echo htmlspecialchars($description); ?></p>
            </div>
        </div>
        <div class="top-user">
            <div class="top-avatar"><?php echo htmlspecialchars($initial); ?></div>
            <div><strong><?php echo htmlspecialchars($name); ?></strong><br><small class="text-muted"><?php echo htmlspecialchars($role); ?></small></div>
        </div>
    </header>
<?php
}

function renderVerifierFooter() {
    ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.getElementById('menuToggle').addEventListener('click', function () {
        document.getElementById('sidebar').classList.toggle('active');
    });
</script>
</body>
</html>
<?php
}
?>
