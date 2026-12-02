<?php

class RJF_Job_Display {


    protected $listOfJobs;
    public function __construct(){

         // shortcut code
        add_shortcode('jobs_feed', array($this, 'render'));
        //Modal
        add_action('wp_footer', array($this, 'rjf_render_modal'));

        //Modal functonality
        add_action('wp_enqueue_scripts', array($this, 'rjf_enqueue_modal_assets')) ;

        // add priviliges

        add_action('wp_ajax_rjf_get_single_job', array($this,'rjf_get_single_job'));
        add_action('wp_ajax_nopriv_rjf_get_single_job', array($this,'rjf_get_single_job'));
    }
    public function rjf_enqueue_modal_assets(){

        wp_enqueue_style(
            'rjf-jobs_feed-css',
            plugin_dir_url(__DIR__) . 'assets/styles/job_feed.css',
                         [],
                         '1.0'
        );
        wp_enqueue_style(
            'rjf-modal-css',
            plugin_dir_url(__DIR__) . 'assets/styles/modal.css',
                         [],
                         '1.0'
        );

        wp_enqueue_script(
            'rjf-modal-js',
            plugin_dir_url(__DIR__) . 'assets/js/modal.js',
                          [],
                          '1.0',
                          true
        );

        wp_localize_script(
            'rjf-modal-js',
            'rjf_ajax',
            [
                'ajax_url' => admin_url('admin-ajax.php')
            ]
        );
    }


    public function get_jobs(){


     /*   $args = [
            'post_type'      => 'job',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ];

        $jobs = new WP_Query($args);
        */
        $jobs = get_posts([
            'post_type' => 'job',
            'numberposts' => 10
        ]);

        if(empty($jobs)){
            return  null ;//"<p>No jobs found.</p>";

        }
        $this->listOfJobs = $jobs;
        return $this->listOfJobs;

    }

    public function render(){
        $jobs_old = $this->get_jobs();

        $filters = new RJF_Job_Filters();
        $jobs   = new RJF_Job_Query();
        $jobs = $jobs->get_jobs();
        //$list    = new RJF_Job_List();
        echo $filters->render();
        $template = locate_template('rjf/templates');

        if(!$template){

            $template = plugin_dir_path(__DIR__) . 'templates/jobs.php';
        }
        ob_start();
        include $template ;
        return ob_get_clean();
    }

    /*
     * Render single Job
     *
     */
    public function rjf_get_single_job() {

        $job_id = intval($_POST['job_id']);

        $job = get_post($job_id);

        if (!$job) {

            wp_die('Job not found');

        }

        // Meta fields
        $salary   = get_post_meta($job_id, 'salary', true);
        $location = get_post_meta($job_id, 'location', true);
        $type     = get_post_meta($job_id, 'jobType', true);
        $department     = get_post_meta($job_id, 'department', true);
        $industry     = get_post_meta($job_id, 'industry', true);

        ?>


        <div class="rjf-job-modal-content">

        <h2>
        <?php echo esc_html($job->post_title); ?>
        </h2>

        <p>
        <strong>Location:</strong>
        <?php echo esc_html($location); ?>
        </p>

        <p>
        <strong>Salary:</strong>
        <?php echo esc_html($salary); ?>
        </p>

        <p>
        <strong>Job Type:</strong>
        <?php echo esc_html($type); ?>
        </p>

        <p>
        <strong>Department:</strong>
        <?php echo esc_html($department); ?>
        </p>
        <p>
        <strong>Industry:</strong>
        <?php echo esc_html($industry); ?>
        </p>

        <div class="rjf-job-description">
        <?php echo wpautop($job->post_content); ?>
        </div>
    </div>

        <?php

        wp_die();
    }
    function rjf_render_modal(){
        ?>
        <div id="rjf-modal" class="rjf-modal">
            <div class="rjf-modal-content">

            <span class="rjf-close">&times;</span>

            <div id="rjf-modal-body">
                <div id="rjf-job-content"></div>

                <div id="rjf-form">
                    <?php echo do_shortcode('[wpforms id="6289"]'); ?>
                </div>
            </div>
            </div>
        </div>
        <?php
    }

}
