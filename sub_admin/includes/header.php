<?php
session_start();
include('includes/db_connect.php');

// Check if sub_admin is logged in
if (!isset($_SESSION['sub_admin_id'])) {
    header("Location: sa_login.php");
    exit();
}

// Fetch org_name from sub_admin table
$stmt = $conn->prepare("SELECT org_name FROM sub_admin WHERE id = ?");
$stmt->bind_param("i", $_SESSION['sub_admin_id']);
$stmt->execute();
$stmt->bind_result($org_name);
$stmt->fetch();
$stmt->close();
?>

<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="description" content="Admin Dashboard">
    <meta name="author" content="">

    <title>Sub-Admin Dashboard</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto&display=swap" rel="stylesheet">

    <!-- Feather Icons -->
    <script src="https://unpkg.com/feather-icons"></script>
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../css/style.css">
  </head>
  <body style="font-family: 'Roboto', sans-serif;">
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
      <div class="container-fluid">
        <a class="navbar-brand" href="sa_dashboard.php"><?php echo htmlspecialchars($org_name); ?></a>
        <ul class="navbar-nav ms-auto">
          <li class="nav-item">
            <a class="nav-link" href="logout.php">Logout</a>
          </li>
        </ul>
      </div>
    </nav>