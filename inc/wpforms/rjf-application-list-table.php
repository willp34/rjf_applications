<?php

if (!class_exists('WP_List_Table')) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

    class RJF_Application_List_table extends WP_List_Table
    {
        private RJF_Application_Manager $manager ;
        private bool $showApplicants;
        private int $jobId;

        public function __construct(RJF_Application_Manager $manager,
                                    bool $showApplicants =false,
                                    int $jobId =0){
            parent::__construct([
                'singular' => 'application',
                'plural'   => 'applications',
                'ajax'     => false
            ]);
            $this->manager = $manager;
            $this->showApplicants = $showApplicants ;
            $this->jobId = $jobId;

        }

        public function prepare_items(){

            $columns  = $this->get_columns();
            $hidden   = [];
            $sortable = [];

            $this->_column_headers = [$columns, $hidden, $sortable];


            if($this->showApplicants){
                $this->items = $this->manager->get_applications($this->jobId);
            }
            else{
                $this->items = $this->manager->get_jobs();

            }
        }

        public function get_columns(){

            $Applicants = [
                'name'  => 'Applicant',
                'email' => 'Email',
                'date'  => 'Applied',
                'cv'    => 'CV'
            ];

            $jobApplications =  [
                'title' => 'Job',
                'count' => 'Applications'
            ];
            if($this->showApplicants){
                    return $Applicants;
            }
            return $jobApplications;
        }

        protected function column_default($item, $column_name){
            if($this->showApplicants){
                switch ($column_name) {

                    case 'name':
                        return get_the_title($item->ID);//get_post_meta($item->ID, 'applicant_name', true);

                    case 'email':
                        return get_post_meta($item->ID, 'email', true);

                    case 'date':
                        return get_the_date('', $item);

                    case 'cv':

                        $cv = get_post_meta($item->ID, 'cv_url', true);

                        if (!$cv) {
                            return '-';
                        }

                        return sprintf(
                            '<a href="%s" target="_blank">View CV</a>',
                            esc_url($cv)
                        );
                }
            }

        switch ($column_name) {

            case 'title':

                return sprintf(
                    '<a href="?page=job-feed-applications&job=%d">%s</a>',
                    $item->ID,
                    esc_html($item->post_title)
                );

            case 'count':

                $count = $this->manager->get_application_count($item->ID);

                return sprintf(
                    '<a href="?page=job-feed-applications&job=%d">%d</a>',
                    $item->ID,
                    $count
                );
        }

        return '';
        }
    }
