<?php

    class RJF_Application_Form  {

        private const FORM_ID = 6289;
        private const CV_FIELD_ID = 35;
        private const UPLOAD_SUBDIR = '/wpforms/applications';

        private $current_job_folder ='';


        public function __construct()
        {
            // process Application form on modal
                add_action('wpforms_process_complete',
                       array($this,'create_applicant_from_wpforms'),10,4);
        }


    /**
     * Process completed WPForms application.
     */
        public function create_applicant_from_wpforms(
            $fields,
            $entry = [],
            $form_data = [],
            $entry_id = 0
        ){


            if(!$this->is_application_form( $form_data)){
                return;
            }

            $data = $this->get_application_data($fields);
            if(!$data){
                return ;
            }

            if ($this->is_duplicate($data['email'], $data['job_id'])) {
                $this->log(
                    'Duplicate application prevented: ' . $data['email']
                );

                return;
            }

            $cv_url = $this->upload_cv( $data['job_id']);

            if (!$cv_url) {
                $this->log('Application rejected: CV upload failed.');
                return;
            }

             $applicant_id = $this->create_applicant($data);

             if (!$applicant_id) {
                return;
            }


            $this->save_applicant_meta(
                $applicant_id,
                $data,
                $cv_url
            );
        }

        /**
        * Check whether this is the correct WPForms form.
        */
        private function is_application_form($form_data)
        {
            return isset($form_data['id'])
                && (int) $form_data['id'] === self::FORM_ID;
        }

        /**
         * Extract and sanitise application data.
         */

        private function get_application_data($fields)
        {
            if (
                empty($fields[1]['first']) ||
                empty($fields[1]['last']) ||
                empty($fields[2]['value']) ||
                empty($fields[11]['value'])
            ) {
                $this->log('Application rejected: required fields missing.');

                return false;
            }

            $first_name = sanitize_text_field(
                $fields[1]['first']
            );

            $last_name = sanitize_text_field(
                $fields[1]['last']
            );

            $email = sanitize_email(
                $fields[2]['value']
            );

            $mobile = sanitize_text_field(
                $fields[4]['value'] ?? ''
            );

            $job_id = absint(
                $fields[11]['value']
            );

            if (!$email || !$job_id) {
                $this->log('Application rejected: invalid email or job ID.');

                return false;
            }

            return [
                'first_name' => $first_name,
                'last_name'  => $last_name,
                'name'       => $first_name . ' ' . $last_name,
                'email'      => strtolower(trim($email)),
                'mobile'     => $mobile,
                'job_id'     => $job_id,
            ];
        }


        /**
         * Check whether applicant has already applied for this job.
         */
        private function is_duplicate($email, $job_id)
        {
            $query = new WP_Query([
                'post_type'      => 'applicant',
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'fields'         => 'ids',
                'meta_query'     => [
                    'relation' => 'AND',

                    [
                        'key'   => 'email',
                        'value' => $email,
                    ],

                    [
                        'key'   => 'job_id',
                        'value' => $job_id,
                    ],
                ],
            ]);

            return $query->have_posts();
        }

          /**
        * Upload CV.
        *
        * Returns the uploaded URL or false.
        */
        private function upload_cv($job_id){
            if (
                empty($_FILES['wpforms']['name']['fields'][self::CV_FIELD_ID])
            ) {
                $this->log('CV upload failed: no file supplied.');

                return false;
            }
            $job = get_post($job_id);
            if (!$job || $job->post_type !== 'job') {
                $this->log('CV upload failed: invalid job ID.');
                return false;
            }

            require_once ABSPATH . 'wp-admin/includes/file.php';

            $job_folder =  $job_id . '-' . sanitize_title($job->post_title);
            $field = $_FILES['wpforms'];
            $file = [
                'name'     => sanitize_file_name(
                    $field['name']['fields'][self::CV_FIELD_ID]
                ),
                'type'     => $field['type']['fields'][self::CV_FIELD_ID],
                'tmp_name' => $field['tmp_name']['fields'][self::CV_FIELD_ID],
                'error'    => $field['error']['fields'][self::CV_FIELD_ID],
                'size'     => $field['size']['fields'][self::CV_FIELD_ID],
            ];

            //custom upload directory

            $this->current_job_folder = $job_folder;
            add_filter('upload_dir',
                       [$this, 'application_upload_dir']
                       );

            $uploaded = wp_handle_upload(
                $file,
                [
                    'test_form' => false,
                ]
            );
            // remove filter
            remove_filter('upload_dir',
                          [$this,'application_upload_dir']
                          );

            if ( isset($uploaded['error']) ) {
                $this->log(
                    'CV upload error: ' . $uploaded['error']
                );
                return false;
            }

            if (empty($uploaded['url'])) {
                $this->log('CV upload failed: no URL returned.');

                return false;
            }
            return esc_url_raw($uploaded['url']);
        }

        /**
         * Create applicant post.
         */
        private function create_applicant($data)
        {
            $applicant_id = wp_insert_post([
                'post_type'   => 'applicant',
                'post_status' => 'publish',
                'post_title'  => $data['name'],
            ], true);

            if (is_wp_error($applicant_id)) {

                $this->log(
                    'Applicant creation failed: '
                    . $applicant_id->get_error_message()
                );

                return false;
            }

            return $applicant_id;
        }
        /**
         * Save applicant metadata.
         */
        private function save_applicant_meta(
            $applicant_id,
            $data,
            $cv_url
        ) {
            update_post_meta(
                $applicant_id,
                'applicant_name',
                $data['name']
            );

            update_post_meta(
                $applicant_id,
                'email',
                $data['email']
            );

            update_post_meta(
                $applicant_id,
                'mobile',
                $data['mobile']
            );

            update_post_meta(
                $applicant_id,
                'job_id',
                $data['job_id']
            );

            update_post_meta(
                $applicant_id,
                'cv_url',
                $cv_url
            );
        }

        /**
         * Custom upload foldrer
         */
        public function application_upload_dir($dirs){

            $subdir = self::UPLOAD_SUBDIR. '/'. $this->current_job_folder;
            $dirs['subdir'] = $subdir;
            $dirs['path']   = $dirs['basedir'] . $subdir;
            $dirs['url']    = $dirs['baseurl'] . $subdir;

            //create folder

            wp_mkdir_p($dirs['path']);

            return $dirs;
        }

        /**
         * RJF logging.
         */
        private function log($message)
        {
            $logger = new RJF_Logger();
            $logger->log($message);
        }
    }
