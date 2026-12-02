<?php

    class RJF_Application_Manager {

        /**
         * Get All jobs
         */

        public function get_jobs(){

            $jobs = get_posts([
                'post_type'      => 'job',
                'posts_per_page' => -1,
                'orderby'        => 'title',
                'order'          => 'ASC'
            ]);

            $jobs_with_applications = [];

            foreach ($jobs as $job) {

                $applications = get_posts([
                    'post_type'      => 'applicant',
                    'posts_per_page' => 1,
                    'meta_query'     => [
                        [
                            'key'   => 'job_id',
                            'value' => $job->ID
                        ]
                    ]
                ]);

                if (!empty($applications)) {
                    $jobs_with_applications[] = $job;
                }
            }

            return $jobs_with_applications;
        }

        /**
         * Get number of Applications for a job.
         */

        public function get_application_count($job_id){

            $query = new WP_Query([

                'post_type' => 'applicant',
                'posts_per_page' => -1,
                'fields' => 'ids',
                'meta_query'     => [
                    [
                        'key'   => 'job_id',
                        'value' => $job_id
                    ]
                ]
            ]);
            return $query->found_posts;
        }

        /*
         *  Get all applications for a job
         */

        public function get_applications($job_id){
            return get_posts([
                'post_type'      => 'applicant',
                'posts_per_page' => -1,
                'orderby'        => 'date',
                'order'          => 'DESC',
                'meta_query'     => [
                    [
                        'key'   => 'job_id',
                        'value' => $job_id
                    ]
                ]
            ]);
        }
    }
