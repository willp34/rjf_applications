<?

    class RJF_Jobs_Page
{
    public function render()
    {
        $filters = new RJF_Job_Filters();
        $jobs   = new RJF_Job_Query();
        $list    = new RJF_Job_List();

        $template = locate_template('rjf/templates');

        if(!$template){

            $template = plugin_dir_path(__DIR__) . 'templates/jobs.php';
        }
        ob_start();
        include $template ;
        return ob_get_clean();
    }
}
