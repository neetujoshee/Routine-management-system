<?php
session_start();
include('includes/db_connect.php');

if (!isset($_SESSION['student_id'])) {
    header('Location: s_login.php');
    exit;
}

$student_id = $_SESSION['student_id'];
$query = $conn->prepare("SELECT * FROM student WHERE id = ?");
$query->bind_param("i", $student_id);
$query->execute();
$student = $query->get_result()->fetch_assoc();
$student_name = $student['name'];
$org_id = $student['org_id'];
$tick = $student['tick'];

// Check if tick is 0, redirect to profile page and update tick to 1
if ($tick == 0) {
    // Update tick to 1 in the database
    $update_query = $conn->prepare("UPDATE student SET tick = 1 WHERE id = ?");
    $update_query->bind_param("i", $student_id);
    $update_query->execute();
    $update_query->close();
    
    // Redirect to profile page
    header('Location: s_profile.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Student Dashboard</title>
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
     <link rel="stylesheet" href="css/s_dashboard.css" />
</head>
<body>

<!-- Header -->
<div class="header d-flex justify-content-between align-items-center">
  <div class="d-flex align-items-center text-white">
    <h5 class="me-4 mb-0"><?= htmlspecialchars($student_name) ?></h5>
    <div class="nav-buttons d-flex gap-2">
      <a class="nav-link-box" href="#home">Home</a>
      <a class="nav-link-box" href="#schedule">Schedule</a>
      <a class="nav-link-box" href="s_profile.php">Profile</a>
    </div>
  </div>
  <a href="logout.php" class="logout-btn">Logout</a>
</div>


<!-- Body Section -->
<div class="container py-5">
  <!-- New Class Schedule Section -->
  <div id="home">
    <h3 class="section-title">New Class Schedule</h3>
    <div class="schedule-table">
      <?php
        $sched_query = $conn->prepare("SELECT * FROM schedule WHERE org_id = ? ORDER BY date DESC LIMIT 1");
        $sched_query->bind_param("i", $org_id);
        $sched_query->execute();
        $schedule_result = $sched_query->get_result();
        if ($schedule_result->num_rows > 0):
          $sched = $schedule_result->fetch_assoc();
      ?>
          <table class="table table-bordered">
            <thead>
              <tr>
                <th>Date</th>
                <th>Time</th>
                <th>Subject</th>
                <th>Instructor</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td><?= htmlspecialchars($sched['date']) ?></td>
                <td><?= htmlspecialchars($sched['time']) ?></td>
                <td><?= htmlspecialchars($sched['subject']) ?></td>
                <td><?= htmlspecialchars($sched['instructor']) ?></td>
              </tr>
            </tbody>
          </table>
      <?php else: ?>
        <p class="text-muted">No new schedules yet. Please wait while your organization creates a new one.</p>
      <?php endif; ?>

      <!-- Comment Box -->
      <div class="comment-box text-end">
        <textarea class="form-control mb-2" rows="2" placeholder="Leave a comment..."></textarea>
        <button class="btn btn-primary">Comment</button>
      </div>
    </div>
  </div>

  <!-- Schedule History Section -->
  <div id="schedule" class="mt-5">
    <h3 class="section-title">Schedules</h3>
    <div class="circle-boxes">
      <?php
        $history_query = $conn->prepare("SELECT date FROM schedule WHERE org_id = ? ORDER BY date DESC LIMIT 6");
        $history_query->bind_param("i", $org_id);
        $history_query->execute();
        $history_result = $history_query->get_result();
        while ($row = $history_result->fetch_assoc()):
      ?>
        <div class="circle-box">
          <?= htmlspecialchars($row['date']) ?>
        </div>
      <?php endwhile; ?>
    </div>
    <div class="text-end mt-3">
      <a href="schedules.php" class="btn btn-outline-light">View All</a>
    </div>
  </div>

  <!-- Profile Section -->
  <!-- <div id="profile" class="mt-5">
    <h3 class="section-title">Update Profile</h3>
    <form action="update_profile.php" method="POST" class="bg-white p-4 rounded shadow">
      <div class="mb-3">
        <label for="name" class="form-label">Full Name</label>
        <input type="text" name="name" id="name" value="<?= htmlspecialchars($student['name']) ?>" class="form-control">
      </div>
      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" name="email" id="email" value="<?= htmlspecialchars($student['email']) ?>" class="form-control">
      </div>
      <button type="submit" class="btn btn-success">Update</button>
    </form>
  </div> -->
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
