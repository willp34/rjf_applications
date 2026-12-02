<?php
    class RJF_Admin_Applications {

        private RJF_Application_Manager $manager ;

        public function __construct(){
            $this->manager = new RJF_Application_Manager ;
        }

        public function render(){

            if(isset($_GET['job'])){
                $this->render_applications((int) $_GET['job']);
                return ;
            }

            $this->render_jobs();
        }

        public function render_jobs()
        {
            $table = new RJF_Application_List_Table(
                $this->manager,
                false
            );

            $table->prepare_items();

            echo '<div class="wrap">';
            echo '<h1>Applications</h1>';
            $table->display();
            echo '</div>';
        }

        public function render_applications($job_id)
        {
            $table = new RJF_Application_List_Table(
                $this->manager,
                true,
                $job_id
            );

            $table->prepare_items();

            echo '<div class="wrap">';
            echo '<h1>Applicants</h1>';

            echo '<p><a href="?page=job-feed-applications">&larr; Back to Jobs</a></p>';

            $table->display();

            echo '</div>';
        }

    }

