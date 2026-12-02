<?php ?>

    <form method="get" class="rjf-job-filters">

            <div class="rjf-search">

                <label for="rjf-job-search">
                Search jobs
                </label>

                <input
                type="search"
                id="rjf-job-search"
                name="job_search"
                value="<?php echo esc_attr($search); ?>"
                placeholder="Job title, keyword..."
                >

            </div>


        <?php if (!empty($categories) && !is_wp_error($categories)) : ?>

        <fieldset>

            <legend>Job category</legend>

            <?php foreach ($categories as $category) : ?>

            <label>

            <input
            type="checkbox"
            name="job_category[]"
            value="<?php echo esc_attr($category->slug); ?>"
            <?php checked(
                in_array(
                    $category->slug,
                    $selected_categories,
                    true
                )
            ); ?>
            >

            <?php echo esc_html($category->name); ?>

            </label>

        <?php endforeach; ?>

        </fieldset>

        <?php endif; ?>


        <button type="submit">
        Search
        </button>

        <a href="<?php echo esc_url(get_permalink()); ?>">
        Clear filters
        </a>

    </form>
