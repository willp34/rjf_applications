<?php
class RJF_Job_Filters
{
    public function render()
    {

        $search = isset($_GET['job_search'])
            ? sanitize_text_field(wp_unslash($_GET['job_search']))
            : '';

        $selected_categories = isset($_GET['job_category'])
            ? array_map(
                'sanitize_text_field',
                (array) $_GET['job_category']
            )
            : [];

        $categories = get_terms([
            'taxonomy'   => 'job_category',
            'hide_empty' => true,
        ]);

        $template = locate_template('rjf/templates');

        if(!$template){

            $template = dirname(__DIR__, 2). '/templates/job-filtersForm.php';

        }
        ob_start();
        include $template ;
        return ob_get_clean();

    }
}
