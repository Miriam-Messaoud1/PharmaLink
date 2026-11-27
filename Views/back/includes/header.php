        <header class="header">
            <button id="menu-toggle" class="menu-toggle" type="button" aria-label="Toggle menu">Menu</button>
            <form class="header-search" action="users.php" method="get">
                <input type="text" name="q" placeholder="Search users..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search">
            </form>
            <div class="avatar" title="<?= e($_SESSION['user']['full_name'] ?? '') ?>"><?= e(strtoupper(substr($_SESSION['user']['full_name'] ?? 'A', 0, 1))) ?></div>
        </header>
