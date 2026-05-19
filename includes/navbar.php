<?php
$current = isset($currentPage) ? $currentPage : '';
?>
<nav class="navbar">
    <?php if (in_array($current, ['pets', 'adoption', 'donate'])): ?>
        <a href="/pet-management/adoption/index.php" class="<?php echo $current === 'donate' ? 'active' : ''; ?>">Donate</a>
        <a href="/pet-management/adoption/pets.php" class="<?php echo $current === 'pets' ? 'active' : ''; ?>">Pets</a>
        <a href="/pet-management/adoption/records.php" class="<?php echo $current === 'adoption' ? 'active' : ''; ?>">Adoption</a>
        <a href="/pet-management/dashboard.php">Home</a>
    <?php else: ?>
        <a href="/pet-management/veterinary/index.php" class="<?php echo $current === 'appointment' ? 'active' : ''; ?>">Appointment</a>
        <a href="/pet-management/veterinary/appointments.php" class="<?php echo $current === 'appointments' ? 'active' : ''; ?>">Appointments</a>
        <a href="/pet-management/veterinary/doctors.php" class="<?php echo $current === 'doctors' ? 'active' : ''; ?>">Doctors</a>
        <a href="/pet-management/veterinary/medicines.php" class="<?php echo $current === 'medicines' ? 'active' : ''; ?>">Medicines</a>
        <a href="/pet-management/dashboard.php">Home</a>
    <?php endif; ?>
    <a href="/pet-management/logout.php" class="logout-btn">Logout</a>
</nav>

<?php if ($flash): ?>
    <div class="flash flash-<?php echo sanitize($flash['type']); ?>">
        <?php echo sanitize($flash['message']); ?>
    </div>
<?php endif; ?>
