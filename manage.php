<?php
/*
    filename: manage.php
    description: HR Manager EOI management page.
    author: Nguyen Tri Dung
*/

session_start();

// 1. Check login and session timeout.
if (empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$session_timeout = 1800;
if (
    isset($_SESSION['last_activity']) &&
    (time() - $_SESSION['last_activity']) > $session_timeout
) {
    session_unset();
    session_destroy();
    header("Location: login.php?timeout=1");
    exit;
}
$_SESSION['last_activity'] = time();

// 2. Load database settings and safe input/output helpers.
require_once __DIR__ . "/settings.php";

function get_text(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function post_text(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function escape_output($data): string
{
    return htmlspecialchars((string)$data, ENT_QUOTES, "UTF-8");
}

// 3. CSRF protection and default values.
if (empty($_SESSION['manage_csrf_token'])) {
    $_SESSION['manage_csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['manage_csrf_token'];

$message = "";
$message_type = "";
$show_confirm = false;
$confirm_job = "";
$db_error = false;
$table_exists = false;
$eoi_records = [];
$total_records = 0;

// 4. Search and sorting inputs.
$search_reference = get_text('job_reference');
$search_first_name = get_text('first_name');
$search_last_name = get_text('last_name');

$allowed_sort_fields = [
    "EOInumber" => "EOInumber",
    "job_reference" => "job_reference",
    "first_name" => "first_name",
    "last_name" => "last_name",
    "dob" => "dob",
    "email" => "email",
    "status" => "status"
];

$sort_field = get_text('sort');
if (!array_key_exists($sort_field, $allowed_sort_fields)) {
    $sort_field = "EOInumber";
}

$sort_order = strtoupper(get_text('order'));
if (!in_array($sort_order, ["ASC", "DESC"], true)) {
    $sort_order = "DESC";
}

// 5. Database operations. Strict mode turns mysqli errors into exceptions.
$conn = null;
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($host, $user, $pwd, $sql_db);
    mysqli_set_charset($conn, "utf8mb4");

    if ($_SERVER["REQUEST_METHOD"] === "POST") {
        $submitted_token = post_text('csrf_token');

        if (
            $submitted_token === '' ||
            !hash_equals($csrf_token, $submitted_token)
        ) {
            http_response_code(403);
            exit("Invalid request. Please reload the page.");
        }

        $action = post_text('action');

        // First step: display a confirmation screen only.
        if ($action === "confirm_delete") {
            $confirm_job = strtoupper(post_text('job_reference'));

            if (strlen($confirm_job) !== 5 || !ctype_alnum($confirm_job)) {
                $message = "Please enter a valid 5-character job reference.";
                $message_type = "error";
            } else {
                $show_confirm = true;
            }
        }

        // Second step: delete only after the confirmation form is submitted.
        elseif ($action === "delete_by_job") {
            $delete_reference = strtoupper(post_text('job_reference'));

            if (strlen($delete_reference) !== 5 || !ctype_alnum($delete_reference)) {
                $message = "Please enter a valid 5-character job reference.";
                $message_type = "error";
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "DELETE FROM eoi WHERE job_reference = ?"
                );
                mysqli_stmt_bind_param($stmt, "s", $delete_reference);
                mysqli_stmt_execute($stmt);

                $deleted_count = mysqli_stmt_affected_rows($stmt);
                mysqli_stmt_close($stmt);

                if ($deleted_count > 0) {
                    $message = $deleted_count . " EOI record(s) deleted successfully.";
                    $message_type = "success";
                } else {
                    $message = "No EOI records found for this job reference.";
                    $message_type = "error";
                }
            }
        }

        elseif ($action === "update_status") {
            $raw_eoi_number = $_POST['eoi_number'] ?? '';
            $eoi_number = is_string($raw_eoi_number)
                ? filter_var($raw_eoi_number, FILTER_VALIDATE_INT)
                : false;
            $new_status = post_text('status');
            $valid_statuses = ["New", "Current", "Final"];

            if ($eoi_number === false || $eoi_number === null || $eoi_number < 1) {
                $message = "Invalid EOI number.";
                $message_type = "error";
            } elseif (!in_array($new_status, $valid_statuses, true)) {
                $message = "Invalid status selected.";
                $message_type = "error";
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE eoi SET status = ? WHERE EOInumber = ?"
                );
                mysqli_stmt_bind_param($stmt, "si", $new_status, $eoi_number);
                mysqli_stmt_execute($stmt);

                // affected_rows can be zero when the selected status is unchanged.
                $message = "EOI status update request completed.";
                $message_type = "success";
                mysqli_stmt_close($stmt);
            }
        }
    }

    // Check whether the EOI table exists.
    $table_check = mysqli_query($conn, "SHOW TABLES LIKE 'eoi'");
    $table_exists = mysqli_num_rows($table_check) > 0;
    mysqli_free_result($table_check);

    // Load the filtered records unless the confirmation page is being shown.
    if ($table_exists && !$show_confirm) {
        $sql = "SELECT *
                FROM eoi
                WHERE
                    (? = '' OR job_reference = ?)
                    AND (? = '' OR first_name LIKE ?)
                    AND (? = '' OR last_name LIKE ?)
                ORDER BY " . $allowed_sort_fields[$sort_field] . " " . $sort_order;

        $stmt = mysqli_prepare($conn, $sql);
        $first_pattern = "%" . $search_first_name . "%";
        $last_pattern = "%" . $search_last_name . "%";

        mysqli_stmt_bind_param(
            $stmt,
            "ssssss",
            $search_reference,
            $search_reference,
            $search_first_name,
            $first_pattern,
            $search_last_name,
            $last_pattern
        );
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $eoi_records[] = $row;
        }

        $total_records = count($eoi_records);
        mysqli_stmt_close($stmt);
    }

} catch (mysqli_sql_exception $e) {
    http_response_code(503);
    error_log($e->getMessage());
    $db_error = true;
    $table_exists = false;
    $eoi_records = [];
    $total_records = 0;
    $message = "The service is unavailable right now. Please try again later.";
    $message_type = "error";
} finally {
    if ($conn instanceof mysqli) {
        mysqli_close($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Manage LearnBridge job applications.">
  <title>Manage EOIs | LearnBridge Careers</title>
  <link rel="stylesheet" href="styles/styles.css">
</head>
<body class="manage-page">

<?php include __DIR__ . "/header.inc"; ?>

<main id="main" class="manage">
    <h1>HR Manager Dashboard</h1>

    <p>
        Welcome,
        <strong><?php echo escape_output($_SESSION['username'] ?? 'Manager'); ?></strong>.
        Manage all job applications below.
    </p>

    <p><a href="logout.php">Log out</a></p>

    <?php if ($db_error): ?>
        <p role="alert" class="error">
            The service is unavailable right now. Please try again later.
        </p>
    <?php else: ?>

        <?php if ($message !== ""): ?>
            <p role="status" class="<?php echo escape_output($message_type); ?>">
                <?php echo escape_output($message); ?>
            </p>
        <?php endif; ?>

        <?php if ($show_confirm): ?>
            <section class="delete-confirmation">
                <h2>Confirm deletion</h2>
                <p>
                    Delete all EOIs for job
                    <strong><?php echo escape_output($confirm_job); ?></strong>?
                    This action cannot be undone.
                </p>

                <form action="manage.php" method="post">
                    <input type="hidden" name="csrf_token"
                           value="<?php echo escape_output($csrf_token); ?>">
                    <input type="hidden" name="action" value="delete_by_job">
                    <input type="hidden" name="job_reference"
                           value="<?php echo escape_output($confirm_job); ?>">
                    <button type="submit">Yes, delete applications</button>
                    <a href="manage.php">Cancel</a>
                </form>
            </section>
        <?php else: ?>

            <section>
                <h2>EOI Applications</h2>
                <p>Total records displayed: <strong><?php echo $total_records; ?></strong></p>
            </section>

            <section>
                <h2>Search Applications</h2>
                <form action="manage.php" method="get">
                    <p>
                        <label for="job_reference">Job Reference</label><br>
                        <input type="text" id="job_reference" name="job_reference"
                               maxlength="5"
                               value="<?php echo escape_output($search_reference); ?>">
                    </p>

                    <p>
                        <label for="first_name">Applicant First Name</label><br>
                        <input type="text" id="first_name" name="first_name"
                               value="<?php echo escape_output($search_first_name); ?>">
                    </p>

                    <p>
                        <label for="last_name">Applicant Last Name</label><br>
                        <input type="text" id="last_name" name="last_name"
                               value="<?php echo escape_output($search_last_name); ?>">
                    </p>

                    <p>
                        <label for="sort">Sort By</label><br>
                        <select id="sort" name="sort">
                            <?php foreach ($allowed_sort_fields as $key => $value): ?>
                                <option value="<?php echo escape_output($key); ?>"
                                    <?php echo ($sort_field === $key) ? "selected" : ""; ?>>
                                    <?php echo escape_output($key); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </p>

                    <p>
                        <label for="order">Sort Order</label><br>
                        <select id="order" name="order">
                            <option value="ASC" <?php echo ($sort_order === "ASC") ? "selected" : ""; ?>>
                                Ascending
                            </option>
                            <option value="DESC" <?php echo ($sort_order === "DESC") ? "selected" : ""; ?>>
                                Descending
                            </option>
                        </select>
                    </p>

                    <button type="submit">Search Applications</button>
                    <a href="manage.php">Clear Filters</a>
                </form>
            </section>

            <section>
                <h2>Delete Applications</h2>
                <p>Delete all applications belonging to a specific job reference.</p>

                <form action="manage.php" method="post">
                    <input type="hidden" name="csrf_token"
                           value="<?php echo escape_output($csrf_token); ?>">
                    <input type="hidden" name="action" value="confirm_delete">

                    <label for="delete_reference">Job Reference</label>
                    <input type="text" id="delete_reference" name="job_reference"
                           maxlength="5" required>
                    <button type="submit">Delete Applications</button>
                </form>
            </section>

            <section>
                <h2>Application Records</h2>

                <?php if (!$table_exists): ?>
                    <p>
                        The EOI table does not exist yet.
                        Submit an application through the Apply page first.
                    </p>
                <?php elseif (empty($eoi_records)): ?>
                    <p>No applications found.</p>
                <?php else: ?>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th scope="col">EOI Number</th>
                                    <th scope="col">Job Reference</th>
                                    <th scope="col">First Name</th>
                                    <th scope="col">Last Name</th>
                                    <th scope="col">Date of Birth</th>
                                    <th scope="col">Gender</th>
                                    <th scope="col">Address</th>
                                    <th scope="col">Suburb</th>
                                    <th scope="col">State</th>
                                    <th scope="col">Postcode</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Phone</th>
                                    <th scope="col">Skills</th>
                                    <th scope="col">Other Skills</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Update</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($eoi_records as $record): ?>
                                    <tr>
                                        <td><?php echo escape_output($record['EOInumber']); ?></td>
                                        <td><?php echo escape_output($record['job_reference']); ?></td>
                                        <td><?php echo escape_output($record['first_name']); ?></td>
                                        <td><?php echo escape_output($record['last_name']); ?></td>
                                        <td><?php echo escape_output($record['dob']); ?></td>
                                        <td><?php echo escape_output($record['gender']); ?></td>
                                        <td><?php echo escape_output($record['street_address']); ?></td>
                                        <td><?php echo escape_output($record['suburb']); ?></td>
                                        <td><?php echo escape_output($record['state']); ?></td>
                                        <td><?php echo escape_output($record['postcode']); ?></td>
                                        <td><?php echo escape_output($record['email']); ?></td>
                                        <td><?php echo escape_output($record['phone']); ?></td>
                                        <td><?php echo escape_output($record['skills']); ?></td>
                                        <td><?php echo escape_output($record['other_skills']); ?></td>
                                        <td><?php echo escape_output($record['status']); ?></td>
                                        <td>
                                            <form action="manage.php" method="post">
                                                <input type="hidden" name="csrf_token"
                                                       value="<?php echo escape_output($csrf_token); ?>">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="eoi_number"
                                                       value="<?php echo escape_output($record['EOInumber']); ?>">

                                                <label class="visually-hidden"
                                                       for="status-<?php echo escape_output($record['EOInumber']); ?>">
                                                    Update status for EOI <?php echo escape_output($record['EOInumber']); ?>
                                                </label>
                                                <select id="status-<?php echo escape_output($record['EOInumber']); ?>"
                                                        name="status">
                                                    <?php foreach (["New", "Current", "Final"] as $status): ?>
                                                        <option value="<?php echo escape_output($status); ?>"
                                                            <?php echo ($record['status'] === $status) ? "selected" : ""; ?>>
                                                            <?php echo escape_output($status); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit">Update</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

        <?php endif; ?>
    <?php endif; ?>
</main>

<?php include __DIR__ . "/footer.inc"; ?>

</body>
</html>
