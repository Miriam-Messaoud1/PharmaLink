<?php $currentPage = $currentPage ?? 'users'; ?>
    <aside class="sidebar-nav-wrapper">
        <div class="navbar-logo"><a href="dashboard.php">PharmaLink Admin</a></div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="dashboard.php" class="nav-item <?= $currentPage === 'dashboard' ? 'active' : '' ?>">Dashboard</a></li>
                <li><a href="organizations.php" class="nav-item <?= $currentPage === 'organizations' ? 'active' : '' ?>">Organizations</a></li>
                <li><a href="stock.php" class="nav-item <?= $currentPage === 'stock' ? 'active' : '' ?>">Stock</a></li>
                <li><a href="batches.php" class="nav-item <?= $currentPage === 'batches' ? 'active' : '' ?>">Batches</a></li>
                <li><a href="shortages.php" class="nav-item <?= $currentPage === 'shortages' ? 'active' : '' ?>">Shortages</a></li>
                <li><a href="allocate.php" class="nav-item <?= $currentPage === 'allocate' ? 'active' : '' ?>">FEFO preview</a></li>
                <li><a href="users.php" class="nav-item <?= $currentPage === 'users' ? 'active' : '' ?>">Users</a></li>
                <li><a href="add_user.php" class="nav-item <?= $currentPage === 'add' ? 'active' : '' ?>">Add user</a></li>
                <li><a href="../front/dashboard.php" class="nav-item">Front office</a></li>
                <li><a href="../front/logout.php" class="nav-item">Log out</a></li>
            </ul>
        </nav>
    </aside>
    <div class="overlay"></div>
