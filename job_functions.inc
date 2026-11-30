<?php
/*
  filename: job_functions.inc
  author: Minh Nguyen
  created: 17/11/2026
  description: Functions that read jobs from the database and print them.
  acknowledgements: Generative AI (Claude, by Anthropic) was used to help
                    with the database code. All code was checked by the author.
*/

require_once "settings.php";

date_default_timezone_set("Australia/Melbourne");


// Returns the jobs as an array of rows, or false if the database cannot be read.
// $end_of_query is the SQL after "FROM jobs". Values from the visitor only go in $values.
function get_jobs($end_of_query, $types, $values) {
    global $host, $user, $pwd, $sql_db;

    $query = "SELECT job_ref, title, salary_min, salary_max, salary_note,
                     reports_to, location, employment_type, closing_date,
                     description, responsibilities, essential, preferable, benefits
              FROM jobs " . $end_of_query;

    // Database errors throw an exception, handled in catch below
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    try {
        $conn = mysqli_connect($host, $user, $pwd, $sql_db);
        mysqli_set_charset($conn, "utf8mb4");

        $stmt = mysqli_prepare($conn, $query);

        if ($types != "") {
            // ... passes each value in $values as its own argument
            mysqli_stmt_bind_param($stmt, $types, ...$values);
        }

        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $jobs = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $jobs[] = $row;
        }

        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        return $jobs;
    } catch (mysqli_sql_exception $e) {
        // Logged for the developer, never shown on the page
        error_log("Jobs database error: " . $e->getMessage());

        return false;
    }
}


function job_is_closed($job) {
    $today = date("Y-m-d");

    // YYYY-MM-DD dates can be compared as text
    return $job["closing_date"] < $today;
}


// Keeps the order of the jobs, but moves the closed ones to the end
function open_jobs_first($jobs) {
    $open = array();
    $closed = array();

    foreach ($jobs as $job) {
        if (job_is_closed($job)) {
            $closed[] = $job;
        } else {
            $open[] = $job;
        }
    }

    return array_merge($open, $closed);
}


function closing_note($closing_date) {
    $today = strtotime(date("Y-m-d"));
    $closing = strtotime($closing_date);

    // round() because a day can be 23 or 25 hours long (daylight saving)
    $days_left = (int) round(($closing - $today) / 86400);

    if ($days_left < 0) {
        return "closed";
    } elseif ($days_left == 0) {
        return "closes today";
    } elseif ($days_left == 1) {
        return "closes tomorrow";
    } else {
        return "closes in $days_left days";
    }
}


function first_sentence($text) {
    $end = strpos($text, ". ");

    if ($end === false) {
        return $text;
    }

    return substr($text, 0, $end + 1);
}


function list_items($text) {
    $lines = explode("\n", $text);

    $items = array();
    foreach ($lines as $line) {
        $line = trim($line);

        if ($line != "") {
            $items[] = $line;
        }
    }

    return $items;
}


function print_list($heading, $items) {
    if (count($items) == 0) {
        return;
    }

    echo "            $heading\n";
    echo "            <ul>\n";
    foreach ($items as $item) {
        echo "              <li>" . htmlspecialchars($item) . "</li>\n";
    }
    echo "            </ul>\n";
}


function print_job($job) {
    $ref             = htmlspecialchars($job["job_ref"]);
    $title           = htmlspecialchars($job["title"]);
    $reports_to      = htmlspecialchars($job["reports_to"]);
    $location        = htmlspecialchars($job["location"]);
    $employment_type = htmlspecialchars($job["employment_type"]);
    $description     = htmlspecialchars($job["description"]);

    $salary = '$' . number_format($job["salary_min"]) . ' &ndash; $' . number_format($job["salary_max"]) . ' per year';

    if ($job["salary_note"] !== null && trim($job["salary_note"]) !== "") {
        $salary = $salary . ", " . htmlspecialchars($job["salary_note"]);
    }

    $closing_attribute = htmlspecialchars($job["closing_date"]);
    $closing_text      = date("j F Y", strtotime($job["closing_date"]));
    $closing_note      = closing_note($job["closing_date"]);

    $responsibilities = list_items($job["responsibilities"]);
    $essential        = list_items($job["essential"]);
    $preferable       = list_items($job["preferable"]);
    $benefits         = list_items($job["benefits"]);

    $closed = job_is_closed($job);

    if ($closed) {
        $card_class = "job job-closed";
    } else {
        $card_class = "job";
    }

    $apply_link = "apply.php?ref=" . urlencode($job["job_ref"]);
?>

        <article class="<?php echo $card_class; ?>" id="<?php echo $ref; ?>">
          <h2><?php echo $title; ?></h2>
<?php
    if ($closed) {
        echo "          <p class=\"job-status\">Applications closed</p>\n";
    }
?>

          <dl class="job-summary">
            <dt>Reference number</dt>
            <dd><span class="ref-code"><?php echo $ref; ?></span></dd>
            <dt>Salary</dt>
            <dd><?php echo $salary; ?></dd>
            <dt>Reports to</dt>
            <dd><?php echo $reports_to; ?></dd>
            <dt>Location</dt>
            <dd><?php echo $location; ?></dd>
            <dt>Employment type</dt>
            <dd><?php echo $employment_type; ?></dd>
            <dt>Closing date</dt>
            <dd><time datetime="<?php echo $closing_attribute; ?>"><?php echo $closing_text; ?></time> <span class="closing-note">(<?php echo $closing_note; ?>)</span></dd>
          </dl>

          <section>
            <h3>About the role</h3>
            <p><?php echo $description; ?></p>
          </section>

<?php
    if (count($responsibilities) > 0) {
        echo "\n          <section>\n";
        print_list("<h3>Key responsibilities</h3>", $responsibilities);
        echo "          </section>\n";
    }

    if (count($essential) > 0 || count($preferable) > 0) {
        echo "\n          <section>\n";
        echo "            <h3>Requirements</h3>\n";
        print_list("<h4>Essential</h4>", $essential);
        print_list("<h4>Preferable</h4>", $preferable);
        echo "          </section>\n";
    }

    if (count($benefits) > 0) {
        echo "\n          <section>\n";
        print_list("<h3>What we offer</h3>", $benefits);
        echo "          </section>\n";
    }
?>

<?php
    if ($closed) {
        echo "          <p class=\"closed-note\">Applications for this role closed on $closing_text.</p>\n";
    } else {
        echo "          <p class=\"apply-link\"><a href=\"$apply_link\">Apply for $title</a></p>\n";
    }
?>
        </article>
<?php
}
