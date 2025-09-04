
<?php include('includes/header.php'); ?>
<?php include('includes/sidebar.php'); ?>

<main role="main" class="col-md-9 ml-sm-auto col-lg-10 px-md-4">
  <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2"><?php echo htmlspecialchars($org_name); ?> </h1>
  </div>

  <div class="row">
    <div class="col-md-4">
      <div class="card text-white bg-primary mb-3">
        <div class="card-body">
          <h5 class="card-title">Total Teachers</h5>
          <p class="card-text">42</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card text-white bg-success mb-3">
        <div class="card-body">
          <h5 class="card-title">Total Students</h5>
          <p class="card-text">20</p>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card text-white bg-warning mb-3">
        <div class="card-body">
          <h5 class="card-title">Pending Approvals</h5>
          <p class="card-text">6</p>
        </div>
      </div>
    </div>
  </div>
</main>

<?php include('includes/footer.php'); ?>
