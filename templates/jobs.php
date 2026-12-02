<?php
    $number_of_jobs = wp_count_posts('job')->publish;

?>

<div class='jobs-feed' >
    <p>Number of jobs found:(  <?php echo $number_of_jobs ?>)</p>

    <?php
    if(empty($jobs)){
        echo "<p>No jobs found.</p>";
        return;
    }

    foreach($jobs as $job): ?>
    <?php include __DIR__ . '/partials/job-item.php'; ?>
    <?php endforeach; ?>
</div>
