<!DOCTYPE html>
<?php
// index.php — TabangTa Main Entry
require_once __DIR__ . '/includes/config.php';

$user = null;
$categories = []; // Initialize categories array

if (isLoggedIn()) {
    $pdo = getDB();
    
    // 1. Fetch User Data
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    // 2. FETCH CATEGORIES (This was missing!)
    try {
        $categories = $pdo->query("SELECT id, name, icon FROM categories ORDER BY name")->fetchAll();
    } catch (Exception $e) {
        $categories = []; // Fallback to empty if table doesn't exist
    }
}

$isGuest = !$user;
$isAdmin = ($user && $user['role'] === 'admin');
$isMember = ($user && $user['role'] !== 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TabangTa — Community Platform</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<!-- Pass PHP Data to JS (Updated to include categories) -->
<script id="userMeta" type="application/json">
    <?php echo json_encode([
        'user' => $user ? [
            'id' => (int)$user['id'],
            'name' => $user['full_name'],
            'role' => $user['role']
        ] : null,
        'categories' => $categories // This sends the categories to app.js
    ]); ?>
</script>

<div class="app-wrapper">

    <!-- 1. TOP HEADER -->
    <header class="top-header">
        <div class="brand">
            <div class="brand-logo">🤝</div>
            <span>TabangTa</span>
        </div>

        <div class="header-actions">
            <?php if ($isGuest): ?>
                <button class="btn btn-outline btn-sm" id="guestLoginBtn">Login</button>
                <button class="btn btn-primary btn-sm" id="guestRegisterBtn">Join</button>
            <?php else: ?>
                <button class="btn-icon" title="Notifications">🔔</button>
                <button class="btn-icon" onclick="switchView('messages')" title="Messages">✉️ <span id="msgBadge" class="notif-badge hidden">0</span></button>
                
                <div class="user-chip" onclick="switchView('profile')">
                    <div class="avatar"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
                    <span class="name"><?php echo htmlspecialchars($user['full_name']); ?></span>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($isGuest): ?>
        <!-- 2. GUEST VIEW (Same as before) -->
        <section class="hero">
            <h1>Bayanihan Lives Here 🤝</h1>
            <p>Your barangay community platform. Join us to help or find assistance.</p>
            <div class="hero-btns">
                <button class="btn btn-outline" id="heroLoginBtn">Login</button>
                <button class="btn btn-accent" id="heroJoinBtn">Join Community →</button>
            </div>
        </section>
        <div class="public-container" style="max-width:720px; margin:auto; padding:20px;">
            <div id="feedList"><div class="spinner"></div></div>
        </div>

    <?php else: ?>
        <!-- 3. MAIN APP VIEW -->
        <div class="main-layout">
            
            <!-- SIDEBAR (With Profile Card) -->
            <aside class="sidebar">
                <div class="sidebar-profile" style="text-align: center; padding: 20px 10px; border-bottom: 1px solid var(--border); margin-bottom: 15px;">
                    <div class="avatar-large" style="width: 70px; height: 70px; background: var(--primary); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: bold; margin: 0 auto 10px; border: 3px solid #eee; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
                        <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                    </div>
                    <h3 style="font-size: 16px; margin: 0; color: var(--text-main);"><?php echo htmlspecialchars($user['full_name']); ?></h3>
                    <div class="points-badge" style="background: #fff3e0; color: #f97316; padding: 5px 15px; border-radius: 20px; font-weight: 700; font-size: 13px; display: inline-block; margin-top: 10px;">
                        ⭐ <?php echo number_format($user['help_points']); ?> Points
                    </div>
                </div>

                <nav>
                    <?php if ($isAdmin): ?>
                        <div class="sidebar-item active" data-view="admin"><span class="icon">📊</span> Overview</div>
                        <div class="sidebar-item" data-view="feed"><span class="icon">🏘️</span> Community Feed</div>
                        <div class="sidebar-item" onclick="loadUserManagement()"><span class="icon">👥</span> Users</div>
                        <div class="sidebar-item" onclick="loadCategoryManager()"><span class="icon">🏷️</span> Categories</div>
                    <?php else: ?>
                        <div class="sidebar-item active" data-view="feed"><span class="icon">🏘️</span> Community Feed</div>
                        <div class="sidebar-item" data-view="activity"><span class="icon">📋</span> My Activity</div>
                        <div class="sidebar-item" data-view="messages"><span class="icon">✉️</span> Messages</div>
                        <div class="sidebar-item" data-view="profile"><span class="icon">👤</span> Impact Profile</div>
                    <?php endif; ?>
                    <div class="sidebar-divider"></div>
                    <div class="sidebar-item" onclick="handleLogout()" style="color:#ef4444"><span class="icon">🚪</span> Logout</div>
                </nav>
            </aside>

            <!-- MAIN CONTENT AREA -->
            <main class="feed-area">
                <div data-panel="feed">
                    <div class="feed-header">
                        <div class="welcome-text">Hello, <?php echo htmlspecialchars(explode(' ', $user['full_name'])[0]); ?> 👋</div>
                    </div>
                    <div class="search-bar">
                        <span class="search-icon">🔍</span>
                        <input type="text" id="searchInput" placeholder="Search food, medicine, transport...">
                    </div>
                    <div id="feedList"></div>
                </div>

                <!-- Other Panels -->
                <div data-panel="activity" class="hidden"></div>
                <div data-panel="messages" class="hidden"></div>
                <div data-panel="profile" class="hidden"></div>
                <?php if ($isAdmin): ?><div data-panel="admin" class="hidden"></div><?php endif; ?>
            </main>
        </div>

        <!-- Floating Action Button -->
        <div class="fab-container">
            <button class="fab" id="fabBtn" title="Post a Need">+</button>
        </div>
    <?php endif; ?>

</div>

<script src="js/app.js"></script>
</body>
</html>