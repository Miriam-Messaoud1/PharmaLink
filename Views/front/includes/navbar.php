<?php $currentPage = $currentPage ?? ''; $u = $_SESSION['user'] ?? null; ?>
<header class="navbar">
    <div class="container navbar-inner">
        <a href="dashboard.php" class="brand"><span class="brand-logo">+</span>PharmaLink</a>
        <span style="flex:1"></span>
        <?php if ($u): ?>
            <a href="dashboard.php" class="nav-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">My space</a>
            <?php if (($u['role'] ?? '') !== 'admin'): ?>
                <a href="stock.php" class="nav-link <?= $currentPage === 'stock' ? 'active' : '' ?>">My stock</a>
                <a href="batches.php" class="nav-link <?= $currentPage === 'batches' ? 'active' : '' ?>">Batches</a>
                <a href="shortages.php" class="nav-link <?= $currentPage === 'shortages' ? 'active' : '' ?>">Shortages</a>
            <?php endif; ?>
            <a href="profile.php" class="nav-link <?= $currentPage === 'profile' ? 'active' : '' ?>">My account</a>
            <?php if (($u['role'] ?? '') === 'admin'): ?><a href="../back/dashboard.php" class="nav-link">Back office</a><?php endif; ?>
            <a href="logout.php" class="btn btn-outline">Log out</a>
        <?php else: ?>
            <a href="login.php" class="nav-link <?= $currentPage === 'login' ? 'active' : '' ?>">Log in</a>
            <a href="register.php" class="btn btn-orange">Register</a>
        <?php endif; ?>
    </div>
</header>
