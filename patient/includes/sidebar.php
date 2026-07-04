<?php
if (!isset($patient_name)) {
    $patient_name = $_SESSION['user_name'] ?? 'Patient';
}

$patient_active_page = $patient_active_page ?? '';
$patient_base = $patient_base ?? '';

$patient_menu_items = [
    ['id' => 'dashboard',           'href' => 'dashboard.php',           'icon' => '📊', 'label' => 'Dashboard'],
    ['id' => 'medical-records',     'href' => 'medical-records.php',     'icon' => '📋', 'label' => 'Medical Records'],
    ['id' => 'upload-document',     'href' => 'upload-document.php',     'icon' => '📤', 'label' => 'Upload Document'],
    ['id' => 'health-readings',     'href' => 'health-readings.php',     'icon' => '❤️', 'label' => 'Health Readings'],
    ['id' => 'medications',         'href' => 'medications.php',         'icon' => '💊', 'label' => 'Medications'],
    ['id' => 'appointments',        'href' => 'appointments.php',        'icon' => '📅', 'label' => 'Medical Visits'],
    ['id' => 'share-records',       'href' => 'share-records.php',       'icon' => '🔗', 'label' => 'Share Records'],
    ['id' => 'book-appointment',    'href' => 'book-appointment.php',    'icon' => '🗓️', 'label' => 'Book Appointment'],
    ['id' => 'profile',             'href' => 'profile.php',             'icon' => '👤', 'label' => 'Profile'],
];
?>
<aside class="sidebar">
    <div class="sidebar-header patient">
        <h2>🏥 Medi-Connect</h2>
        <p>Welcome, <?php echo htmlspecialchars($patient_name); ?></p>
    </div>
    <nav class="sidebar-menu">
        <?php foreach ($patient_menu_items as $item): ?>
            <a href="<?php echo htmlspecialchars($patient_base . $item['href']); ?>"
               class="menu-item<?php echo $patient_active_page === $item['id'] ? ' active' : ''; ?>">
                <span class="icon"><?php echo $item['icon']; ?></span>
                <span><?php echo htmlspecialchars($item['label']); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
