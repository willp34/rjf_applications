
<div class='job-item'>
            <h3>
                <a href="<?php echo esc_url(get_permalink($job->ID)); ?>" target="blank">
                <?php echo esc_html($job->post_title); ?>
                </a>
            </h3>
        <div>
            <?php echo wp_kses_post($job->post_content) ?>
        </div>


        <!-- example meta fields -->

        <p><strong>Location:</strong> <?php echo esc_html(get_post_meta($job->ID, 'location', true)) ?></p>
        <p><strong>Salary:</strong> <?php echo esc_html(get_post_meta($job->ID, 'salary', true)) ?></p>
        <p><strong>Department:</strong> <?php echo esc_html(get_post_meta($job->ID, 'department', true)) ?> </p>

        <p><strong>Industry:</strong> <?php echo esc_html(get_post_meta($job->ID, 'industry', true)) ?> </p>

        <p><strong> Job Type:</strong>  <?php echo esc_html(get_post_meta($job->ID, 'jobType', true))?> </p>
        <p> <a class="more-link" href="<?php echo esc_url(get_permalink($job->ID));  ?> "> Read More </a>
        </p>
        <button
        class="rjf-open-modal"
        data-job-id="<?php echo esc_attr($job->ID); ?>"
        >
        View Details
        </button>

</div>
