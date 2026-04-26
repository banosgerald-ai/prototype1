<?php
/**
 * Shared sidebar partial for Super Admin pages.
 * Suggested location long-term: superadmin/views/partials/sidebar.php
 */
function renderSuperAdminSidebar(string $activePage, ?int $viewPageantId = null): void
{
    $viewLink = $viewPageantId
        ? 'view-pageant.php?pageant_id=' . $viewPageantId
        : 'pageants.php';
    ?>
    <aside class="sa-sidebar">
      <div>
        <h2 class="sa-logo">Crown Score</h2>
        <div class="sa-subtitle">Super Admin</div>
      </div>
      <nav class="nav flex-column gap-2 mt-4">
        <a class="sa-link <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>" href="dashboard.php">Dashboard</a>
        <a class="sa-link <?php echo $activePage === 'organizers' ? 'active' : ''; ?>" href="organizers.php">Organizers</a>
        <a class="sa-link <?php echo $activePage === 'pageants' ? 'active' : ''; ?>" href="pageants.php">Pageants</a>
        <a class="sa-link <?php echo $activePage === 'view-pageant' ? 'active' : ''; ?>" href="<?php echo htmlspecialchars($viewLink); ?>">View Pageant</a>
        <a class="sa-link logout mt-3" href="logout.php">Logout</a>
      </nav>
    </aside>
    <?php
}
?>