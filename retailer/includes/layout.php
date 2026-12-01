<?php
function renderRetailerHeader($title, $activePage) {
    $name = $_SESSION['user_name'] ?? 'Retailer';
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
        :root { --gradient-start: #2c7da0; --gradient-end: #61a5c2; --sidebar-width: 260px; }
        body { margin: 0; background: #f0f2f5; color: #2c3e50; font-family: 'Poppins', sans-serif; }
        .sidebar { position: fixed; inset: 0 auto 0 0; width: var(--sidebar-width); height: 100vh; color: #fff; background: linear-gradient(135deg,var(--gradient-start),var(--gradient-end)); z-index: 1050; }
        .sidebar-header { padding: 25px 20px; text-align: center; border-bottom: 1px solid rgba(255,255,255,.15); }
        .sidebar-header h3 { margin: 0; font-size: 1.3rem; font-weight: 700; }
        .sidebar-header p { margin: 5px 0 0; opacity: .8; font-size: .75rem; }
        .sidebar-menu { padding: 18px 0; }
        .menu-item { display: flex; gap: 12px; align-items: center; padding: 12px 20px; color: rgba(255,255,255,.92); text-decoration: none; border-left: 3px solid transparent; }
        .menu-item:hover,.menu-item.active { color: #fff; background: rgba(255,255,255,.15); border-left-color: #fff; }
        .menu-item i { width: 20px; }
        .main-content { width: calc(100% - var(--sidebar-width)); min-height: 100vh; margin-left: var(--sidebar-width); padding: 20px; }
        .top-navbar { display: flex; justify-content: space-between; align-items: center; gap: 14px; padding: 15px 20px; margin-bottom: 20px; background: #fff; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
        .top-navbar h2 { margin: 0; font-size: 1.4rem; font-weight: 600; }
        .card { border: 0; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
        .btn-primary { border: 0; background: linear-gradient(135deg,var(--gradient-start),var(--gradient-end)); }
        .menu-toggle { display: none; }
        @media(max-width:992px) { .sidebar { transform: translateX(-100%); transition: transform .25s ease; } .sidebar.active { transform: translateX(0); } .main-content { width: 100%; margin-left: 0; padding: 14px; } .menu-toggle { display: inline-block; } }
        @media(max-width:576px) { .top-navbar { align-items: flex-start; flex-direction: column; } }
    </style>
</head>
<body>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header"><h3><i class="fas fa-soap"></i> SoapVerify</h3><p>Retailer Panel</p></div>
    <nav class="sidebar-menu">
        <a class="menu-item" href="../dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a class="menu-item <?php echo $activePage === 'submit' ? 'active' : ''; ?>" href="submit-product.php"><i class="fas fa-box-open"></i> Submit Product</a>
        <a class="menu-item <?php echo $activePage === 'submissions' ? 'active' : ''; ?>" href="my-submissions.php"><i class="fas fa-clipboard-list"></i> My Submissions</a>
        <a class="menu-item" href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </nav>
</aside>
<main class="main-content">
    <header class="top-navbar">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="menu-toggle btn btn-light" id="menuToggle" aria-label="Toggle navigation"><i class="fas fa-bars"></i></button>
            <h2><?php echo htmlspecialchars($title); ?></h2>
        </div>
        <strong><?php echo htmlspecialchars($name); ?> <span class="text-muted fw-normal">· Retailer</span></strong>
    </header>
<?php
}

function renderRetailerFooter() {
    ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>document.getElementById('menuToggle').addEventListener('click',function(){document.getElementById('sidebar').classList.toggle('active');});</script>
</body>
</html>
<?php
}
?>
