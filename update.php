<?php
// --- Handle Form Submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $department_id = $_POST['department_id'];

    // Update user basic info
    $update_sql = "UPDATE users SET Username=?, FirstName=?, LastName=?, Email=?, phone_no=?, department_id=? WHERE UserID=?";
    $stmt = $conn->prepare($update_sql);
    $stmt->bind_param("ssssssi", $username, $first_name, $last_name, $email, $phone, $department_id, $user_id);
    $stmt->execute();

    // Password change
    if (!empty($_POST['old_password']) && !empty($_POST['new_password']) && !empty($_POST['confirm_password'])) {
        $old_password = $_POST['old_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Fetch existing hashed password
        $check_pass = $conn->prepare("SELECT password FROM users WHERE UserID = ?");
        $check_pass->bind_param("i", $user_id);
        $check_pass->execute();
        $result = $check_pass->get_result();
        $row = $result->fetch_assoc();

        if (password_verify($old_password, $row['password'])) {
            if ($new_password === $confirm_password) {
                $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
                $update_pass = $conn->prepare("UPDATE users SET password = ? WHERE UserID = ?");
                $update_pass->bind_param("si", $new_hashed, $user_id);
                $update_pass->execute();
                echo \"<script>alert('Password updated successfully!');</script>\";
            } else {
                echo \"<script>alert('New passwords do not match.');</script>\";
            }
        } else {
            echo \"<script>alert('Old password is incorrect.');</script>\";
        }
    }

    echo \"<script>alert('Profile updated successfully!'); window.location.href='';</script>\";
}
?>