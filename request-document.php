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
$error = '';
$success = '';

$edit_request = null;
$edit_id = 0;

$document_types = getAllDocumentTypes();
$payment_methods = $GLOBALS['payment_methods'];

if (isset($_GET['edit_id']) && is_numeric($_GET['edit_id'])) {
    $edit_id = (int)$_GET['edit_id'];
    $stmt = $conn->prepare("SELECT * FROM document_requests WHERE id = ? AND user_id = ? AND payment_status = 'Unpaid' AND status = 'Pending'");
    $stmt->execute([$edit_id, $user_id]);
    $edit_request = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$edit_request) {
        $error = 'Request not found or cannot be edited.';
        $edit_id = 0;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $edit_id = isset($_POST['edit_request_id']) ? (int)$_POST['edit_request_id'] : 0;
    $document_type = sanitize($_POST['document_type']);
    $quantity = (int)$_POST['quantity'];
    $purpose = sanitize($_POST['purpose']);
    $payment_method = sanitize($_POST['payment_method']);
    
    $price = getDocumentPrice($document_type);
    $total_amount = $price * $quantity;
    if ($edit_id > 0) {
        $stmt = $conn->prepare("UPDATE document_requests
                               SET document_type = ?, quantity = ?, purpose = ?, total_amount = ?, payment_method = ?
                               WHERE id = ? AND user_id = ? AND payment_status = 'Unpaid' AND status = 'Pending'");
        $updated = $stmt->execute([$document_type, $quantity, $purpose, $total_amount, $payment_method, $edit_id, $user_id]);

        if ($updated && $stmt->rowCount() > 0) {
            $stmt2 = $conn->prepare("UPDATE payments
                                    SET amount = ?, payment_method = ?
                                    WHERE request_id = ? AND user_id = ? AND status = 'Pending'");
            $stmt2->execute([$total_amount, $payment_method, $edit_id, $user_id]);

            $success = "Request updated successfully.<br>Total Amount: " . formatCurrency($total_amount);

            $stmt = $conn->prepare("SELECT * FROM document_requests WHERE id = ? AND user_id = ?");
            $stmt->execute([$edit_id, $user_id]);
            $edit_request = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error = "Unable to update request. It may no longer be editable.";
        }
    } else {
        $reference_number = generateReferenceNumber();

        $sql = "INSERT INTO document_requests (user_id, document_type, quantity, purpose, total_amount, payment_method, reference_number, payment_status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Unpaid')";

        $stmt = $conn->prepare($sql);

        if ($stmt->execute([$user_id, $document_type, $quantity, $purpose, $total_amount, $payment_method, $reference_number])) {
            $request_id = $conn->lastInsertId();

            // Create pending payment record
            $sql2 = "INSERT INTO payments (request_id, user_id, amount, payment_method, reference_number, status)
                     VALUES (?, ?, ?, ?, ?, 'Pending')";
            $stmt2 = $conn->prepare($sql2);
            $stmt2->execute([$request_id, $user_id, $total_amount, $payment_method, $reference_number]);

            $success = "Document request submitted! Reference Number: $reference_number<br>Total Amount: " . formatCurrency($total_amount);
        } else {
            $error = "Failed to submit request. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Document - EdUCRequest</title>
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
                <?php if(!isAdmin()): ?>
                <a href="announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
                <?php endif; ?>
            <a href="request-document.php" class="active"><i class="fas fa-file-alt"></i> Request Document</a>
            <a href="my-requests.php"><i class="fas fa-list-alt"></i> <?php echo isAdmin() ? 'Students Requests' : 'My Requests'; ?></a>
            <a href="apply-scholarship.php"><i class="fas fa-graduation-cap"></i> Apply Scholarship</a>
            <a href="my-applications.php"><i class="fas fa-clipboard-list"></i> <?php echo isAdmin() ? 'Students Application' : 'My Applications'; ?></a>
            <?php if(!isAdmin()): ?>
            <a href="appointments.php"><i class="fas fa-calendar-check"></i> Book Appointment</a>
            <a href="my-appointments.php"><i class="fas fa-calendar-alt"></i> My Appointments</a>
            <a href="queue.php"><i class="fas fa-ticket-alt"></i> Queue Number</a>
            <?php endif; ?>
            <?php if(!isAdmin()): ?>
            <a href="profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
            <?php endif; ?>
            <?php if(isAdmin()): ?>
            <hr style="border-color: rgba(255,255,255,0.1); margin: 15px 0;">
            <a href="admin/users.php"><i class="fas fa-users"></i> Manage Users</a>
            <a href="admin/requests.php"><i class="fas fa-file-alt"></i> All Requests</a>
            <a href="admin/scholarships.php"><i class="fas fa-award"></i> All Applications</a>
            <a href="admin/scholarships-manage.php"><i class="fas fa-graduation-cap"></i> Manage Scholarships</a>
            <a href="admin/announcements.php"><i class="fas fa-bullhorn"></i> Announcements</a>
            <a href="admin/chat.php"><i class="fas fa-comments"></i> Live Chat</a>
            <?php endif; ?>
        </div>
        
        <div class="logout-section">
            <a href="logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
    
    <div class="main-content">
        <div class="container-fluid">
            <?php include 'includes/notifications.php'; ?>
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-white">
                            <h4><i class="fas fa-file-alt text-primary"></i> <?php echo $edit_id > 0 ? 'Edit Request' : 'Request Document'; ?></h4>
                        </div>
                        <div class="card-body">
                            <?php if($error): ?>
                                <div class="alert alert-danger"><?php echo $error; ?></div>
                            <?php endif; ?>
                            <?php if($success): ?>
                                <div class="alert alert-success"><?php echo $success; ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <?php if($edit_id > 0): ?>
                                <input type="hidden" name="edit_request_id" value="<?php echo $edit_id; ?>">
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-file"></i> Document Type</label>
                                    <select name="document_type" class="form-select" required onchange="updatePrice()">
                                        <option value="">Select Document</option>
                                        <?php foreach($document_types as $doc): ?>
                                        <option value="<?php echo $doc['document_type']; ?>" data-price="<?php echo $doc['price']; ?>" <?php echo ($edit_request && $edit_request['document_type'] === $doc['document_type']) ? 'selected' : ''; ?>>
                                            <?php echo $doc['document_type']; ?> - <?php echo formatCurrency($doc['price']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-sort-numeric-up"></i> Quantity</label>
                                    <input type="number" name="quantity" class="form-control" min="1" max="10" value="<?php echo $edit_request ? (int)$edit_request['quantity'] : 1; ?>" required onchange="updatePrice()">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-money-bill"></i> Total Amount</label>
                                    <input type="text" id="total_amount" class="form-control" readonly style="background: #e9ecef; font-weight: bold;">
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-credit-card"></i> Payment Method</label>
                                    <select name="payment_method" id="payment_method" class="form-select" required>
                                        <option value="">Select Payment Method</option>
                                        <?php foreach($payment_methods as $method): ?>
                                        <option value="<?php echo $method; ?>" <?php echo ($edit_request && $edit_request['payment_method'] === $method) ? 'selected' : ''; ?>><?php echo $method; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">For cashless methods, payment account details will appear after selection.</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label"><i class="fas fa-comment"></i> Purpose</label>
                                    <textarea name="purpose" class="form-control" rows="3" placeholder="Why do you need this document?"><?php echo $edit_request ? htmlspecialchars($edit_request['purpose']) : ''; ?></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas <?php echo $edit_id > 0 ? 'fa-save' : 'fa-paper-plane'; ?>"></i> <?php echo $edit_id > 0 ? 'Update Request' : 'Submit Request'; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="paymentDetailsModal" tabindex="-1" aria-labelledby="paymentDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="paymentDetailsModalLabel"><i class="fas fa-university text-primary me-2"></i>Payment Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <h6 class="fw-bold mb-2" id="paymentMethodTitle"></h6>
                    <div id="paymentMethodDetails" class="small"></div>
                    <a id="paymentMethodLink" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm mt-3 d-none">
                        <i class="fas fa-external-link-alt me-1"></i>Open Payment Link
                    </a>
                    <div class="alert alert-info mt-3 mb-0 py-2 small">
                        Use your generated reference number after submitting this request when sending your payment proof.
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const prices = <?php 
            $price_array = [];
            foreach($document_types as $doc) {
                $price_array[$doc['document_type']] = $doc['price'];
            }
            echo json_encode($price_array); 
        ?>;
        
        function updatePrice() {
            const select = document.querySelector('select[name="document_type"]');
            const quantity = document.querySelector('input[name="quantity"]');
            const selectedOption = select.options[select.selectedIndex];
            const price = selectedOption.dataset.price || 0;
            const total = price * quantity.value;
            document.getElementById('total_amount').value = 'PHP ' + total.toFixed(2);
        }

        const paymentDetails = {
            'GCash': {
                lines: [
                    'Account Name: UC EdUCRequest',
                    'Account Number: 09171234567',
                    'Merchant Code: UC-EDU-001'
                ],
                link: 'https://www.gcash.com/'
            },
            'PayMaya': {
                lines: [
                    'Account Name: UC EdUCRequest',
                    'Account Number: 09981234567',
                    'Merchant ID: UCEDUPM01'
                ],
                link: 'https://www.paymaya.com/'
            },
            'Bank Transfer (BPI)': {
                lines: [
                    'Bank: BPI',
                    'Account Name: University of Cebu - EdUCRequest',
                    'Account Number: 1234-5678-90',
                    'Branch: Cebu Main'
                ],
                link: 'https://www.bpi.com.ph/'
            },
            'Bank Transfer (Metrobank)': {
                lines: [
                    'Bank: Metrobank',
                    'Account Name: University of Cebu - EdUCRequest',
                    'Account Number: 9876-5432-10',
                    'Branch: Fuente Osmena'
                ],
                link: 'https://www.metrobank.com.ph/'
            },
            'UC Payment Center': {
                lines: [
                    'Location: UC Main Campus Payment Center',
                    'Window Hours: Mon-Fri, 8:00 AM - 5:00 PM',
                    'Bring your reference number after submitting request.'
                ],
                link: ''
            }
        };

        function showPaymentDetails(method) {
            const detail = paymentDetails[method];
            if (!detail) {
                return;
            }

            const titleEl = document.getElementById('paymentMethodTitle');
            const detailsEl = document.getElementById('paymentMethodDetails');
            const linkEl = document.getElementById('paymentMethodLink');

            titleEl.textContent = method;
            detailsEl.innerHTML = '<ul class="mb-0 ps-3">' + detail.lines.map(function(line) {
                return '<li>' + line + '</li>';
            }).join('') + '</ul>';

            if (detail.link) {
                linkEl.href = detail.link;
                linkEl.classList.remove('d-none');
            } else {
                linkEl.href = '#';
                linkEl.classList.add('d-none');
            }

            const modalEl = document.getElementById('paymentDetailsModal');
            const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        }

        document.getElementById('payment_method').addEventListener('change', function() {
            const method = this.value;
            if (method && method !== 'Over-the-Counter (Cash)') {
                showPaymentDetails(method);
            }
        });
        
        updatePrice();
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php include 'includes/chat_widget.php'; ?>
</body>
</html>