<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?? 'CBET POE' ?></title>
    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Syne:wght@700;800&family=Syncopate:wght@700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/feather-icons"></script>
    <link rel="stylesheet" href="<?= APP_URL ?>/css/style.css?v=1.0.0">
    <style>
        @font-face {
            font-family: 'Nevera';
            src: url('<?= APP_URL ?>/fonts/nevera-font/Nevera-Regular.otf') format('opentype');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'Casko';
            src: url('<?= APP_URL ?>/fonts/casko-font/CaskoLuxuryDemoRegular-Wp5lE.otf') format('opentype');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'Besport';
            src: url('<?= APP_URL ?>/fonts/besport-font/besport.otf') format('opentype');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'Milonet';
            src: url('<?= APP_URL ?>/fonts/milonet-font/milonet-4nbvp.otf') format('opentype');
            font-weight: normal;
            font-style: normal;
        }
        @font-face {
            font-family: 'Brays';
            src: url('<?= APP_URL ?>/fonts/brays-font/brays-vnm0o.otf') format('opentype');
            font-weight: normal;
            font-style: normal;
        }

        .poe-brand-text {
            font-family: 'Nevera', 'Casko', 'Besport', 'Milonet', 'Brays', 'Syncopate', sans-serif !important;
            font-weight: 800 !important;
            letter-spacing: 0.5px !important;
            text-transform: uppercase !important;
            font-size: 1.3rem !important;
            display: inline-flex !important;
            align-items: center !important;
            color: #ffffff !important;
        }
        .poe-brand-highlight {
            color: #60a5fa !important;
            font-weight: 800 !important;
        }
    </style>
    <?php if (isset($_SESSION['user_id'])): ?>
        <style>
            .sidebar {
                background: linear-gradient(to left, #090d16 0%, #1b3b8f 100%) !important;
                border-right: none !important;
            }
            .sidebar .sidebar-header {
                color: white !important;
                border-bottom: 1px solid rgba(255,255,255,0.15) !important;
            }
            .sidebar .nav-group-title {
                color: rgba(255,255,255,0.65) !important;
                font-weight: 600 !important;
                letter-spacing: 0.05em !important;
            }
            .sidebar .nav-item {
                color: rgba(255,255,255,0.85) !important;
            }
            .sidebar .nav-item:hover, .sidebar .nav-item.active {
                background: rgba(255,255,255,0.15) !important;
                color: white !important;
            }
            .sidebar .nav-item i {
                color: rgba(255,255,255,0.85) !important;
            }
            .sidebar .nav-item:hover i, .sidebar .nav-item.active i {
                color: white !important;
            }
            .top-bar {
                background: linear-gradient(to right, #090d16 0%, #1b3b8f 100%) !important;
                border-bottom: none !important;
                color: white !important;
            }
            .top-bar .nav-toggle {
                color: white !important;
            }
        </style>
    <?php endif; ?>
</head>

<body>
    <!-- Toast Notification -->
    <?php if (isset($_SESSION['flash_success']) || isset($_SESSION['flash_error'])): ?>
        <div id="toast"
            style="position: fixed; top: 20px; right: 20px; z-index: 2000; background: white; padding: 15px 25px; border-radius: 8px; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1); border-left: 5px solid <?= isset($_SESSION['flash_success']) ? '#22c55e' : '#ef4444' ?>; display: flex; align-items: center; justify-content: space-between; min-width: 300px; animation: slideIn 0.3s ease-out;">
            <span style="margin-right: 20px; font-weight: 500;">
                <?= $_SESSION['flash_success'] ?? $_SESSION['flash_error'] ?>
            </span>
            <button onclick="document.getElementById('toast').remove()"
                style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: #94a3b8;">&times;</button>
        </div>
        <script src="<?= APP_URL ?>/js/toast.js"></script>
        
        <?php
        unset($_SESSION['flash_success']);
        unset($_SESSION['flash_error']);
    endif;
    ?>

    <?php
    // Fetch System Settings
    if (!isset($systemSettings)) {
        $instModelHeader = new \App\Models\InstitutionModel();
        $systemSettings = $instModelHeader->getInstitutionDetails();
    }
    $systemName = $systemSettings['system_name'] ?? 'CBET POE System';
    $logoPath = $systemSettings['logo_path'] ?? null;
    ?>

    <?php if (!isset($_SESSION['user_id'])): ?>
        <!-- GUEST LAYOUT (Top Nav) -->
        <nav class="guest-nav">
            <div class="container nav-wrapper" style="padding-top: 0; padding-bottom: 0; display: flex; justify-content: space-between; align-items: center;">
                <a href="<?= APP_URL ?>" class="logo" style="display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 1.3rem; text-decoration: none;">
                    <?php if ($logoPath): ?>
                        <img src="<?= APP_URL . $logoPath ?>" alt="Logo"
                            style="height: 36px; width: auto; object-fit: contain;">
                    <?php endif; ?>
                    <span class="poe-brand-text">poe<span class="poe-brand-highlight">point</span></span>
                </a>
                <div class="nav-links" style="display: flex; align-items: center; gap: 25px;">
                    <a href="<?= APP_URL ?>/" class="hidden-mobile">Home</a>
                    <a href="<?= APP_URL ?>/#cbet-framework" class="hidden-mobile">CBET Framework</a>
                    <a href="<?= APP_URL ?>/#contact-us" class="hidden-mobile">Contact Us</a>
                    <a href="<?= APP_URL ?>/login" style="background: var(--primary); color: white; padding: 10px 20px; border-radius: 8px; font-weight: 600; text-decoration: none; transition: background 0.2s;" onmouseover="this.style.background='var(--primary-dark, #1d4ed8)'" onmouseout="this.style.background='var(--primary)'">Portal Access</a>
                </div>
            </div>
        </nav>
        <main style="flex: 1;">

        <?php else: ?>
            <!-- LOGGED IN SIDEBAR LAYOUT -->
            <div class="sidebar-overlay" onclick="toggleSidebar()" id="sidebarOverlay"></div>
            <div class="app-layout">
                <aside class="sidebar" id="sidebar">
                    <div class="sidebar-header">
                        <?php if ($logoPath): ?>
                            <img src="<?= APP_URL . $logoPath ?>" alt="Logo"
                                style="height: 28px; width: auto; object-fit: contain;">
                        <?php endif; ?>
                        <span class="poe-brand-text">poe<span class="poe-brand-highlight">point</span></span>
                    </div>

                    <div class="sidebar-nav">
                        <!-- Core platform links -->
                        <div class="nav-group">
                            <div class="nav-group-title">Main</div>
                            <a href="<?= APP_URL ?>/dashboard" class="nav-item"><i data-feather="pie-chart" style="width: 18px; height: 18px; margin-right: 10px;"></i> Dashboard</a>
                        </div>

                        <!-- Core Admin Management features -->
                        <?php if ($_SESSION['role'] === 'Admin'): ?>
                            <div class="nav-group">
                                <div class="nav-group-title">Management</div>
                                <a href="<?= APP_URL ?>/institution" class="nav-item"><i data-feather="briefcase" style="width: 18px; height: 18px; margin-right: 10px;"></i> Institution</a>
                                <a href="<?= APP_URL ?>/academic" class="nav-item"><i data-feather="book" style="width: 18px; height: 18px; margin-right: 10px;"></i> Academic / Classes</a>
                                <a href="<?= APP_URL ?>/users" class="nav-item"><i data-feather="users" style="width: 18px; height: 18px; margin-right: 10px;"></i> Users & Roles</a>
                            </div>
                        <?php endif; ?>

                        <!-- Dynamic Module Navigation Groups -->
                        <?php
                        $moduleMenus = \App\Core\ModuleManager::getActiveMenus($_SESSION['role']);
                        if (!empty($moduleMenus)):
                        ?>
                            <div class="nav-group">
                                <div class="nav-group-title">Features</div>
                                <?php foreach ($moduleMenus as $menu): ?>
                                    <a href="<?= APP_URL . $menu['url'] ?>" class="nav-item">
                                        <i data-feather="<?= $menu['icon'] ?>" style="width: 18px; height: 18px; margin-right: 10px;"></i>
                                        <?= htmlspecialchars($menu['label']) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div style="margin-top: auto; border-top: 1px solid #334155; padding-top: 10px;">
                            <a href="<?= APP_URL ?>/logout" class="nav-item" style="color: #f87171;"><i data-feather="log-out" style="width: 18px; height: 18px; margin-right: 10px;"></i> Logout</a>
                        </div>
                    </div>
                </aside>

                <div class="main-content">
                    <!-- Top Bar for Logged In User -->
                    <header class="top-bar">
                        <button class="nav-toggle" onclick="toggleSidebar()">
                            <i data-feather="menu"></i>
                        </button>
                        <div class="hidden-xs" style="font-weight: 600; font-size: 1.1rem; color: white; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding: 0 10px;">
                            <?= $title ?? 'Dashboard' ?>
                        </div>
                        <div style="display: flex; align-items: center; gap: 15px; margin-left: auto;">
                            <span style="font-size: 0.9rem; color: rgba(255,255,255,0.9); display: flex; align-items: center; gap: 8px;">
                                <span style="display: inline-block; max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= htmlspecialchars($_SESSION['name'] ?? 'User') ?></span>
                                <span class="badge hidden-mobile" style="background: rgba(255,255,255,0.25); color: white;">
                                    <?= $_SESSION['role'] ?? 'Guest' ?>
                                </span>
                            </span>
                        </div>
                    </header>

                    <?php
                    // Determine active tab
                    $scriptName = dirname($_SERVER['SCRIPT_NAME']);
                    $requestUri = $_SERVER['REQUEST_URI'];
                    if ($scriptName !== '/' && $scriptName !== '\\') {
                        $requestUri = str_replace($scriptName, '', $requestUri);
                    }
                    $requestUri = '/' . trim($requestUri, '/');
                    if (strpos($requestUri, '?') !== false) {
                        $requestUri = substr($requestUri, 0, strpos($requestUri, '?'));
                    }

                    $isAdminOrHod = isset($_SESSION['role']) && ($_SESSION['role'] === 'Admin' || $_SESSION['role'] === 'HOD');
                    $adminRoutes = ['/dashboard', '/users', '/academic', '/institution'];
                    $isCurrentAdminRoute = false;
                    foreach ($adminRoutes as $ar) {
                        if ($requestUri === $ar || strpos($requestUri, $ar . '/') === 0) {
                            $isCurrentAdminRoute = true;
                            break;
                        }
                    }
                    ?>

                    <?php if ($isAdminOrHod && $isCurrentAdminRoute): ?>
                        <div class="admin-subnav-container">
                            <div class="admin-subnav">
                                <a href="<?= APP_URL ?>/dashboard" class="subnav-item <?= ($requestUri === '/dashboard') ? 'active' : '' ?>">
                                    <i data-feather="pie-chart"></i> Overview
                                </a>
                                <a href="<?= APP_URL ?>/users" class="subnav-item <?= (strpos($requestUri, '/users') === 0) ? 'active' : '' ?>">
                                    <i data-feather="users"></i> User Directory
                                </a>
                                <a href="<?= APP_URL ?>/academic" class="subnav-item <?= (strpos($requestUri, '/academic') === 0) ? 'active' : '' ?>">
                                    <i data-feather="book-open"></i> Cohorts & Classes
                                </a>
                                <a href="<?= APP_URL ?>/institution" class="subnav-item <?= (strpos($requestUri, '/institution') === 0) ? 'active' : '' ?>">
                                    <i data-feather="settings"></i> Institution Setup
                                </a>
                            </div>
                        </div>

                        <style>
                            .admin-subnav-container {
                                background: var(--bg-card);
                                border-bottom: 1px solid var(--border-color);
                                padding: 0 32px;
                                display: flex;
                                align-items: center;
                            }
                            .admin-subnav {
                                display: flex;
                                gap: 24px;
                            }
                            .subnav-item {
                                display: inline-flex;
                                align-items: center;
                                gap: 8px;
                                padding: 16px 4px;
                                color: var(--text-muted);
                                font-size: 0.95rem;
                                font-weight: 500;
                                border-bottom: 2px solid transparent;
                                transition: all 0.2s ease;
                                position: relative;
                                text-decoration: none;
                            }
                            .subnav-item:hover {
                                color: var(--primary);
                            }
                            .subnav-item i {
                                width: 16px;
                                height: 16px;
                            }
                            .subnav-item.active {
                                color: var(--primary);
                                font-weight: 600;
                                border-bottom: 2px solid var(--primary);
                            }
                            @media (max-width: 768px) {
                                .admin-subnav-container {
                                    padding: 0 16px;
                                    overflow-x: auto;
                                    -webkit-overflow-scrolling: touch;
                                }
                                .admin-subnav {
                                    gap: 16px;
                                }
                                .subnav-item {
                                    padding: 12px 2px;
                                    font-size: 0.9rem;
                                    white-space: nowrap;
                                }
                            }
                        </style>
                    <?php endif; ?>

                    <main style="flex: 1; padding-bottom: 40px;" class="container">

                        <script src="<?= APP_URL ?>/js/sidebar.js"></script>
                    <?php endif; ?>

