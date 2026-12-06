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

            $upload = $this->upload_cv( $data['job_id']);

            if (!$upload
            ) {
                $this->log('Application rejected: CV upload failed.');
                return;
            }

             $applicant_id = $this->create_applicant($data);

             if (!$applicant_id) {
                 $this->delete_uploaded_cv($upload["file"])
                return;
            }


            $this->save_applicant_meta(
                $applicant_id,
                $data,
                $upload["url"]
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
            if (!is_array($fields)) {
                return false;
            }

            // Validate required field structure.
            if (
                !isset(
                    $fields[1]['first'],
                    $fields[1]['last'],
                    $fields[2]['value'],
                    $fields[11]['value']
                ) ||
                !is_string($fields[1]['first']) ||
                !is_string($fields[1]['last']) ||
                !is_string($fields[2]['value']) ||
                !is_string($fields[11]['value'])
            ) {
                $this->log('Application rejected: invalid field structure.');
                return false;
            }


            $first_name = sanitize_text_field($fields[1]['first']);
            $last_name  = sanitize_text_field($fields[1]['last']);
            $email      = sanitize_email($fields[2]['value']);
            $mobile     = '';

            if (isset($fields[4]['value'])) {
                if (!is_string($fields[4]['value'])) {
                    return false;
                }

                $mobile = sanitize_text_field($fields[4]['value']);
            }
            $job_id = absint($fields[11]['value']);

            if (
                $first_name === '' ||
                $last_name === '' ||
                strlen($first_name) > 100 ||
                strlen($last_name) > 100 ||
                !is_email($email) ||
                !$job_id ||
                strlen($mobile) > 30
            ) {
                $this->log('Application rejected: invalid applicant data.');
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
            $job_id = absint($job_id);

            // Validate Job
            if(!$this->is_valid_job($job_id))
            {
                $this->log('CV upload failed: invalid job.');
                return false;
            }

            //require_once ABSPATH . 'wp-admin/includes/file.php';
             // Validate incoming file structure.
             $field_id =self::CV_FIELD_ID;
             if(
                 !isset(
                     $_FILES['wpforms']['name']['fields'][$field_id],
                     $_FILES['wpforms']['tmp_name']['fields'][$field_id],
                     $_FILES['wpforms']['error']['fields'][$field_id],
                     $_FILES['wpforms']['size']['fields'][$field_id])
            ){
                $this->log('CV upload failed: missing file data.');
                return false;
            }

            $field = $_FILES['wpforms'];
            $file = [
                'name'     => sanitize_file_name(
                    $field['name']['fields'][$field_id]
                ),
                'type'     => $field['type']['fields'][$field_id] ?? '',
                'tmp_name' => $field['tmp_name']['fields'][$field_id],
                'error'    => $field['error']['fields'][$field_id],
                'size'     => $field['size']['fields'][$field_id],
            ];

            // Validte upload error .


            //custom upload directory
            if ($file['error'] !== UPLOAD_ERR_OK) {
                    $this->log('CV upload failed: PHP upload error.');
                    return false;
                }

            // Validate temporary file.
            if (
                !is_string($file['tmp_name']) ||
                !is_uploaded_file($file['tmp_name'])
            ) {
                $this->log('CV upload failed: invalid temporary file.');
                return false;
            }

            // Validate actural file size

            $actual_size = filesize($file['tmp_name']);

            if (
                $actual_size === false ||
                $actual_size <= 0 ||
                $actual_size > (5 * MB_IN_BYTES)
            ) {
                $this->log('CV upload failed: invalid file size.');
                return false;
            }
            // Use actual file size
            $file['size'] = $actual_size;
            // Allowed file types
            $allowed_mimes = [
                'pdf'  => 'application/pdf',
                'doc'  => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ];
            //Prepare upload
            require_once ABSPATH . 'wp-admin/includes/file.php';

            $this->current_job_folder =$job_id . '-' . sanitize_title($job->post_title);
            add_filter('upload_dir',
                       [$this, 'application_upload_dir']
                       );



            try {

                 $uploaded = wp_handle_upload(
                $file,
                [
                    'test_form' => false,
                    'test_type' => true,
                    'mimes'     => $allowed_mimes,
                ]
                );
            }finally {
                 // remove filter
                remove_filter('upload_dir',
                            [$this,'application_upload_dir']
                            );
                $this->current_job_folder = null;
            }
            // Handle upload errors.
            if (
                !is_array($uploaded) ||
                !empty($uploaded['error']) ||
                empty($uploaded['file']) ||
                empty($uploaded['url'])
            ) {
                $this->log('CV upload failed: WordPress upload error.');
                return false;
            }
            return [
                'url' => esc_url_raw($uploaded['url']),
                'file'=> $uploaded['file']
            ]
        }

        /*
         * valid job
         */
        private function is_valid_job($job_id)
        {
            $job = get_post(absint($job_id));

            if (
                !$job ||
                $job->post_type !== 'job' ||
                $job->post_status !== 'publish'
            ) {
                return false;
            }

            // Add your closing-date and application-status
            // checks here if your job system supports them.

            return true;
        }

        /**
         * Create applicant post.
         */
        private function create_applicant($data)
        {
            $applicant_id = wp_insert_post([
                'post_type'   => 'applicant',
                'post_status' => 'private',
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

        private function delete_uploaded_cv($file)
        {
            if (
                !is_string($file) ||
                !file_exists($file)
            ) {
                return;
            }

            require_once ABSPATH . 'wp-admin/includes/file.php';

            wp_delete_file($file);
        }

        /**
         * Custom upload foldrer
         */
        public function application_upload_dir($dirs){

            if (empty($this->current_job_folder)) {
                return $dirs;
            }

            $folder = sanitize_file_name(
                $this->current_job_folder
            );

            $subdir = self::UPLOAD_SUBDIR. '/'. $folder;
            $path = $dirs['basedir'] . $subdir;

            if (!wp_mkdir_p($path)) {
                $this->log('CV upload failed: unable to create directory.');
                return $dirs;
            }

            if (!is_dir($path) || !is_writable($path)) {
                $this->log('CV upload failed: directory unavailable.');
                return $dirs;
            }

            $dirs['subdir'] = $subdir;
            $dirs['path']   = $path;
            $dirs['url']    = $dirs['baseurl'] . $subdir;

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
