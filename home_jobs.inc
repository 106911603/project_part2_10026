<?php
/*
  filename: home_jobs.inc
  author: Minh Nguyen
  created: 17/11/2026
  description: Open jobs for the home page vacancy cards and the number of
               open roles.
*/

require_once "job_functions.inc";

$open_jobs = get_jobs("WHERE closing_date >= ? ORDER BY closing_date, job_ref", "s", array(date("Y-m-d")));

if ($open_jobs === false) {
    $open_job_count = 0;
} else {
    $open_job_count = count($open_jobs);
}

if ($open_job_count == 1) {
    $open_roles_word = "open role";
} else {
    $open_roles_word = "open roles";
}


// Prints one card per open job
function print_home_jobs($open_jobs) {
    if ($open_jobs === false) {
        echo "      <p class=\"notice\">Sorry, we cannot show our vacancies right now. Please try again later.</p>\n";
    } elseif (count($open_jobs) == 0) {
        echo "      <p class=\"notice\">We have no open roles at the moment. Please check back soon.</p>\n";
    } else {
        echo "      <ul class=\"card-grid\">\n";

        foreach ($open_jobs as $job) {
            $ref             = htmlspecialchars($job["job_ref"]);
            $title           = htmlspecialchars($job["title"]);
            $location        = htmlspecialchars($job["location"]);
            $employment_type = htmlspecialchars($job["employment_type"]);
            $summary         = htmlspecialchars(first_sentence($job["description"]));

            echo "        <li class=\"card\">\n";
            echo "          <h3>$title</h3>\n";
            echo "          <p class=\"meta\">$employment_type &middot; $location</p>\n";
            echo "          <p>$summary</p>\n";
            echo "          <p><a class=\"btn\" href=\"jobs.php#$ref\" aria-label=\"Read more about $title\">Read more</a></p>\n";
            echo "        </li>\n";
        }

        echo "      </ul>\n";
    }
}
