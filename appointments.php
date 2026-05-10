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

$error = '';
$success = '';

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_slot'])) {
    $slot_id = (int)$_POST['slot_id'];
    $purpose = trim(htmlspecialchars($_POST['purpose']));

    if (empty($purpose)) {
        $error = "Please provide a purpose for your appointment.";
    } else {
        // Check slot still has capacity and user hasn't already booked it
        $slot = $conn->prepare("SELECT * FROM appointment_slots WHERE id = ? AND slot_date >= CURDATE() AND booked_count < max_capacity");
        $slot->execute([$slot_id]);
        $slot_row = $slot->fetch(PDO::FETCH_ASSOC);

        if (!$slot_row) {
            $error = "This slot is no longer available.";
        } else {
            $check = $conn->prepare("SELECT id FROM appointment_bookings WHERE slot_id = ? AND user_id = ?");
            $check->execute([$slot_id, $user_id]);
            if ($check->fetch()) {
                $error = "You have already booked this slot.";
            } else {
                $conn->beginTransaction();
                try {
                    $ins = $conn->prepare("INSERT INTO appointment_bookings (slot_id, user_id, purpose) VALUES (?, ?, ?)");
                    $ins->execute([$slot_id, $user_id, $purpose]);

                    $upd = $conn->prepare("UPDATE appointment_slots SET booked_count = booked_count + 1 WHERE id = ?");
                    $upd->execute([$slot_id]);

                    $conn->commit();
                    $success = "Appointment booked! Please check <a href='my-appointments.php' class='alert-link'>My Appointments</a> for status updates.";
                } catch (Exception $e) {
                    $conn->rollBack();
                    $error = "Booking failed. Please try again.";
                }
            }
        }
    }
}

// Handle cancellation
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $booking_id = (int)$_GET['cancel'];
    $bk = $conn->prepare("SELECT ab.*, ap.slot_date FROM appointment_bookings ab JOIN appointment_slots ap ON ab.slot_id = ap.id WHERE ab.id = ? AND ab.user_id = ?");
    $bk->execute([$booking_id, $user_id]);
    $bk_row = $bk->fetch(PDO::FETCH_ASSOC);
    if ($bk_row && in_array($bk_row['status'], ['Pending','Confirmed'])) {
        $conn->beginTransaction();
        $conn->prepare("UPDATE appointment_bookings SET status='Cancelled' WHERE id = ?")->execute([$booking_id]);
        $conn->prepare("UPDATE appointment_slots SET booked_count = GREATEST(booked_count - 1, 0) WHERE id = ?")->execute([$bk_row['slot_id']]);
        $conn->commit();
        header('Location: appointments.php?cancelled=1');
        exit();
    }
}

if (isset($_GET['cancelled'])) $success = "Your appointment has been cancelled.";

// Fetch available slots (today and future, with remaining capacity)
$slots = $conn->prepare("
    SELECT s.*,
           (s.max_capacity - s.booked_count) AS remaining,
           (SELECT id FROM appointment_bookings WHERE slot_id = s.id AND user_id = ?) AS my_booking_id,
           (SELECT status FROM appointment_bookings WHERE slot_id = s.id AND user_id = ?) AS my_status
    FROM appointment_slots s
    WHERE s.slot_date >= CURDATE()
    ORDER BY s.slot_date ASC, s.start_time ASC
");
$slots->execute([$user_id, $user_id]);
$slots_list = $slots->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - EdUCRequest</title>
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
            <a href="appointments.php" class="active"><i class="fas fa-calendar-check"></i> Book Appointment</a>
            <a href="my-appointments.php"><i class="fas fa-calendar-alt"></i> My Appointments</a>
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
                    <h2 class="mb-1"><i class="fas fa-calendar-check text-primary me-2"></i> Book an Appointment</h2>
                    <p class="text-muted mb-0">Choose an available time slot at the Registrar & Accounting office.</p>
                </div>
                <a href="my-appointments.php" class="btn btn-outline-primary">
                    <i class="fas fa-list me-1"></i> My Appointments
                </a>
            </div>

            <?php if($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div>
            <?php endif; ?>

            <?php if(empty($slots_list)): ?>
            <div class="card" style="border-radius: 16px; border: none; box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
                <div class="card-body text-center py-5 text-muted">
                    <i class="fas fa-calendar-times fa-3x mb-3 text-muted"></i>
                    <h5>No Available Slots</h5>
                    <p>There are no appointment slots open at the moment. Please check back later.</p>
                </div>
            </div>
            <?php else: ?>

            <?php
            // Group slots by date
            $grouped = [];
            foreach ($slots_list as $s) {
                $grouped[$s['slot_date']][] = $s;
            }
            ?>

            <?php foreach($grouped as $date => $day_slots): ?>
            <div class="mb-4">
                <h5 class="mb-3" style="color: #1A2A6C; font-weight: 700;">
                    <i class="fas fa-calendar me-2 text-primary"></i>
                    <?php
                    $d = new DateTime($date);
                    $today = new DateTime('today');
                    $tomorrow = new DateTime('tomorrow');
                    if ($d == $today) echo 'Today â€” ';
                    elseif ($d == $tomorrow) echo 'Tomorrow â€” ';
                    echo $d->format('l, F j, Y');
                    ?>
                </h5>
                <div class="row">
                    <?php foreach($day_slots as $slot): ?>
                    <?php
                    $remaining = $slot['remaining'];
                    $already_booked = !empty($slot['my_booking_id']) && $slot['my_status'] !== 'Cancelled';
                    $full = $remaining <= 0 && !$already_booked;
                    ?>
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="card h-100" style="border-radius: 14px; border: 2px solid <?php echo $already_booked ? '#198754' : ($full ? '#dee2e6' : '#e7f3ff'); ?>; box-shadow: 0 2px 12px rgba(0,0,0,0.06);">
                            <div class="card-body p-4">
                                <!-- Time -->
                                <div class="d-flex align-items-center gap-3 mb-3">
                                    <div style="width: 48px; height: 48px; background: <?php echo $full ? '#f8f9fa' : '#e7f3ff'; ?>; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; color: <?php echo $full ? '#adb5bd' : '#0d6efd'; ?>;">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold" style="font-size: 1.1rem; color: #1A2A6C;">
                                            <?php echo date('h:i A', strtotime($slot['start_time'])); ?> â€“ <?php echo date('h:i A', strtotime($slot['end_time'])); ?>
                                        </div>
                                        <?php if($slot['notes']): ?>
                                        <small class="text-muted"><?php echo htmlspecialchars($slot['notes']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Capacity bar -->
                                <div class="mb-3">
                                    <?php $pct = $slot['max_capacity'] > 0 ? round(($slot['booked_count'] / $slot['max_capacity']) * 100) : 100; ?>
                                    <div class="d-flex justify-content-between mb-1">
                                        <small class="text-muted">Capacity</small>
                                        <small class="fw-semibold" style="color: <?php echo $remaining > 0 ? '#198754' : '#dc3545'; ?>;">
                                            <?php echo $remaining; ?> of <?php echo $slot['max_capacity']; ?> remaining
                                        </small>
                                    </div>
                                    <div class="progress" style="height: 8px; border-radius: 4px;">
                                        <div class="progress-bar" style="width: <?php echo $pct; ?>%; background: <?php echo $pct < 60 ? '#198754' : ($pct < 90 ? '#ffc107' : '#dc3545'); ?>; border-radius: 4px;"></div>
                                    </div>
                                </div>

                                <!-- Status / Action -->
                                <?php if($already_booked): ?>
                                <div class="d-flex gap-2 align-items-center">
                                    <?php
                                    $badge = ['Pending'=>'warning','Confirmed'=>'success','Cancelled'=>'secondary','Completed'=>'info'];
                                    ?>
                                    <span class="badge bg-<?php echo $badge[$slot['my_status']] ?? 'secondary'; ?> px-3 py-2">
                                        <i class="fas fa-check-circle me-1"></i><?php echo $slot['my_status']; ?>
                                    </span>
                                    <?php if(in_array($slot['my_status'], ['Pending','Confirmed'])): ?>
                                    <a href="appointments.php?cancel=<?php echo $slot['my_booking_id']; ?>"
                                       class="btn btn-sm btn-outline-danger ms-auto"
                                       onclick="return confirm('Cancel this appointment?')">
                                        <i class="fas fa-times me-1"></i>Cancel
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <?php elseif($full): ?>
                                <button class="btn btn-secondary btn-sm w-100" disabled>
                                    <i class="fas fa-ban me-1"></i> Fully Booked
                                </button>
                                <?php else: ?>
                                <button class="btn btn-primary btn-sm w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#bookModal"
                                        data-slot-id="<?php echo $slot['id']; ?>"
                                        data-slot-label="<?php echo htmlspecialchars(date('h:i A', strtotime($slot['start_time'])) . ' â€“ ' . date('h:i A', strtotime($slot['end_time'])) . ', ' . $d->format('M j, Y')); ?>">
                                    <i class="fas fa-calendar-plus me-1"></i> Book This Slot
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Booking Modal -->
    <div class="modal fade" id="bookModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content" style="border-radius: 16px; border: none;">
                <form method="POST" action="">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold"><i class="fas fa-calendar-plus text-primary me-2"></i> Confirm Booking</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body px-4">
                        <p class="text-muted mb-3" id="slotLabel"></p>
                        <input type="hidden" name="slot_id" id="modalSlotId">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Purpose of Appointment <span class="text-danger">*</span></label>
                            <textarea name="purpose" class="form-control" rows="3" placeholder="e.g. Request Transcript of Records, Certificate of Enrollment, etc." required></textarea>
                        </div>
                        <div class="alert alert-info py-2" style="font-size: 0.88rem;">
                            <i class="fas fa-info-circle me-1"></i> Please arrive 5 minutes before your scheduled time. Bring a valid school ID.
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 px-4 pb-4">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="book_slot" class="btn btn-primary px-4">
                            <i class="fas fa-check me-1"></i> Confirm Booking
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.getElementById('bookModal').addEventListener('show.bs.modal', function(e) {
        var btn = e.relatedTarget;
        document.getElementById('modalSlotId').value = btn.dataset.slotId;
        document.getElementById('slotLabel').textContent = 'Slot: ' + btn.dataset.slotLabel;
    });
    </script>
</body>
</html>