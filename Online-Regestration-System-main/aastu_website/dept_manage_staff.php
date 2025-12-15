<?php

require_once 'db_connect.php';
require_once 'helpers.php';

// Check if user is logged in and is a department head
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'dept_head') {
    header('Location: login.php');
    exit();
}

// Get department head's assigned department
$dept_head_id = $_SESSION['user_id'];
$department = '';
try {
    $stmt = $conn->prepare("SELECT assigned_department FROM users WHERE id = ?");
    $stmt->bind_param("i", $dept_head_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        $department = $row['assigned_department'];
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching department: " . $e->getMessage();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_staff':
                $username = $_POST['username'];
                $email = $_POST['email'];
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $tasks = implode(',', $_POST['tasks']);

                try {
                    // Start transaction
                    $conn->begin_transaction();

                    // Insert into users table
                    $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, staff_role) VALUES (?, ?, ?, 'staff', 'department')");
                    $stmt->bind_param("sss", $username, $email, $password);
                    $stmt->execute();
                    $user_id = $conn->insert_id;

                    // Insert into department_staff table
                    $stmt = $conn->prepare("INSERT INTO department_staff (user_id, department, assigned_tasks) VALUES (?, ?, ?)");
                    $stmt->bind_param("iss", $user_id, $department, $tasks);
                    $stmt->execute();

                    $conn->commit();
                    $_SESSION['success'] = "Staff member added successfully.";
                    // Log the action
                    logAction('create', 'Staff member', "Added new staff member: {$username} to department: {$department}");
                } catch (Exception $e) {
                    $conn->rollback();
                    $_SESSION['error'] = "Error adding staff member: " . $e->getMessage();
                }
                break;

            case 'remove_staff':
                $staff_id = $_POST['staff_id'];
                try {
                    $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND role = 'staff'");
                    $stmt->bind_param("i", $staff_id);
                    $stmt->execute();
                    $_SESSION['success'] = "Staff member removed successfully.";
                    // Log the action
                    logAction('delete', 'Staff member', "Removed staff member: {$username} from department: {$department}");
                } catch (Exception $e) {
                    $_SESSION['error'] = "Error removing staff member: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get current staff members
$staff_members = [];
try {
    $stmt = $conn->prepare("
        SELECT u.id, u.username, u.email, ds.assigned_tasks
        FROM users u
        JOIN department_staff ds ON u.id = ds.user_id
        WHERE ds.department = ? AND u.role = 'staff'
        ORDER BY u.username
    ");
    $stmt->bind_param("s", $department);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $staff_members[] = $row;
    }
} catch (Exception $e) {
    $_SESSION['error'] = "Error fetching staff members: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Department Staff - AASTU</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" type="image/png" href="./images/logo_icon.png" sizes="64x64" style="border-radius:50%;">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', 'Roboto', Arial, sans-serif;
            background: #f4f7fa;
            color: #222;
        }
        .staff-container {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(44, 62, 80, 0.10);
            padding: 40px 32px 32px 32px;
            margin-top: 80px;
            max-width: 1100px;
            margin-left: auto;
            margin-right: auto;
        }
        .staff-header {
            text-align: center;
            margin-bottom: 40px;
        }
        .staff-header h1 {
            color: #0a2351;
            font-size: 3.3rem;
            margin-bottom: 10px;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .staff-header p {
            color: #444;
            font-size: 2rem;
        }
        .staff-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 32px;
            margin-bottom: 40px;
        }
        .staff-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 28px 24px 24px 24px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .staff-card h3 {
            color: #1a237e;
            font-size: 2.5rem;
            margin-bottom: 18px;
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: 500;
            color: #1a237e;
        }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 1rem;
            background: #f8f9fa;
            transition: border 0.2s;
        }
        .form-group input:focus {
            border: 1.5px solid #3498db;
            outline: none;
        }
        .checkbox-group {
            display: flex;
            gap: 24px;
            margin-top: 8px;
        }
        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 1rem;
        }
        .btn {
            padding: 11px 22px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.2s, box-shadow 0.2s;
            box-shadow: 0 2px 8px rgba(44, 62, 80, 0.07);
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary {
            background-color: #3498db;
            color: #fff;
            font-size: 1.4rem;
        }
        .btn-primary:hover {
            background-color: #217dbb;
        }
        .btn-danger {
            background-color: #e74c3c;
            color: #fff;
        }
        .btn-danger:hover {
            background-color: #c0392b;
        }
        .staff-list {
            margin-top: 20px;
        }
        .staff-list h2 {
            color: #1a237e;
            font-size: 1.15rem;
            margin-bottom: 18px;
            font-weight: 600;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
            font-size: 1.5rem;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
        }
        .table th,
        .table td {
            padding: 13px 10px;
            text-align: left;
            border-bottom: 1px solid #e3e3e3;
        }
        .table th {
            background-color: #f1f5fb;
            font-size: 1.7rem;
            font-weight: 600;
            color: #1a237e;
        }
        .table tr:last-child td {
            border-bottom: none;
        }
        .task-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 1rem;
            margin-right: 6px;
            background-color: #3498db;
            color: white;
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        .alert {
            padding: 14px 20px;
            border-radius: 6px;
            margin-bottom: 22px;
            font-size: 1.5rem;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        @media (max-width: 700px) {
            .staff-container {
                padding: 18px 4px;
            }
            .staff-grid {
                grid-template-columns: 1fr;
            }
            .staff-card {
                padding: 18px 8px;
            }
            .table th, .table td {
                padding: 10px 4px;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <div class="staff-container">
        <div class="staff-header">
            <h1><i class="fas fa-users-cog"></i> Manage Department Staff</h1>
            <p>Add and manage staff members for <strong><?php echo htmlspecialchars($department); ?></strong></p>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger">
                <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <div class="staff-grid">
            <!-- Add Staff Form -->
            <div class="staff-card">
                <h3><i class="fas fa-user-plus"></i> Add New Staff Member</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add_staff">
                    
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" required autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" required autocomplete="off">
                    </div>

                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" required autocomplete="new-password">
                    </div>

                    <div class="form-group">
                        <label>Assigned Tasks:</label>
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" id="task_registration" name="tasks[]" value="registration">
                                <label for="task_registration">Student Registration</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" id="task_cost_sharing" name="tasks[]" value="cost_sharing">
                                <label for="task_cost_sharing">Cost Sharing</label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> Add Staff Member</button>
                </form>
            </div>

            <!-- Staff List -->
            <div class="staff-card">
                <h3><i class="fas fa-users"></i> Current Staff Members</h3>
                <div class="staff-list">
                    <?php if (empty($staff_members)): ?>
                        <p style="color:#888;">No staff members assigned yet.</p>
                    <?php else: ?>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Assigned Tasks</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($staff_members as $staff): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($staff['username']); ?></td>
                                        <td><?php echo htmlspecialchars($staff['email']); ?></td>
                                        <td>
                                            <?php 
                                            $tasks = explode(',', $staff['assigned_tasks']);
                                            foreach ($tasks as $task) {
                                                echo '<span class="task-badge">' . ucfirst(str_replace('_', ' ', $task)) . '</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <form method="POST" action="" style="display: inline;">
                                                <input type="hidden" name="action" value="remove_staff">
                                                <input type="hidden" name="staff_id" value="<?php echo $staff['id']; ?>">
                                                <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to remove this staff member?')">
                                                    <i class="fas fa-trash-alt"></i> Remove
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
</body>
</html>