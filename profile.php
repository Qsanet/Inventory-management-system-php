<?php
session_start();

// --- DATABASE CONNECTION ---
$host = "localhost";
$db_user = "root"; // Renamed to avoid conflict with $user array later
$pass = "";
$dbname = "iot_ims";

$conn = new mysqli($host, $db_user, $pass, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- AUTHENTICATION (DEMO - Replace with your actual login system) ---
if (!isset($_SESSION['user_id'])) {
    // For demonstration, setting a default user_id. 
    // In a real app, you would redirect to a login page or show an error.
    $_SESSION['user_id'] = 1; 
    // For a real scenario, you might do:
    // header("Location: login.php");
    // exit;
}
$user_id = $_SESSION['user_id'];

// --- Initialize Messages ---
$success_message = '';
$error_messages = []; // Array to hold multiple error messages

// --- HANDLE FORM SUBMISSION ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and retrieve basic info
    $username = trim($_POST['username']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $department_id_posted = $_POST['department_id']; // Name from form

    // Validate basic info
    if (empty($username) || empty($first_name) || empty($last_name) || empty($email) || empty($department_id_posted)) {
        $error_messages[] = "Please fill in all required fields: Username, First Name, Last Name, Email, and Department.";
    }
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) { // Check !empty($email) before validation
        $error_messages[] = "Invalid email format.";
    }

    if (empty($error_messages)) {
        // Update user basic info
        // Ensure 'departmentid' (lowercase d) is the column name in your 'users' table to match SELECT
        $update_sql = "UPDATE users SET Username=?, FirstName=?, LastName=?, Email=?, phone_no=?, departmentid=? WHERE UserID=?";
        $stmt_update_info = $conn->prepare($update_sql);
        if ($stmt_update_info) {
            $stmt_update_info->bind_param("ssssssi", $username, $first_name, $last_name, $email, $phone, $department_id_posted, $user_id);
            if ($stmt_update_info->execute()) {
                $success_message = "Profile details updated successfully!";
            } else {
                $error_messages[] = "Error updating profile details: " . $stmt_update_info->error;
            }
            $stmt_update_info->close();
        } else {
            $error_messages[] = "Error preparing profile update statement: " . $conn->error;
        }
    }

    // Password change logic
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (!empty($old_password) || !empty($new_password) || !empty($confirm_password)) {
        if (empty($old_password) || empty($new_password) || empty($confirm_password)) {
            $error_messages[] = "To change password, please fill Old Password, New Password, and Confirm New Password fields.";
        } else {
            $check_pass_sql = "SELECT password FROM users WHERE UserID = ?";
            $stmt_check_pass = $conn->prepare($check_pass_sql);
            if ($stmt_check_pass) {
                $stmt_check_pass->bind_param("i", $user_id);
                $stmt_check_pass->execute();
                $result_check_pass = $stmt_check_pass->get_result();
                $user_password_row = $result_check_pass->fetch_assoc();
                $stmt_check_pass->close();

                if ($user_password_row && password_verify($old_password, $user_password_row['password'])) {
                    if ($new_password === $confirm_password) {
                        if (strlen($new_password) < 8) {
                             $error_messages[] = "New password must be at least 8 characters long.";
                        } else {
                            $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                            $update_pass_sql = "UPDATE users SET password = ? WHERE UserID = ?";
                            $stmt_update_pass = $conn->prepare($update_pass_sql);
                            if ($stmt_update_pass) {
                                $stmt_update_pass->bind_param("si", $new_hashed_password, $user_id);
                                if ($stmt_update_pass->execute()) {
                                    $success_message .= (empty($success_message) ? "" : " ") . "Password updated successfully!";
                                } else {
                                    $error_messages[] = "Error updating password: " . $stmt_update_pass->error;
                                }
                                $stmt_update_pass->close();
                            } else {
                                 $error_messages[] = "Error preparing password update statement: " . $conn->error;
                            }
                        }
                    } else {
                        $error_messages[] = "New passwords do not match.";
                    }
                } else {
                    $error_messages[] = "Old password is incorrect.";
                }
            } else {
                 $error_messages[] = "Error preparing to check old password: " . $conn->error;
            }
        }
    }
}

// --- FETCH USER INFO (Always fetch fresh data after potential update) ---
// Ensure 'UserRole' and 'departmentid' (or your actual column names) are selected.
$user_sql = "SELECT UserID, Username, FirstName, LastName, Email, phone_no, departmentid, UserRole FROM users WHERE UserID = ?";
$stmt_fetch_user = $conn->prepare($user_sql);
if (!$stmt_fetch_user) {
    die("Error preparing user fetch statement: " . $conn->error);
}
$stmt_fetch_user->bind_param("i", $user_id);
$stmt_fetch_user->execute();
$user_result = $stmt_fetch_user->get_result();
$user = $user_result->fetch_assoc();
$stmt_fetch_user->close();

if (!$user) {
    session_destroy();
    die("User not found or session invalid. Please log in again.");
}

// --- FETCH DEPARTMENTS ---
$departments = [];
$dept_result = $conn->query("SELECT DepartmentID, DepartmentName FROM departments ORDER BY DepartmentName ASC");
if ($dept_result) {
    while ($row = $dept_result->fetch_assoc()) {
        $departments[] = $row;
    }
} else {
    $error_messages[] = "Could not fetch department list: " . $conn->error;
}

// --- Determine Back Button Link based on UserRole ---
$back_link = "home.php"; // Default link
$back_link_text = "Back to Home";

if (isset($user['UserRole'])) {
    $user_role_lower = strtolower(trim($user['UserRole'])); // Trim and convert to lowercase
    // Define roles that should go to dashboard.php
    $dashboard_roles = ['admin', 'inventory_manager', 'inventory manager']; 
    if (in_array($user_role_lower, $dashboard_roles)) {
        $back_link = "dashboard.php";
        $back_link_text = "Back to Dashboard";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --primary-color: #007bff; /* Blue */
            --secondary-color: #6c757d; /* Gray */
            --success-color: #198754; /* Green */
            --danger-color: #dc3545; /* Red */
            --light-bg: #f8f9fa;
            --card-bg: #ffffff;
            --border-color: #dee2e6;
            --text-color: #343a40;
        }
        body {
            background-color: var(--light-bg);
            padding: 15px;
            color: var(--text-color);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .profile-card {
            background: var(--card-bg);
            border-radius: 12px;
            padding: 25px;
            max-width: 650px;
            margin: 20px auto;
            box-shadow: 0 6px 18px rgba(0, 0, 0, 0.07);
            border: 1px solid var(--border-color);
        }
        .profile-icon-container {
            width: 110px;
            height: 110px;
            border-radius: 50%;
            background-color: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px auto;
            font-size: 48px;
            font-weight: bold;
            box-shadow: 0 4px 10px rgba(0, 123, 255, 0.3);
        }
        .profile-icon-container .fa-user {
            font-size: 50px;
        }
        .back-button {
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1000;
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 50px;
            padding: 8px 16px;
            font-size: 14px;
            color: var(--text-color);
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            text-decoration: none;
        }
        .back-button:hover {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            box-shadow: 0 4px 8px rgba(0,123,255,0.2);
        }
        .back-button i {
            margin-right: 6px;
        }
        .form-control, .form-select { /* Apply to form-select as well */
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid var(--border-color);
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(0, 123, 255, 0.2);
        }
        .form-label {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 8px;
            padding: 12px 20px;
            font-size: 1rem;
            font-weight: 600;
            transition: background-color 0.3s, border-color 0.3s, transform 0.2s;
        }
        .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
            transform: translateY(-2px);
        }
        hr {
            margin-top: 25px;
            margin-bottom: 25px;
            border-top: 1px solid #eee;
        }
        .section-title {
            color: var(--primary-color);
            margin-bottom: 15px;
            font-weight: 600;
            font-size: 1.25rem;
            border-bottom: 2px solid #eee;
            padding-bottom: 10px;
        }
        .alert {
             border-radius: 8px;
             padding: 15px;
             font-size: 0.95rem;
        }
        .alert-success {
            background-color: #d1e7dd;
            color: #0f5132;
            border-color: #badbcc;
        }
        .alert-danger {
            background-color: #f8d7da;
            color: #842029;
            border-color: #f5c2c7;
        }

        @media (min-width: 576px) {
            body { padding: 20px; }
            .profile-card { padding: 30px; }
            .profile-icon-container { width: 120px; height: 120px; font-size: 52px; }
            .profile-icon-container .fa-user { font-size: 55px; }
            .back-button { top: 20px; left: 20px; }
        }
    </style>
</head>
<body>
    <a href="<?php echo htmlspecialchars($back_link); ?>" class="back-button">
        <i class="fas fa-arrow-left"></i> <?php echo htmlspecialchars($back_link_text); ?>
    </a>

    <div class="container">
        <div class="profile-card">
            
            <div class="profile-icon-container">
                <?php 
                $initial = !empty($user['FirstName']) ? strtoupper(substr($user['FirstName'], 0, 1)) : '';
                if ($initial) {
                    echo htmlspecialchars($initial);
                } else {
                    echo '<i class="fas fa-user"></i>';
                }
                ?>
            </div>

            <div class="text-center mb-4">
                <h4>Edit Your Profile</h4>
                <p class="text-muted small">Manage your personal information and password.</p>
            </div>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($success_message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
            <?php if (!empty($error_messages)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php foreach ($error_messages as $error): ?>
                        <p class="mb-1"><?php echo htmlspecialchars($error); ?></p>
                    <?php endforeach; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" name="username" id="username" class="form-control" value="<?= htmlspecialchars($user['Username'] ?? '') ?>" placeholder="e.g., john_doe" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="department_id" class="form-label">Department</label>
                        <select name="department_id" id="department_id" class="form-select" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                                <option value="<?= $dept['DepartmentID'] ?>" 
                                    <?= (isset($user['departmentid']) && $dept['DepartmentID'] == $user['departmentid']) ? 'selected' : '' ?>> 
                                    <?= htmlspecialchars($dept['DepartmentName']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="first_name" class="form-label">First Name</label>
                        <input type="text" name="first_name" id="first_name" class="form-control" value="<?= htmlspecialchars($user['FirstName'] ?? '') ?>" placeholder="e.g., John" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="last_name" class="form-label">Last Name</label>
                        <input type="text" name="last_name" id="last_name" class="form-control" value="<?= htmlspecialchars($user['LastName'] ?? '') ?>" placeholder="e.g., Doe" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" name="email" id="email" class="form-control" value="<?= htmlspecialchars($user['Email'] ?? '') ?>" placeholder="e.g., john.doe@example.com" required>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input type="tel" name="phone" id="phone" class="form-control" value="<?= htmlspecialchars($user['phone_no'] ?? '') ?>" placeholder="e.g., +251912345678">
                </div>

                <hr>
                <h5 class="section-title">Change Password</h5>
                <p class="text-muted small mb-3">Leave these fields blank if you do not wish to change your password.</p>
                
                <div class="mb-3">
                    <label for="old_password" class="form-label">Old Password</label>
                    <input type="password" name="old_password" id="old_password" class="form-control" placeholder="Enter current password" autocomplete="current-password">
                </div>

                <div class="mb-3">
                    <label for="new_password" class="form-label">New Password</label>
                    <input type="password" name="new_password" id="new_password" class="form-control" placeholder="Enter new password (min. 8 characters)" autocomplete="new-password">
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Re-enter new password" autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary w-100">Save Changes</button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
