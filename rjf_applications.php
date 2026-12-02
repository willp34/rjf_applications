<?php
/**
 * Plugin Name: Job Application system
 * Description: Manages Applications for Sites. Based on Recruitment Job feed
 * Version: 1.0
 * Author: William Pritchard
 * Requires Plugins: RJF
 */


require_once __DIR__. '/inc/rjf-job-display.php';



// job filters
require_once __DIR__. '/inc/jobs/rjf-job-queries.php';
require_once __DIR__. '/inc/jobs/rjf-job-filters.php';


if (!defined('ABSPATH')) exit;


class recruitment_application_system {

    public function __construct(){

        new RJF_Job_Display();
    }

}

new recruitment_application_system();
