<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

if (isAdmin()) {
    header('Location: admin/queue.php');
    exit();
}

$conn = getConnection();
$user_id = $_SESSION['user_id'];

ensureQueueTicketsTable($conn);

$stmt = $conn->prepare("SELECT full_name, student_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['join_queue'])) {
    $purpose = trim(sanitize($_POST['purpose'] ?? ''));

    if ($purpose === '') {
        $error = 'Please enter a purpose before joining the queue.';
    } else {
        $existing_stmt = $conn->prepare("SELECT id FROM queue_tickets WHERE user_id = ? AND ticket_date = CURDATE() LIMIT 1");
        $existing_stmt->execute([$user_id]);

        if ($existing_stmt->fetch()) {
            $error = 'You already have a queue ticket today.';
        } else {
            try {
                $conn->beginTransaction();

                $next_stmt = $conn->query("SELECT COALESCE(MAX(queue_number), 0) + 1 AS next_number FROM queue_tickets WHERE ticket_date = CURDATE() FOR UPDATE");
                $next_number = (int)($next_stmt->fetch(PDO::FETCH_ASSOC)['next_number'] ?? 1);

                $insert_stmt = $conn->prepare("INSERT INTO queue_tickets (queue_number, ticket_date, user_id, purpose, status) VALUES (?, CURDATE(), ?, ?, 'Waiting')");
                $insert_stmt->execute([$next_number, $user_id, $purpose]);

                $active_count_stmt = $conn->query("SELECT COUNT(*) FROM queue_tickets WHERE ticket_date = CURDATE() AND status IN ('Waiting', 'Serving')");
                $active_count = (int)$active_count_stmt->fetchColumn();

                $pulse_upd_stmt = $conn->prepare("UPDATE office_pulse SET queue_count = ?, updated_at = NOW(), updated_by = ? WHERE id = 1");
                $pulse_upd_stmt->execute([$active_count, $user_id]);

                $conn->commit();
                $success = 'You are now in queue. Your queue number has been assigned.';
            } catch (Exception $e) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                $error = 'Unable to join queue right now. Please try again.';
            }
        }
    }
}

if (isset($_GET['cancel']) && $_GET['cancel'] == '1') {
    $ticket_stmt = $conn->prepare("SELECT id FROM queue_tickets WHERE user_id = ? AND ticket_date = CURDATE() AND status = 'Waiting' LIMIT 1");
    $ticket_stmt->execute([$user_id]);
    $ticket = $ticket_stmt->fetch(PDO::FETCH_ASSOC);

    if ($ticket) {
        $conn->beginTransaction();
        try {
            $cancel_stmt = $conn->prepare("UPDATE queue_tickets SET status = 'Cancelled', completed_at = NOW() WHERE id = ?");
            $cancel_stmt->execute([$ticket['id']]);

            $active_count_stmt = $conn->query("SELECT COUNT(*) FROM queue_tickets WHERE ticket_date = CURDATE() AND status IN ('Waiting', 'Serving')");
            $active_count = (int)$active_count_stmt->fetchColumn();

            $pulse_upd_stmt = $conn->prepare("UPDATE office_pulse SET queue_count = ?, updated_at = NOW(), updated_by = ? WHERE id = 1");
            $pulse_upd_stmt->execute([$active_count, $user_id]);

            $conn->commit();
            $success = 'Your queue ticket has been cancelled.';
        } catch (Exception $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $error = 'Unable to cancel ticket right now.';
        }
    }
}

$my_ticket_stmt = $conn->prepare("SELECT * FROM queue_tickets WHERE user_id = ? AND ticket_date = CURDATE() ORDER BY id DESC LIMIT 1");
$my_ticket_stmt->execute([$user_id]);
$my_ticket = $my_ticket_stmt->fetch(PDO::FETCH_ASSOC);

$active_queue_stmt = $conn->query("SELECT COUNT(*) FROM queue_tickets WHERE ticket_date = CURDATE() AND status IN ('Waiting', 'Serving')");
$active_queue_count = (int)$active_queue_stmt->fetchColumn();

$serving_stmt = $conn->query("SELECT queue_number FROM queue_tickets WHERE ticket_date = CURDATE() AND status = 'Serving' ORDER BY called_at DESC, id DESC LIMIT 1");
$current_serving = $serving_stmt->fetch(PDO::FETCH_ASSOC);
$current_serving_number = $current_serving ? (int)$current_serving['queue_number'] : null;

$my_position = null;
if ($my_ticket && $my_ticket['status'] === 'Waiting') {
    $position_stmt = $conn->prepare("SELECT COUNT(*) + 1 AS position FROM queue_tickets WHERE ticket_date = CURDATE() AND status = 'Waiting' AND queue_number < ?");
    $position_stmt->execute([$my_ticket['queue_number']]);
    $my_position = (int)$position_stmt->fetch(PDO::FETCH_ASSOC)['position'];
}

$history_stmt = $conn->prepare("SELECT * FROM queue_tickets WHERE user_id = ? ORDER BY ticket_date DESC, queue_number DESC LIMIT 8");
$history_stmt->execute([$user_id]);
$ticket_history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);

$status_badge = [
    'Waiting' => 'warning',
    'Serving' => 'primary',
    'Done' => 'success',
    'Skipped' => 'secondary',
    'Cancelled' => 'danger',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queue Number - EdUCRequest</title>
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
            <a href="my-appointments.php"><i class="fas fa-calendar-alt"></i> My Appointments</a>
            <a href="queue.php" class="active"><i class="fas fa-ticket-alt"></i> Queue Number</a>
            <a href="profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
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
                    <h2 class="mb-1"><i class="fas fa-ticket-alt text-primary me-2"></i> Queue Number</h2>
                    <p class="text-muted mb-0">Get a live queue number before going to the office.</p>
                </div>
                <div class="badge bg-info text-dark p-2" style="font-size: 0.9rem;">Active Queue: <?php echo $active_queue_count; ?></div>
            </div>

            <?php if($error): ?>
            <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i><?php echo $success; ?></div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card" style="border-radius: 16px; border: none; box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
                        <div class="card-header bg-white" style="border-radius: 16px 16px 0 0;">
                            <h5 class="mb-0"><i class="fas fa-id-badge text-primary me-2"></i>Today's Ticket</h5>
                        </div>
                        <div class="card-body p-4">
                            <?php if($my_ticket): ?>
                            <div class="text-center mb-4">
                                <p class="text-muted mb-1">Your Queue Number</p>
                                <div style="font-size: 3.2rem; font-weight: 800; color: #1A2A6C; line-height: 1;">#<?php echo (int)$my_ticket['queue_number']; ?></div>
                                <span class="badge bg-<?php echo $status_badge[$my_ticket['status']] ?? 'secondary'; ?> mt-2"><?php echo htmlspecialchars($my_ticket['status']); ?></span>
                            </div>

                            <div class="row text-center">
                                <div class="col-md-4 mb-3">
                                    <p class="text-muted mb-1">Joined</p>
                                    <strong><?php echo date('h:i A', strtotime($my_ticket['created_at'])); ?></strong>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <p class="text-muted mb-1">Purpose</p>
                                    <strong><?php echo htmlspecialchars($my_ticket['purpose']); ?></strong>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <p class="text-muted mb-1">Position</p>
                                    <strong>
                                        <?php if($my_position): ?>
                                            <?php echo $my_position; ?>
                                        <?php elseif($my_ticket['status'] === 'Serving'): ?>
                                            Serving now
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </strong>
                                </div>
                            </div>

                            <?php if($my_ticket['status'] === 'Waiting'): ?>
                            <div class="text-center mt-3">
                                <a href="queue.php?cancel=1" class="btn btn-outline-danger" onclick="return confirm('Cancel your queue ticket?');">
                                    <i class="fas fa-times-circle me-1"></i> Cancel Ticket
                                </a>
                            </div>
                            <?php endif; ?>

                            <?php if($current_serving_number): ?>
                            <div class="alert alert-primary mt-4 mb-0 text-center">
                                <i class="fas fa-volume-up me-1"></i> Currently Serving: <strong>#<?php echo $current_serving_number; ?></strong>
                            </div>
                            <?php endif; ?>

                            <?php else: ?>
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold">Purpose of Visit</label>
                                    <input type="text" name="purpose" class="form-control" maxlength="255" placeholder="Example: Claim TOR / Payment concern" required>
                                    <div class="form-text">One queue ticket per day per student.</div>
                                </div>
                                <button type="submit" name="join_queue" class="btn btn-primary">
                                    <i class="fas fa-ticket-alt me-1"></i> Join Queue
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card" style="border-radius: 16px; border: none; box-shadow: 0 4px 16px rgba(0,0,0,0.08);">
                        <div class="card-header bg-white" style="border-radius: 16px 16px 0 0;">
                            <h5 class="mb-0"><i class="fas fa-history text-primary me-2"></i>Recent Tickets</h5>
                        </div>
                        <div class="card-body p-0">
                            <?php if(empty($ticket_history)): ?>
                            <p class="text-muted p-4 mb-0">No queue history yet.</p>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>#</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($ticket_history as $row): ?>
                                        <tr>
                                            <td><strong><?php echo (int)$row['queue_number']; ?></strong></td>
                                            <td><?php echo date('M d, Y', strtotime($row['ticket_date'])); ?></td>
                                            <td><span class="badge bg-<?php echo $status_badge[$row['status']] ?? 'secondary'; ?>"><?php echo htmlspecialchars($row['status']); ?></span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
