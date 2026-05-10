<?php
require_once 'includes/session.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $student_id = sanitize($_POST['student_id']);
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $course = sanitize($_POST['course']);
    $year_level = sanitize($_POST['year_level']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    if (empty($student_id)) {
        $errors[] = "Student ID is required";
    }
    if (strlen($full_name) < 2) {
        $errors[] = "Full name must be at least 2 characters";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address";
    }
    if ($year_level < 1 || $year_level > 5) {
        $errors[] = "Year level must be between 1 and 5";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    if ($password != $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "Email already registered";
    }
    
    $stmt = $conn->prepare("SELECT id FROM users WHERE student_id = ?");
    $stmt->execute([$student_id]);
    if ($stmt->fetch()) {
        $errors[] = "Student ID already registered";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (student_id, full_name, email, course, year_level, password) 
                VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        
        if ($stmt->execute([$student_id, $full_name, $email, $course, $year_level, $hashed_password])) {
            $success = "Registration successful! You can now <a href='login.php'>login</a>.";
        } else {
            $error = "Registration failed. Please try again.";
        }
    } else {
        $error = implode('<br>', $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - EdUCRequest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --uc-navy: #1A2A6C;
            --uc-gold: #F9A826;
        }
        body {
            background: url('uc-bg.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            backdrop-filter: blur(5px);
            background: rgba(0, 0, 0, 0.3);
            z-index: 0;
        }
        .register-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            z-index: 1;
        }
        .register-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 550px;
            width: 100%;
        }
        .register-header {
            background: linear-gradient(135deg, var(--uc-navy), #0F1A4A);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .register-header h1 {
            font-size: 1.8rem;
            margin-bottom: 5px;
        }
        .uc-logo {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            object-fit: contain;
            background: white;
            border: 3px solid var(--uc-gold);
            box-shadow: 0 0 15px rgba(249, 168, 38, 0.6), 0 0 30px rgba(249, 168, 38, 0.3);
            margin-bottom: 15px;
        }
        .register-body {
            padding: 30px;
        }
        .btn-register {
            background: linear-gradient(135deg, var(--uc-navy), #0F1A4A);
            color: white;
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            border: none;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            color: white;
        }
        .form-control, .form-select {
            border-radius: 10px;
            padding: 10px 15px;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <img src="uc-logo.jpg" alt="UC Logo" class="uc-logo">
                <h1>Student Registration</h1>
                <p>Join EdUCRequest today</p>
            </div>
            <div class="register-body">
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-id-card"></i> Student ID</label>
                        <input type="text" name="student_id" class="form-control" placeholder="Enter your Student ID" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-graduation-cap"></i> Course/Program</label>
                        <select name="course" class="form-select" required>
                            <option value="">Select Course</option>
                            <option>BS Information Technology</option>
                            <option>BS Computer Science</option>
                            <option>BS Business Administration</option>
                            <option>BS Hospitality Management</option>
                            <option>BS Education</option>
                            <option>BS Psychology</option>
                            <option>BS Criminology</option>
                            <option>BS Accountancy</option>
                            <option>BS Engineering</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-layer-group"></i> Year Level</label>
                        <select name="year_level" class="form-select" required>
                            <option value="1">1st Year</option>
                            <option value="2">2nd Year</option>
                            <option value="3">3rd Year</option>
                            <option value="4">4th Year</option>
                            <option value="5">5th Year</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-lock"></i> Password</label>
                        <input type="password" name="password" class="form-control" required>
                        <small class="text-muted">Minimum 6 characters</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-check-circle"></i> Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-register">
                        <i class="fas fa-user-plus"></i> Register
                    </button>
                </form>
                <div class="text-center mt-3">
                    <p>Already have an account? <a href="login.php">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>