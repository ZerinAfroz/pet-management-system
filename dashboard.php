<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/dashboard_stats.php';
requireLogin();

$stats = getDashboardStats($DbConnect);

$pageTitle = 'Dashboard - Pet Management';
$currentPage = 'dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<div class="dashboard-wrapper">
    <div class="dashboard-hero">
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <h1>Welcome back, <?php echo sanitize($_SESSION['username']); ?>!</h1>
            <p>Here's what's happening with your pets today</p>
            <div class="hero-date"><?php echo date('l, F j, Y'); ?></div>
        </div>
    </div>

    <div class="container">
        <div class="stats-grid">
            <a href="/pet-management/adoption/pets.php" class="stat-card stat-gradient-1">
                <div class="stat-bg-icon">🐾</div>
                <div class="stat-content">
                    <div class="stat-icon">🐾</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo (int)$stats['total_pets']; ?></div>
                        <div class="stat-label">Total Pets</div>
                    </div>
                </div>
                <div class="stat-arrow">→</div>
            </a>
            <a href="/pet-management/adoption/pets.php?status=available" class="stat-card stat-gradient-2">
                <div class="stat-bg-icon">✨</div>
                <div class="stat-content">
                    <div class="stat-icon">✅</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo (int)$stats['available_pets']; ?></div>
                        <div class="stat-label">Available</div>
                    </div>
                </div>
                <div class="stat-arrow">→</div>
            </a>
            <a href="/pet-management/adoption/records.php" class="stat-card stat-gradient-3">
                <div class="stat-bg-icon">🏠</div>
                <div class="stat-content">
                    <div class="stat-icon">🏠</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo (int)$stats['adopted_pets']; ?></div>
                        <div class="stat-label">Adopted</div>
                    </div>
                </div>
                <div class="stat-arrow">→</div>
            </a>
            <a href="/pet-management/veterinary/appointments.php" class="stat-card stat-gradient-4">
                <div class="stat-bg-icon">📅</div>
                <div class="stat-content">
                    <div class="stat-icon">📅</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo (int)$stats['upcoming_appointments']; ?></div>
                        <div class="stat-label">Appointments</div>
                    </div>
                </div>
                <div class="stat-arrow">→</div>
            </a>
            <a href="/pet-management/veterinary/doctors.php" class="stat-card stat-gradient-5">
                <div class="stat-bg-icon">👨‍⚕️</div>
                <div class="stat-content">
                    <div class="stat-icon">👨‍⚕️</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo (int)$stats['total_doctors']; ?></div>
                        <div class="stat-label">Doctors</div>
                    </div>
                </div>
                <div class="stat-arrow">→</div>
            </a>
            <a href="/pet-management/veterinary/medicines.php" class="stat-card stat-gradient-6">
                <div class="stat-bg-icon">💊</div>
                <div class="stat-content">
                    <div class="stat-icon">💊</div>
                    <div class="stat-info">
                        <div class="stat-number"><?php echo (int)$stats['total_medicines']; ?></div>
                        <div class="stat-label">Medicines</div>
                    </div>
                </div>
                <div class="stat-arrow">→</div>
            </a>
        </div>

        <div class="dashboard-grid">
            <div class="activity-card">
                <div class="activity-header">
                    <div class="activity-title">
                        <span class="activity-icon">🎉</span>
                        <h2>Recent Adoptions</h2>
                    </div>
                    <a href="/pet-management/adoption/records.php" class="view-all">View All →</a>
                </div>
                <?php if (!empty($stats['recent_adoptions'])): ?>
                    <div class="activity-list">
                        <?php foreach ($stats['recent_adoptions'] as $adoption): ?>
                            <div class="activity-item">
                                <div class="activity-avatar">🐾</div>
                                <div class="activity-details">
                                    <div class="activity-name"><?php echo sanitize($adoption['PetName']); ?></div>
                                    <div class="activity-desc">Adopted by <?php echo sanitize($adoption['AdopterName']); ?></div>
                                </div>
                                <div class="activity-time"><?php echo date('M j', strtotime($adoption['AdoptionDate'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">🐾</div>
                        <p>No adoptions yet</p>
                    </div>
                <?php endif; ?>
            </div>

            <div class="activity-card">
                <div class="activity-header">
                    <div class="activity-title">
                        <span class="activity-icon">📋</span>
                        <h2>Upcoming Appointments</h2>
                    </div>
                    <a href="/pet-management/veterinary/appointments.php" class="view-all">View All →</a>
                </div>
                <?php if (!empty($stats['upcoming_appointments_list'])): ?>
                    <div class="activity-list">
                        <?php foreach ($stats['upcoming_appointments_list'] as $appt): ?>
                            <div class="activity-item">
                                <div class="activity-avatar activity-avatar-blue">🏥</div>
                                <div class="activity-details">
                                    <div class="activity-name"><?php echo sanitize($appt['PetName']); ?></div>
                                    <div class="activity-desc">Dr. <?php echo sanitize(str_replace('Dr. ', '', $appt['DoctorName'])); ?></div>
                                </div>
                                <div class="activity-time activity-time-blue"><?php echo date('M j', strtotime($appt['Date'])); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <div class="empty-icon">📅</div>
                        <p>No upcoming appointments</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="quick-actions">
            <h2 class="section-title">Quick Actions</h2>
            <div class="actions-grid">
                <?php if (hasRole(['admin', 'staff'])): ?>
                    <a href="/pet-management/veterinary/index.php" class="action-card">
                        <div class="action-icon action-icon-purple">🏥</div>
                        <div class="action-label">Book Appointment</div>
                    </a>
                    <a href="/pet-management/adoption/index.php" class="action-card">
                        <div class="action-icon action-icon-green">🐕</div>
                        <div class="action-label">Donate Pet</div>
                    </a>
                    <a href="/pet-management/adoption/pets.php" class="action-card">
                        <div class="action-icon action-icon-orange">📋</div>
                        <div class="action-label">Manage Pets</div>
                    </a>
                    <a href="/pet-management/veterinary/doctors.php" class="action-card">
                        <div class="action-icon action-icon-blue">👨‍⚕️</div>
                        <div class="action-label">Manage Doctors</div>
                    </a>
                    <a href="/pet-management/veterinary/medicines.php" class="action-card">
                        <div class="action-icon action-icon-red">💊</div>
                        <div class="action-label">Manage Medicines</div>
                    </a>
                <?php else: ?>
                    <a href="/pet-management/adoption/pets.php" class="action-card">
                        <div class="action-icon action-icon-orange">🐾</div>
                        <div class="action-label">Browse Pets</div>
                    </a>
                    <a href="/pet-management/veterinary/index.php" class="action-card">
                        <div class="action-icon action-icon-purple">📅</div>
                        <div class="action-label">Book Appointment</div>
                    </a>
                    <a href="/pet-management/adoption/records.php" class="action-card">
                        <div class="action-icon action-icon-green">📋</div>
                        <div class="action-label">My Adoptions</div>
                    </a>
                    <a href="/pet-management/veterinary/appointments.php" class="action-card">
                        <div class="action-icon action-icon-blue">📅</div>
                        <div class="action-label">My Appointments</div>
                    </a>
                <?php endif; ?>
                
                <?php if (hasRole('admin')): ?>
                    <a href="/pet-management/admin/users.php" class="action-card">
                        <div class="action-icon action-icon-dark">👥</div>
                        <div class="action-label">Manage Users</div>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
