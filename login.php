<?php
session_start();

// Initialize variables for messages and current form
$error_message = ''; // For login form errors
$current_form = $_GET['form'] ?? 'login'; // Default to 'login' if no 'form' GET parameter

// --- Database Connection (Reusable for all forms) ---
$conn = new mysqli("localhost", "root", "", "iot_ims");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Handle Form Submissions ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- Logic for Login Form Submission ---
    if (isset($_POST['login_submit'])) { // Check for a hidden input unique to login form
        $identifier = trim($_POST['username'] ?? ''); // Can be username or email
        $password_input = trim($_POST['password'] ?? '');

        if ($conn->connect_error) { // Re-check connection for safety
             $error_message = "Database connection failed. Please try again later.";
        } else {
            $stmt = $conn->prepare("SELECT u.*, d.DepartmentName
                                   FROM users u
                                   JOIN departments d ON u.departmentid = d.DepartmentID
                                   WHERE (u.email = ? OR u.username = ?)");
            $stmt->bind_param("ss", $identifier, $identifier);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();

               if ($password_input === $user['password'])  {
                    // Login success
                    $_SESSION['user_id'] = $user['UserID'];
                    $_SESSION['username'] = $user['Username'];
                    $_SESSION['firstname'] = $user['FirstName'];
                    $_SESSION['lastname'] = $user['LastName'];
                    $_SESSION['empid'] = $user['EmployeeID'];
                    $_SESSION['depname'] = $user['DepartmentName'];
                    $_SESSION['email'] = $user['Email'];
                    $_SESSION['role'] = $user['UserRole'];
                    $_SESSION['depid'] = $user['departmentid'];

                    // Redirect based on role
                    if ($_SESSION['role'] === 'admin' || $_SESSION['role'] === 'inventory_manager') {
                        header("Location: dashboard.php");
                    } else {
                        header("Location: home.php");
                    }
                    exit(); // Always exit after a header redirect
                } else {
                    $error_message = "Incorrect password!";
                }
            } else {
                $error_message = "User not found !";
            }
            $stmt->close();
        }

    }
    // --- Logic for Join Request Form Submission ---
    elseif (isset($_POST['join_request_submit'])) { // Check for a hidden input unique to join request form
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $employee_id = trim($_POST['employee_id'] ?? '');

        $errors = [];

        if (empty($name)) { $errors[] = "Full Name is required."; }
        if (empty($email)) { $errors[] = "Email is required."; }
        if (empty($phone)) { $errors[] = "Phone Number is required."; }
        if (empty($department)) { $errors[] = "Department is required."; }
        if (empty($employee_id)) { $errors[] = "Employee ID is required."; }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Invalid email format.";
        }
        $cleaned_phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($cleaned_phone) < 10 || strlen(trim($cleaned_phone)) > 13) {
            $errors[] = "Phone number must be between 10 and 13 digits long.";
        }

        if (!empty($errors)) {
            $_SESSION['form_message'] = ['type' => 'error', 'content' => $errors];
            // To retain form data on error, store it in session
            $_SESSION['old_form_data'] = $_POST;
        } else {
            $message = "
                New user request to join IMS:\n
                Full Name: $name\n
                Email: $email\n
                Phone Number: $phone\n
                Department: $department\n
                Employee ID: $employee_id
            ";
            $title = "Join Request";
            $type = 'Join_Request';
            $role = "admin";

            $sql = "INSERT INTO notifications (title, type, message, role, status) VALUES (?, ?, ?, ?, 'pending')";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param("ssss", $title, $type, $message, $role);
                if ($stmt->execute()) {
                    $_SESSION['form_message'] = ['type' => 'success', 'content' => "Request submitted. The system admin will review it shortly."];
                    unset($_SESSION['old_form_data']); // Clear old data on success
                } else {
                    $_SESSION['form_message'] = ['type' => 'error', 'content' => "Error: " . $stmt->error];
                }
                $stmt->close();
            } else {
                 $_SESSION['form_message'] = ['type' => 'error', 'content' => "Database prepare error: " . $conn->error];
            }
        }
        $current_form = 'join'; // Ensure we stay on the join form after submission
        header("Location: login.php?form=join"); // Redirect to ensure session message is displayed
        exit();
    }
    // --- Logic for Forgot Password Form Submission ---
    elseif (isset($_POST['forgot_password_submit'])) { // Check for a hidden input unique to forgot password form
        $email = trim($_POST['email'] ?? '');
        $employee_id = trim($_POST['employee_id'] ?? '');
        $reason = trim($_POST['reason'] ?? '');

        if ($conn->connect_error) { // Re-check connection for safety
             $_SESSION['form_message'] = ['type' => 'error', 'content' => "Database connection failed. Please try again later."];
        } else {
            $stmt = $conn->prepare("SELECT UserID FROM users WHERE Email = ? AND EmployeeID = ?");
            if ($stmt) {
                $stmt->bind_param("ss", $email, $employee_id);
                $stmt->execute();
                $stmt->store_result();

                if ($stmt->num_rows > 0) {
                    $message = "
                        Password Reset Request:\n
                        Email: $email\n
                        Employee ID: $employee_id\n
                        Reason: $reason
                    ";
                    $title = "Forgot Password Request";
                    $type = "Password_Reset";
                    $role = "admin";

                    $sql = "INSERT INTO notifications (title, type, message, role, status) VALUES (?, ?, ?, ?, 'pending')";
                    $insert_stmt = $conn->prepare($sql);
                    if ($insert_stmt) {
                        $insert_stmt->bind_param("ssss", $title, $type, $message, $role);
                        if ($insert_stmt->execute()) {
                            $_SESSION['form_message'] = ['type' => 'success', 'content' => "Request sent. Admin will contact you soon."];
                        } else {
                            $_SESSION['form_message'] = ['type' => 'error', 'content' => "Failed to send request."];
                        }
                        $insert_stmt->close();
                    } else {
                        $_SESSION['form_message'] = ['type' => 'error', 'content' => "Database prepare error for notification: " . $conn->error];
                    }
                } else {
                    $_SESSION['form_message'] = ['type' => 'error', 'content' => "No matching user found."];
                }
                $stmt->close();
            } else {
                $_SESSION['form_message'] = ['type' => 'error', 'content' => "Database prepare error: " . $conn->error];
            }
        }
        $current_form = 'forgot'; // Ensure we stay on the forgot password form after submission
        header("Location: login.php?form=forgot"); // Redirect to ensure session message is displayed
        exit();
    }
    // Important: Close connection after all POST processing
    $conn->close();
}

// Retrieve old form data for join request if available
$old_form_data = $_SESSION['old_form_data'] ?? [];
unset($_SESSION['old_form_data']); // Clear after retrieving
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IMS Login</title>
    <link rel="stylesheet" type="text/css" href="stylepas.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
    <style>
        
    </style>
</head>
<body>
    <div class="main-content-wrapper">
        <div class="login-header">
            <img src="login.png" alt="HU Logo">
            <h1>Hawassa University (IoT)</h1>
            <p>Inventory Management System (IMS)</p>
        </div>

        <div class="forms-area-wrapper">
            <div id="login-form-container" class="form-container <?php echo ($current_form === 'login') ? 'active' : ''; ?>">
                <h2>User Login</h2>
                <?php if ($current_form === 'login' && !empty($error_message)): ?>
                    <div id="loginErrorMessage" class="message-container error"><?php echo htmlspecialchars($error_message); ?></div>
                <?php endif; ?>
                <form action="login.php" method="POST">
                    <input type="hidden" name="login_submit" value="1">
                    <label for="username">Username or Email:</label>
                    <input type="text" id="username" name="username" placeholder="Enter your username or email" required>

                    <label for="password">Password:</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>

                    <button type="submit">Login to IMS</button>
                </form>

                <div class="form-footer">
                    <p>Need an IMS account? <a href="#" id="showJoinRequest">Contact System Admin</a></p>
                    <p><a href="#" id="showForgotPassword">Forgot your password? Click here</a></p>
                </div>
            </div>

            <div id="join-request-form-container" class="form-container <?php echo ($current_form === 'join') ? 'active' : ''; ?>">
                <h2>Request to Join IMS</h2>
                <?php
                if ($current_form === 'join' && isset($_SESSION['form_message'])) {
                    $message_type = $_SESSION['form_message']['type'];
                    $message_content = $_SESSION['form_message']['content'];
                    echo "<div id='joinFormMessage' class='message-container " . htmlspecialchars($message_type) . "'>";
                    if ($message_type === 'error' && is_array($message_content)) {
                        echo "<ul>";
                        foreach ($message_content as $msg) {
                            echo "<li>" . htmlspecialchars($msg) . "</li>";
                        }
                        echo "</ul>";
                    } else {
                        echo "<p>" . htmlspecialchars($message_content) . "</p>";
                    }
                    echo "</div>";
                    unset($_SESSION['form_message']);
                }
                ?>
                <form method="POST" action="login.php">
                    <input type="hidden" name="join_request_submit" value="1">

                    <label for="name">Full Name:</label>
                    <input type="text" name="name" id="name" required value="<?php echo htmlspecialchars($old_form_data['name'] ?? ''); ?>" placeholder="Your full name">

                    <label for="email">Email:</label>
                    <input type="email" name="email" id="email" required value="<?php echo htmlspecialchars($old_form_data['email'] ?? ''); ?>" placeholder="Your university email">

                    <label for="phone">Phone Number:</label>
                    <input type="text" name="phone" id="phone" required value="<?php echo htmlspecialchars($old_form_data['phone'] ?? ''); ?>" placeholder="e.g., 0912345678">

                    <div class="department-employee-group">
                        <div class="form-group-item">
                            <label for="department">Department:</label>
                            <input type="text" name="department" id="department" required value="<?php echo htmlspecialchars($old_form_data['department'] ?? ''); ?>" placeholder="Your department name">
                        </div>
                        <div class="form-group-item">
                            <label for="employee_id">Employee ID:</label>
                            <input type="text" name="employee_id" id="employee_id" required value="<?php echo htmlspecialchars($old_form_data['employee_id'] ?? ''); ?>" placeholder="Your employee ID">
                        </div>
                    </div>

                    <button type="submit" class="primary-btn">Send Request</button>
                </form>
                <div class="form-footer">
                    <a href="#" id="backToLoginFromJoin">← Back to Login</a>
                </div>
            </div>

            <div id="forgot-password-form-container" class="form-container <?php echo ($current_form === 'forgot') ? 'active' : ''; ?>">
                <h2>Forgot Password</h2>
                <?php
                if ($current_form === 'forgot' && isset($_SESSION['form_message'])) {
                    $message_content = $_SESSION['form_message']['content'] ?? $_SESSION['form_message'];
                    $message_type = $_SESSION['form_message']['type'] ?? 'success';

                    echo "<div id='forgotFormMessage' class='message-container " . htmlspecialchars($message_type) . "'>";
                    if ($message_type === 'error' && is_array($message_content)) {
                        echo "<ul>";
                        foreach ($message_content as $msg) {
                            echo "<li>" . htmlspecialchars($msg) . "</li>";
                        }
                        echo "</ul>";
                    } else {
                        echo "<p>" . htmlspecialchars($message_content) . "</p>";
                    }
                    echo "</div>";
                    unset($_SESSION['form_message']);
                }
                ?>
                <form method="POST" action="login.php">
                    <input type="hidden" name="forgot_password_submit" value="1">
                    <label for="forgot_email">Email:</label>
                    <input type="email" name="email" id="forgot_email" required placeholder="Your registered email">

                    <label for="forgot_employee_id">Employee ID:</label>
                    <input type="text" name="employee_id" id="forgot_employee_id" required placeholder="Your employee ID">

                    <label for="reason">Reason (Optional):</label>
                    <textarea name="reason" id="reason" rows="4" placeholder="Explain why you need a reset (e.g., lost phone, forgotten password)"></textarea>

                    <button type="submit" class="primary-btn">Request Password Reset</button>
                    <div class="form-footer">
                        <a href="#" id="backToLoginFromForgot">← Back to Login</a>
                    </div>
                </form>
            </div>
        </div> </div> <script>
        document.addEventListener('DOMContentLoaded', function() {
            const loginContainer = document.getElementById('login-form-container');
            const joinRequestContainer = document.getElementById('join-request-form-container');
            const forgotPasswordContainer = document.getElementById('forgot-password-form-container');

            const showJoinRequestLink = document.getElementById('showJoinRequest');
            const showForgotPasswordLink = document.getElementById('showForgotPassword');
            const backToLoginFromJoinLink = document.getElementById('backToLoginFromJoin');
            const backToLoginFromForgotLink = document.getElementById('backToLoginFromForgot');

            function showForm(formName) {
                // Deactivate all first
                loginContainer.classList.remove('active');
                joinRequestContainer.classList.remove('active');
                forgotPasswordContainer.classList.remove('active');

                // Hide all initially for transition
                loginContainer.style.display = 'none';
                joinRequestContainer.style.display = 'none';
                forgotPasswordContainer.style.display = 'none';

                // Give a tiny delay for display:none to take effect before adding active class
                setTimeout(() => {
                    let targetForm;
                    if (formName === 'login') {
                        targetForm = loginContainer;
                    } else if (formName === 'join') {
                        targetForm = joinRequestContainer;
                    } else if (formName === 'forgot') {
                        targetForm = forgotPasswordContainer;
                    }

                    if (targetForm) {
                        targetForm.style.display = 'flex'; // Show the target form
                        // Force reflow for transition to work if display was none
                        void targetForm.offsetWidth;
                        targetForm.classList.add('active'); // Add active class to start transition
                    }
                }, 10); // Small delay

                // Update URL
                const newUrl = new URL(window.location.href);
                if (formName === 'login') {
                    newUrl.searchParams.delete('form');
                } else {
                    newUrl.searchParams.set('form', formName);
                }
                window.history.pushState({ path: newUrl.href }, '', newUrl.href);

                hideMessagesAuto();
            }

            // Event Listeners
            if (showJoinRequestLink) {
                showJoinRequestLink.addEventListener('click', function(event) {
                    event.preventDefault();
                    showForm('join');
                });
            }

            if (showForgotPasswordLink) {
                showForgotPasswordLink.addEventListener('click', function(event) {
                    event.preventDefault();
                    showForm('forgot');
                });
            }

            if (backToLoginFromJoinLink) {
                backToLoginFromJoinLink.addEventListener('click', function(event) {
                    event.preventDefault();
                    showForm('login');
                });
            }

            if (backToLoginFromForgotLink) {
                backToLoginFromForgotLink.addEventListener('click', function(event) {
                    event.preventDefault();
                    showForm('login');
                });
            }

            // Auto-hide messages
            function hideMessagesAuto() {
                const messages = document.querySelectorAll('.message-container');
                messages.forEach(message => {
                    if (message.style.display !== 'none' && message.style.opacity !== '0' && !message.dataset.timeoutSet) {
                        const messageId = message.id;
                        let timeoutDuration = 5000;

                        if (messageId === 'loginErrorMessage') {
                            timeoutDuration = 6000;
                        }

                        message.dataset.timeoutSet = 'true';
                        setTimeout(() => {
                            message.style.opacity = '0';
                            setTimeout(() => {
                                message.style.display = 'none';
                                delete message.dataset.timeoutSet;
                            }, 500);
                        }, timeoutDuration);
                    }
                });
            }

            // Initialize form display based on URL
            const initialForm = new URLSearchParams(window.location.search).get('form');
            if (initialForm) {
                showForm(initialForm);
            } else {
                showForm('login'); // Default to login if no parameter
            }

            hideMessagesAuto();
        });
    </script>
</body>
</html>