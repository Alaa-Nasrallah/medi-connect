<?php
if (!isset($doctor_name)) {
    $doctor_name = $_SESSION['user_name'] ?? 'Doctor';
}

$doctor_active_page = $doctor_active_page ?? '';

$doctor_menu_items = [
    ['id' => 'dashboard',       'href' => 'dashboard.php',       'icon' => '📊', 'label' => 'Dashboard'],
    ['id' => 'patient-records', 'href' => 'patient-records.php', 'icon' => '📋', 'label' => 'Patient Records'],
    ['id' => 'add-notes',       'href' => 'add-notes.php',       'icon' => '📝', 'label' => 'Add Notes'],
    ['id' => 'appointments',    'href' => 'appointments.php',    'icon' => '🗓️', 'label' => 'Appointments'],
    ['id' => 'edit_profile',    'href' => 'edit_profile.php',    'icon' => '✏️', 'label' => 'Edit Profile'],
    ['id' => 'profile',         'href' => 'profile.php',         'icon' => '👤', 'label' => 'Profile'],
];
?>
<aside class="sidebar">
    <div class="sidebar-header doctor">
        <h2>🩺 Medi-Connect</h2>
        <p>Dr. <?php echo htmlspecialchars($doctor_name); ?></p>
    </div>
    <nav class="sidebar-menu">
        <?php foreach ($doctor_menu_items as $item): ?>
            <a href="<?php echo htmlspecialchars($item['href']); ?>"
               class="menu-item<?php echo $doctor_active_page === $item['id'] ? ' active' : ''; ?>">
                <span class="icon"><?php echo $item['icon']; ?></span>
                <span><?php echo htmlspecialchars($item['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
