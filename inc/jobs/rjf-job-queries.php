<?php

    class RJF_Job_Query
    {

        public function __construct(){

        }
        public function get_jobs(){

        $args = [
            'post_type'      => 'job',
            'post_status'    => 'publish',
            'posts_per_page' => 10,
            'paged'          => max(
                1,
                get_query_var('paged') ?: get_query_var('page')
            ),
        ];

        // Keyword search
        if (!empty($_GET['job_search'])) {
            $args['s'] = sanitize_text_field(
                wp_unslash($_GET['job_search'])
            );
        }

        // Category filter
        if (!empty($_GET['job_category'])) {

            $categories = array_map(
                'sanitize_text_field',
                (array) $_GET['job_category']
            );

            $args['tax_query'] = [
                [
                    'taxonomy' => 'job_category',
                    'field'    => 'slug',
                    'terms'    => $categories,
                ],
            ];
        }
        print_r($args);
        $query = new WP_Query($args) ;
        return $query->posts;

        }
    }
