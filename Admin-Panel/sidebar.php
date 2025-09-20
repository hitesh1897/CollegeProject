<?php
if (!isset($currentPage)) {
    $currentPage = 'dashboard'; // Default page
}

?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.0.0/css/all.min.css" integrity="sha512-DxV+EoADOkOygM4IR9yXP8Sb2qwgidEmeqAEmDKIOfPRQZOWbXCzLC6vjbZyy0vPisbH2SyW27+ddLVCN+OMzQ==" crossorigin="anonymous" referrerpolicy="no-referrer" />
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 16v-2m0-8v-2m0 12h.01M7.05 7.05l1.414-1.414M18.364 18.364l-1.414-1.414M4 12H2m18 0h-2m-9-9l-1.414 1.414M16.95 16.95l1.414 1.414M12 18a6 6 0 100-12 6 6 0 000 12z" />
        </svg>
        <h1 class="sidebar-title">Admin</h1>
    </div>

    <nav class="sidebar-nav">
        <a href="index.php" class="<?= ($currentPage == 'dashboard') ? 'active' : ''; ?>">
            <i class="fa-solid fa-gauge-high"></i>
            <span>Dashboard</span>
        </a>
        <a href="Products.php" class="<?= ($currentPage == 'products') ? 'active' : ''; ?>">
            <i class="fa-solid fa-box-open"></i>
            <span>Products</span>
        </a>
        <a href="categories.php" class="<?= ($currentPage == 'categories') ? 'active' : ''; ?>">
            <i class="fa-solid fa-list"></i>
            <span>Categories</span>
        </a>
        <a href="orders.php" class="<?= ($currentPage == 'orders') ? 'active' : ''; ?>">
            <i class="fa-solid fa-cart-shopping"></i>
            <span>Orders</span>
        </a>
        <a href="users.php" class="<?= ($currentPage == 'users') ? 'active' : ''; ?>">
            <i class="fa-solid fa-users"></i>
            <span>Users</span>
        </a>
        <a href="contact.php" class="<?= ($currentPage == 'contacts') ? 'active' : ''; ?>">
            <i class="fa-solid fa-envelope"></i>
            <span>Contact</span>
        </a>
        <a href="profile.php" class="<?= ($currentPage == 'profile') ? 'active' : ''; ?>">
            <i class="fa-solid fa-user-circle"></i>
            <span>Profile</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="Logout.php">
            <i class="fa-solid fa-right-from-bracket"></i>
            <span>Logout</span>
        </a>
    </div>
</aside>