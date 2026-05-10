<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

$conn = getConnection();
$user_id = $_SESSION['user_id'];

// Fetch full user data for sidebar
$stmt = $conn->prepare("SELECT full_name, student_id FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch live office pulse data
$pulse = $conn->query("SELECT * FROM office_pulse WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
if (!$pulse) {
    $pulse = [
        'is_online' => 1, 'department_name' => 'Registrar & Accounting',
        'is_open' => 1, 'office_hours' => '8:00 AM - 5:00 PM (M-F)',
        'queue_count' => 0, 'queue_capacity' => 50, 'queue_label' => 'Low Traffic',
        'waiting_minutes' => 0, 'appointment_slots' => 0, 'updated_at' => date('Y-m-d H:i:s'),
    ];
}
$live_queue_count = (int)$pulse['queue_count'];
$waiting_count = 0;
$serving_count = 0;
$my_active_ticket = null;
$my_queue_position = null;
$estimated_waiting_minutes = (int)$pulse['waiting_minutes'];

try {
    $queue_counts = $conn->query("\
        SELECT
            SUM(status = 'Waiting') AS waiting_count,
            SUM(status = 'Serving') AS serving_count,
            SUM(status IN ('Waiting','Serving')) AS active_count
        FROM queue_tickets
        WHERE ticket_date = CURDATE()
    ")->fetch(PDO::FETCH_ASSOC);

    $waiting_count = (int)($queue_counts['waiting_count'] ?? 0);
    $serving_count = (int)($queue_counts['serving_count'] ?? 0);
    $live_queue_count = (int)($queue_counts['active_count'] ?? 0);

    if (!isAdmin()) {
        $my_active_stmt = $conn->prepare("\
            SELECT id, queue_number, status
            FROM queue_tickets
            WHERE user_id = ? AND ticket_date = CURDATE() AND status IN ('Waiting', 'Serving')
            ORDER BY id DESC
            LIMIT 1
        ");
        $my_active_stmt->execute([$user_id]);
        $my_active_ticket = $my_active_stmt->fetch(PDO::FETCH_ASSOC);

        if ($my_active_ticket && $my_active_ticket['status'] === 'Waiting') {
            $position_stmt = $conn->prepare("\
                SELECT COUNT(*) + 1 AS position
                FROM queue_tickets
                WHERE ticket_date = CURDATE() AND status = 'Waiting' AND queue_number < ?
            ");
            $position_stmt->execute([(int)$my_active_ticket['queue_number']]);
            $my_queue_position = (int)$position_stmt->fetch(PDO::FETCH_ASSOC)['position'];
        }
    }

    $avg_minutes_per_student = max(1, (int)$pulse['waiting_minutes']);
    $estimated_waiting_minutes = max(0, ($waiting_count + $serving_count) * $avg_minutes_per_student);
} catch (Exception $e) {
    $live_queue_count = (int)$pulse['queue_count'];
}

$queue_pct = $pulse['queue_capacity'] > 0
    ? round(($live_queue_count / $pulse['queue_capacity']) * 100)
    : 0;
$pulse_bar_color = $queue_pct < 40 ? '#0d6efd' : ($queue_pct < 70 ? '#ffc107' : '#dc3545');

if ($queue_pct < 40) {
    $live_queue_label = 'Low Traffic';
} elseif ($queue_pct < 70) {
    $live_queue_label = 'Moderate Traffic';
} else {
    $live_queue_label = 'High Traffic';
}

$updated_diff = time() - strtotime($pulse['updated_at']);
if ($updated_diff < 60) $last_updated = $updated_diff . ' secs ago';
elseif ($updated_diff < 3600) $last_updated = round($updated_diff / 60) . ' mins ago';
else $last_updated = round($updated_diff / 3600) . ' hrs ago';

// Count real available appointment slots today
try {
    $slot_count_row = $conn->query("
        SELECT SUM(max_capacity - booked_count) AS available
        FROM appointment_slots
        WHERE slot_date = CURDATE() AND (max_capacity - booked_count) > 0
    ")->fetch(PDO::FETCH_ASSOC);
    $today_slots = (int)($slot_count_row['available'] ?? 0);
} catch (Exception $e) {
    $today_slots = 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - EdUCRequest</title>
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
            <a href="dashboard.php" class="active">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
                <?php if(!isAdmin()): ?>
                <a href="announcements.php">
                    <i class="fas fa-bullhorn"></i> Announcements
                </a>
                <?php endif; ?>
            <a href="request-document.php">
                <i class="fas fa-file-alt"></i> Request Document
            </a>
            <a href="my-requests.php">
                <i class="fas fa-list-alt"></i> <?php echo isAdmin() ? 'Students Requests' : 'My Requests'; ?>
            </a>
            <a href="apply-scholarship.php">
                <i class="fas fa-graduation-cap"></i> Apply Scholarship
            </a>
            <a href="my-applications.php">
                <i class="fas fa-clipboard-list"></i> <?php echo isAdmin() ? 'Students Application' : 'My Applications'; ?>
            </a>
            <?php if(!isAdmin()): ?>
            <a href="appointments.php">
                <i class="fas fa-calendar-check"></i> Book Appointment
            </a>
            <a href="my-appointments.php">
                <i class="fas fa-calendar-alt"></i> My Appointments
            </a>
            <a href="queue.php">
                <i class="fas fa-ticket-alt"></i> Queue Number
            </a>
            <a href="profile.php">
                <i class="fas fa-user-circle"></i> My Profile
            </a>
            <?php endif; ?>
            <?php if(isAdmin()): ?>
            <hr style="border-color: rgba(255,255,255,0.1); margin: 15px 0;">
            <a href="admin/users.php">
                <i class="fas fa-users"></i> Manage Users
            </a>
            <a href="admin/requests.php">
                <i class="fas fa-file-alt"></i> All Requests
            </a>
            <a href="admin/scholarships.php">
                <i class="fas fa-award"></i> All Applications
            </a>
            <a href="admin/scholarships-manage.php">
                <i class="fas fa-graduation-cap"></i> Manage Scholarships
            </a>
            <a href="admin/announcements.php">
                <i class="fas fa-bullhorn"></i> Announcements
            </a>
            <a href="admin/chat.php">
                <i class="fas fa-comments"></i> Live Chat
            </a>
            <a href="admin/queue.php">
                <i class="fas fa-ticket-alt"></i> Queue
            </a>
            <?php endif; ?>
        </div>
        
        <div class="logout-section">
            <a href="logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php include 'includes/notifications.php'; ?>
            
            <!-- Dashboard Hero Section -->
            <div style="background: linear-gradient(135deg, #1A2A6C 0%, #6c3fa0 100%); border-radius: 16px; padding: 40px; color: white; margin-bottom: 40px; box-shadow: 0 8px 32px rgba(0,0,0,0.12);">
                <div style="display: flex; align-items: center; gap: 20px;">
                    <div style="font-size: 3rem;">👋</div>
                    <div>
                        <h1 style="margin: 0 0 10px 0; font-size: 2rem; font-weight: 700;">Welcome back, <?php echo htmlspecialchars($user_data['full_name']); ?> (<?php echo htmlspecialchars($user_data['student_id']); ?>)!</h1>
                        <p style="margin: 0; font-size: 1.05rem; opacity: 0.95;">Your Student Assistance Hub. We help you skip the personal waiting times. Use online requests for documents and more!</p>
                    </div>
                </div>
            </div>

            <!-- Live Office Pulse Section -->
            <div class="mt-5">
                <h3 class="mb-4"><i class="fas fa-broadcast-tower me-2 text-primary"></i> Live Office Pulse</h3>
                <div class="row">
                    <!-- Card 1: Office Status -->
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); border: none; height: 100%;">
                            <div class="card-body p-4">
                                <h6 class="text-muted mb-3" style="font-weight: 600;">Office Status</h6>
                                <span class="badge mb-3 <?php echo $pulse['is_online'] ? 'bg-success' : 'bg-secondary'; ?>" style="font-size: 0.75rem; padding: 6px 12px;">
                                    <?php echo $pulse['is_online'] ? 'ONLINE' : 'OFFLINE'; ?>
                                </span>
                                <h4 class="mb-2" style="font-weight: 700; color: #1A2A6C;"><?php echo htmlspecialchars($pulse['department_name']); ?></h4>
                                <p class="mb-2" style="color: <?php echo $pulse['is_open'] ? '#28a745' : '#dc3545'; ?>; font-weight: 600; margin: 10px 0;">
                                    <i class="fas <?php echo $pulse['is_open'] ? 'fa-check-circle' : 'fa-times-circle'; ?> me-1"></i>
                                    <?php echo $pulse['is_open'] ? 'OPEN NOW' : 'CLOSED'; ?>
                                </p>
                                <p class="text-muted" style="font-size: 0.9rem; margin: 0;"><?php echo htmlspecialchars($pulse['office_hours']); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Current Queue -->
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); border: none; height: 100%;">
                            <div class="card-body p-4">
                                <h6 class="text-muted mb-3" style="font-weight: 600;">Current Queue</h6>
                                <p class="mb-2 text-muted" style="font-size: 0.85rem;">Live ~<?php echo $queue_pct; ?>%</p>
                                <div class="progress mb-3" style="height: 20px; border-radius: 8px;">
                                    <div class="progress-bar" style="width: <?php echo $queue_pct; ?>%; background: <?php echo $pulse_bar_color; ?>; border-radius: 8px;"></div>
                                </div>
                                <p style="font-size: 0.9rem; color: #666; margin: 0;">
                                    <strong><?php echo $live_queue_label; ?>:</strong>
                                    <?php echo $live_queue_count; ?> students in queue.
                                </p>
                                <?php if(!isAdmin() && $my_active_ticket): ?>
                                <div class="mt-3">
                                    <span class="badge bg-primary">Your Ticket #<?php echo (int)$my_active_ticket['queue_number']; ?></span>
                                    <?php if($my_active_ticket['status'] === 'Waiting' && $my_queue_position): ?>
                                        <small class="d-block text-muted mt-1">Position in waiting line: <?php echo $my_queue_position; ?></small>
                                    <?php elseif($my_active_ticket['status'] === 'Serving'): ?>
                                        <small class="d-block text-success mt-1">You are now being served.</small>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <a href="<?php echo isAdmin() ? 'admin/queue.php' : 'queue.php'; ?>" class="btn btn-outline-primary btn-sm mt-3" style="width: 100%; border-radius: 8px;">
                                    <i class="fas fa-ticket-alt me-1"></i><?php echo isAdmin() ? 'Manage Queue' : 'Join Queue'; ?>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Est. Waiting Time -->
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); border: none; height: 100%;">
                            <div class="card-body p-4">
                                <h6 class="text-muted mb-3" style="font-weight: 600;">Est. Waiting Time</h6>
                                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                                    <div style="width: 60px; height: 60px; background: #d4edda; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #28a745;">
                                        <i class="fas fa-clock"></i>
                                    </div>
                                    <div>
                                        <h4 style="margin: 0; font-weight: 700; color: #1A2A6C; font-size: 1.4rem;">Approx.</h4>
                                        <h4 style="margin: 0; font-weight: 700; color: #1A2A6C; font-size: 1.8rem;"><?php echo $estimated_waiting_minutes; ?> min</h4>
                                    </div>
                                </div>
                                <p class="text-muted" style="font-size: 0.85rem; margin: 0;">Last update: <?php echo $last_updated; ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Card 4: Appointment Slots -->
                    <div class="col-lg-3 col-md-6 mb-4">
                        <div class="card" style="border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); border: none; height: 100%;">
                            <div class="card-body p-4">
                                <h6 class="text-muted mb-3" style="font-weight: 600;">Available Appointment Slots</h6>
                                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                                    <div style="width: 50px; height: 50px; background: #e7f3ff; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #0d6efd;">
                                        <i class="fas fa-calendar-alt"></i>
                                    </div>
                                    <div>
                                        <h5 style="margin: 0; font-weight: 700; color: #1A2A6C;"><?php echo $today_slots; ?> slots today</h5>
                                    </div>
                                </div>
                                <a href="appointments.php" class="btn btn-primary btn-sm" style="width: 100%; border-radius: 8px;">
                                    <i class="fas fa-calendar-check me-1"></i>Check Availability
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Available Scholarships Section -->
            <div class="mt-5">
                <h3 class="mb-4"><i class="fas fa-graduation-cap"></i> Available Scholarships</h3>
                <?php
                $conn = getConnection();
                $stmt = $conn->query("SELECT * FROM scholarships ORDER BY created_at DESC");
                $scholarships = $stmt->fetchAll(PDO::FETCH_ASSOC);
                ?>
                <?php if(empty($scholarships)): ?>
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i> No scholarships available at this time.
                </div>
                <?php else: ?>
                <div class="scholarship-scroll" style="display:flex;gap:20px;overflow-x:auto;padding:10px 0;margin-bottom:20px;">
                    <?php foreach($scholarships as $sch): ?>
                    <div class="scholarship-card" style="flex:0 0 320px;background:#fff;border-radius:16px;box-shadow:0 4px 16px rgba(0,0,0,0.08);overflow:hidden;cursor:pointer;transition:transform .25s, box-shadow .25s;" onclick="openScholarshipModal(<?php echo $sch['id']; ?>)">
                        <!-- Image -->
                        <div style="width:100%;height:200px;background:#f0f0f0;overflow:hidden;">
                            <?php if($sch['image_path'] && file_exists($sch['image_path'])): ?>
                            <img src="<?php echo $sch['image_path']; ?>" style="width:100%;height:100%;object-fit:cover;" alt="<?php echo htmlspecialchars($sch['title']); ?>">
                            <?php else: ?>
                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#1A2A6C,#253b8e);color:#fff;font-size:3rem;"><i class="fas fa-graduation-cap"></i></div>
                            <?php endif; ?>
                        </div>
                        <!-- Content -->
                        <div style="padding:20px;">
                            <h5 style="font-weight:700;color:#1A2A6C;margin-bottom:10px;"><?php echo htmlspecialchars($sch['title']); ?></h5>
                            <p style="font-size:.85rem;color:#666;margin-bottom:12px;line-height:1.5;"><?php echo htmlspecialchars(mb_strimwidth($sch['description'], 0, 100, '...')); ?></p>
                            <div style="border-top:1px solid #eee;padding-top:12px;margin-top:12px;">
                                <span class="badge bg-primary" style="font-size:.75rem;"><i class="fas fa-check-circle me-1"></i>Learn More</span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Scholarship Details Modal -->
    <div class="modal fade" id="scholarshipModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-white">
                    <h5 class="modal-title" id="schTitle"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="schImageContainer" style="margin-bottom:20px;border-radius:12px;overflow:hidden;max-height:300px;">
                        <img id="schImage" src="" style="width:100%;height:auto;object-fit:cover;" alt="">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="fw-bold text-primary mb-3">Requirements</h6>
                            <div id="schRequirements" style="font-size:.9rem;line-height:1.6;white-space:pre-wrap;"></div>
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-bold text-success mb-3">Benefits</h6>
                            <div id="schBenefits" style="font-size:.9rem;line-height:1.6;white-space:pre-wrap;"></div>
                        </div>
                    </div>
                    <div class="mt-4">
                        <h6 class="fw-bold mb-3">About This Scholarship</h6>
                        <p id="schDescription" style="font-size:.9rem;line-height:1.7;"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <a href="apply-scholarship.php" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> Apply Now</a>
                </div>
            </div>
        </div>
    </div>

    <script>
    const scholarshipData = <?php echo json_encode($scholarships ?? []); ?>;
    
    function openScholarshipModal(id) {
        const sch = scholarshipData.find(s => s.id == id);
        if (!sch) return;
        
        document.getElementById('schTitle').textContent = sch.title;
        document.getElementById('schDescription').textContent = sch.description;
        document.getElementById('schRequirements').textContent = sch.requirements;
        document.getElementById('schBenefits').textContent = sch.benefits;
        
        const imgContainer = document.getElementById('schImageContainer');
        const img = document.getElementById('schImage');
        if (sch.image_path) {
            img.src = sch.image_path;
            imgContainer.style.display = 'block';
        } else {
            imgContainer.style.display = 'none';
        }
        
        const modal = new bootstrap.Modal(document.getElementById('scholarshipModal'));
        modal.show();
    }
    </script>

    <style>
    .scholarship-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 32px rgba(0,0,0,0.15);
    }
    .scholarship-scroll::-webkit-scrollbar {
        height: 6px;
    }
    .scholarship-scroll::-webkit-scrollbar-track {
        background: #f1f1f1;
        border-radius: 10px;
    }
    .scholarship-scroll::-webkit-scrollbar-thumb {
        background: #1A2A6C;
        border-radius: 10px;
    }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'includes/chat_widget.php'; ?>
</body>
</html>