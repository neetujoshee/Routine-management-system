<?php
include('includes/db_connect.php');

$error = '';
$success = '';

if (!isset($_GET['org_id']) || !is_numeric($_GET['org_id'])) {
    die('<div style="padding:20px; font-size:18px;">Invalid access. Please select your organization from the homepage.</div>');
}

$org_id = (int)$_GET['org_id'];

// Fetch org_name
$stmt = $conn->prepare("SELECT org_name FROM sub_admin WHERE id = ? AND approval = 1");
$stmt->bind_param('i', $org_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die('<div style="padding:20px; font-size:18px;">Organization not found or not approved.</div>');
}

$org_data = $result->fetch_assoc();
$org_name = $org_data['org_name'];
$table_slug = preg_replace('/[^a-zA-Z0-9]/', '_', strtolower($org_name)) . "_" . $org_id;

// Check if sub-admin table exists
$check_table = $conn->query("SHOW TABLES LIKE '$table_slug'");
if ($check_table->num_rows === 0) {
    die("<div style='padding:20px; font-size:18px;'>⚠️ Waiting for <strong>$org_name</strong> to upload their member list.</div>");
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $reg_no = trim($_POST['reg_no']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password']; // NOTE: Use password_hash() in production
    $department = trim($_POST['department']);
    $phone = trim($_POST['phone']);

    if (empty($reg_no) || empty($name) || empty($email) || empty($password) || empty($department) || empty($phone)) {
        $error = "Please fill in all the fields.";
    } else {
        // Check if reg_no is listed in sub-admin table
        $check_reg = $conn->prepare("SELECT 1 FROM `$table_slug` WHERE teacher_reg = ?");
        $check_reg->bind_param('s', $reg_no);
        $check_reg->execute();
        $reg_result = $check_reg->get_result();

        if ($reg_result->num_rows === 0) {
    $error = "⚠️ You are not in the teacher list of $org_name.";
    echo "
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Redirecting...</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                text-align: center;
                margin-top: 100px;
            }
            .error {
                color: red;
                font-size: 20px;
                font-weight: bold;
            }
        </style>
        <script>
            setTimeout(function() {
                window.location.href = 't_login.php?status=failed';
            }, 3000);
        </script>
    </head>
    <body>
        <div class='error'>$error</div>
        <p>You will be redirected shortly...</p>
    </body>
    </html>
    ";
    exit();
}


        else {
            $insert = $conn->prepare("INSERT INTO teacher (reg_no, name, email, password, department, phone, org_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $insert->bind_param("ssssssi", $reg_no, $name, $email, $password, $department, $phone, $org_id);
            if ($insert->execute()) {
              $success = "✅ Registration successful!";
                header("Location: t_login.php?status=success");
                exit();
            } else {
                header("Location: t_login.php?status=failed");
                exit();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Teacher Registration - <?= htmlspecialchars($org_name) ?></title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet">

    <style>
        body, html {
            margin: 0;
            padding: 0;
            font-family: 'Roboto', sans-serif;
        }

        .register-page {
            min-height: 100vh;
            background: url('img/tregister.jpg') no-repeat center center/cover;
            padding: 30px;
            backdrop-filter: blur(2px);
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .register-card {
            background-color: rgba(255, 255, 255, 0.3);
            border-radius: 15px;
            width: 100%;
            max-width: 800px;
            padding: 40px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        }

        .form-control {
            background-color: rgba(255, 255, 255, 0.6);
            border: none;
            color: #000;
        }

        .form-control::placeholder {
            color: #333;
        }

        .btn-primary {
            font-weight: bold;
            background-color: #00695c;
            border-color: #00695c;
        }

        .btn-primary:hover {
            background-color: #004d40;
            border-color: #004d40;
        }

        @media (max-width: 768px) {
            .register-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>

<div class="register-page">
    <div class="register-card">
        <h3 class="text-center mb-4">Teacher Registration for <br><span class="text-primary"><?= htmlspecialchars($org_name) ?></span></h3>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Registration Number</label>
                <input type="text" name="reg_no" class="form-control" placeholder="Enter your registration number" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" placeholder="Enter your full name" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" placeholder="Enter email" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Enter password" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Department</label>
                <input type="text" name="department" class="form-control" placeholder="Enter department" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" placeholder="Enter phone number" required>
            </div>

            <button type="submit" class="btn btn-primary w-100">Register</button>
             <div class="text-center mt-3">
                            Already have an account? <a href="t_login.php" class="text-primary">Login here</a>
                        </div>
        </form>
    </div>
</div>

</body>
</html>
