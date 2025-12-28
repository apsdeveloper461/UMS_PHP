<?php
/**
 * UMS - Student Header Component
 * Common header for all student pages
 */
$headerUserName = $_SESSION['user_name'] ?? 'Student';
$headerUserEmail = $_SESSION['email'] ?? 'student@ums.edu';
?>
<header class="admin-header">
    <div class="header-left">
        <button class="mobile-toggle" onclick="toggleSidebar()">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="4" x2="20" y1="12" y2="12"/>
                <line x1="4" x2="20" y1="6" y2="6"/>
                <line x1="4" x2="20" y1="18" y2="18"/>
            </svg>
        </button>
        <h2 class="header-title"><?php echo htmlspecialchars($pageTitle ?? 'Student Panel'); ?></h2>
    </div>
    
    <div class="header-right">
        <a href="settings.php" class="header-user">
            <div class="header-user-avatar">
                <?php echo strtoupper(substr($headerUserName, 0, 1)); ?>
            </div>
            <div class="header-user-info">
                <span class="header-user-name"><?php echo htmlspecialchars($headerUserName); ?></span>
                <span class="header-user-role">Student</span>
            </div>
        </a>
        <a href="../api/auth/logout.php" class="header-logout" title="Logout">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" x2="9" y1="12" y2="12"/>
            </svg>
        </a>
    </div>
</header>

<style>
/* Admin Header Styles */
.admin-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem 1.5rem;
    background: white;
    border-bottom: 1px solid var(--border-color);
    position: sticky;
    top: 0;
    z-index: 50;
}

.header-left {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.mobile-toggle {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    padding: 0.5rem;
    color: var(--text-secondary);
}

.header-title {
    font-size: 1.25rem;
    font-weight: 600;
    margin: 0;
    color: var(--text-primary);
}

.header-right {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.header-user {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    text-decoration: none;
    color: inherit;
    padding: 0.5rem;
    border-radius: 8px;
    transition: background 0.2s ease;
}

.header-user:hover {
    background: var(--bg-secondary);
}

.header-user-avatar {
    width: 36px;
    height: 36px;
    background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    font-size: 0.9rem;
}

.header-user-info {
    display: flex;
    flex-direction: column;
}

.header-user-name {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--text-primary);
}

.header-user-role {
    font-size: 0.7rem;
    color: var(--text-secondary);
}

.header-logout {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    color: var(--text-secondary);
    transition: all 0.2s ease;
}

.header-logout:hover {
    background: #fee2e2;
    color: #dc2626;
}

@media (max-width: 992px) {
    .mobile-toggle {
        display: flex;
    }
    
    .header-user-info {
        display: none;
    }
}
</style>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    sidebar.classList.toggle('active');
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.querySelector('.mobile-toggle');
    
    if (window.innerWidth <= 992 && 
        !sidebar.contains(e.target) && 
        !toggle.contains(e.target) && 
        sidebar.classList.contains('active')) {
        sidebar.classList.remove('active');
    }
});
</script>
