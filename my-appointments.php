<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

if (isAdmin()) {
    header('Location: admin/appointments.php');
    exit();
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT full_name, student_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch all bookings for this student
$bookings = $conn->prepare("
    SELECT ab.*, ap.slot_date, ap.start_time, ap.end_time, ap.notes AS slot_notes
    FROM appointment_bookings ab
    JOIN appointment_slots ap ON ab.slot_id = ap.id
    WHERE ab.user_id = ?
    ORDER BY ap.slot_date DESC, ap.start_time DESC
");
$bookings->execute([$user_id]);
$bookings_list = $bookings->fetchAll(PDO::FETCH_ASSOC);

$badge = ['Pending'=>'warning','Confirmed'=>'success','Cancelled'=>'secondary','Completed'=>'info'];
$icon  = ['Pending'=>'fa-hourglass-half','Confirmed'=>'fa-check-circle','Cancelled'=>'fa-times-circle','Completed'=>'fa-flag-checkered'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - EdUCRequest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-university"></i> EdUCRequest</h2>
            <p>UC Student Assistance Hub</p>
            <p style="font-size: 0.9rem; color: #f9a826; font-weight: 500; margin-top: 10px;"><?php echo htmlspecialchars($user_data['full_name']); ?> (<?php echo htmlspecialchars($user_data['student_id']); ?>)</p>
        </div>
        <div class="nav-links">
            <a href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
            <a href="request-document.php"><i class="fas fa-file-alt"></i> Request Document</a>
            <a href="my-requests.php"><i class="fas fa-list-alt"></i> My Requests</a>
            <a href="apply-scholarship.php"><i class="fas fa-graduation-cap"></i> Apply Scholarship</a>
            <a href="my-applications.php"><i class="fas fa-clipboard-list"></i> My Applications</a>
            <a href="appointments.php"><i class="fas fa-calendar-check"></i> Book Appointment</a>
            <a href="my-appointments.php" class="active"><i class="fas fa-calendar-alt"></i> My Appointments</a>
            <a href="queue.php"><i class="fas fa-ticket-alt"></i> Queue Number</a>
        </div>
        <div class="logout-section">
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>

    <div class="main-content">
        <div class="container-fluid">
            <?php include 'includes/notifications.php'; ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="mb-1"><i class="fas fa-calendar-alt text-primary me-2"></i> My Appointments</h2>
                    <p class="text-muted mb-0">Track all your booked appointments and their status.</p>
                </div>
                <a href="appointments.php" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Book New Slot
                </a>
            </div>

            <?php if(empty($bookings_list)): ?>
            <div class="card" style="border-radius: 16px; border: none; box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
                <div class="card-body text-center py-5 text-muted">
                    <i class="fas fa-calendar-times fa-3x mb-3"></i>
                    <h5>No Appointments Yet</h5>
                    <p>You haven't booked any appointments. <a href="appointments.php">Check available slots</a>.</p>
                </div>
            </div>
            <?php else: ?>
            <div class="card" style="border-radius: 16px; border: none; box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead style="background: #f8f9fa;">
                                <tr>
                                    <th class="ps-4 py-3">Date</th>
                                    <th class="py-3">Time Slot</th>
                                    <th class="py-3">Purpose</th>
                                    <th class="py-3">Status</th>
                                    <th class="py-3">Notes from Office</th>
                                    <th class="py-3">Booked</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach($bookings_list as $bk): ?>
                            <?php
                            $is_past = strtotime($bk['slot_date']) < strtotime('today');
                            ?>
                            <tr>
                                <td class="ps-4 py-3 fw-semibold">
                                    <?php echo date('M d, Y', strtotime($bk['slot_date'])); ?>
                                    <?php if($is_past && $bk['status'] !== 'Completed' && $bk['status'] !== 'Cancelled'): ?>
                                    <br><small class="text-muted">Past</small>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3">
                                    <?php echo date('h:i A', strtotime($bk['start_time'])); ?> â€“ <?php echo date('h:i A', strtotime($bk['end_time'])); ?>
                                    <?php if($bk['slot_notes']): ?>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($bk['slot_notes']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3"><?php echo htmlspecialchars($bk['purpose']); ?></td>
                                <td class="py-3">
                                    <span class="badge bg-<?php echo $badge[$bk['status']] ?? 'secondary'; ?> px-3 py-2">
                                        <i class="fas <?php echo $icon[$bk['status']] ?? 'fa-circle'; ?> me-1"></i>
                                        <?php echo $bk['status']; ?>
                                    </span>
                                </td>
                                <td class="py-3 text-muted" style="max-width: 200px;">
                                    <?php echo $bk['notes'] ? htmlspecialchars($bk['notes']) : '<span class="text-muted fst-italic">â€”</span>'; ?>
                                </td>
                                <td class="py-3">
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($bk['booked_at'])); ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Status Legend -->
            <div class="card mt-3" style="border-radius: 12px; border: none; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
                <div class="card-body py-3 px-4">
                    <strong class="text-muted me-3" style="font-size: 0.85rem;">STATUS GUIDE:</strong>
                    <span class="badge bg-warning me-2">Pending â€” Awaiting confirmation</span>
                    <span class="badge bg-success me-2">Confirmed â€” Your slot is reserved</span>
                    <span class="badge bg-info me-2">Completed â€” Visit done</span>
                    <span class="badge bg-secondary">Cancelled</span>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>