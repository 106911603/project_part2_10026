
<?php
/*
    filename: manage.php
    description: HR Manager EOI management page.
    author: Nguyen Tri Dung
*/

session_start();

// ========================================
// 1. CHECK LOGIN AND SESSION TIMEOUT
// ========================================

if (empty($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Session timeout: 30 minutes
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

// ========================================
// 2. DATABASE CONNECTION
// ========================================

require_once "settings.php";

$conn = mysqli_connect($host, $user, $pwd, $sql_db);

if (!$conn) {
    die("Database connection failed.");
}

mysqli_set_charset($conn, "utf8mb4");

// ========================================
// 3. HELPER FUNCTIONS
// ========================================

function clean_input($data) {
    return trim(stripslashes($data));
}

function escape_output($data) {
    return htmlspecialchars(
        (string)$data,
        ENT_QUOTES,
        "UTF-8"
    );
}

// ========================================
// 4. CSRF PROTECTION
// ========================================

if (empty($_SESSION['manage_csrf_token'])) {
    $_SESSION['manage_csrf_token'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['manage_csrf_token'];

$message = "";
$message_type = "";

// ========================================
// 5. HANDLE POST ACTIONS
// ========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submitted_token = $_POST['csrf_token'] ?? "";

    if (
        !is_string($submitted_token) ||
        !hash_equals($csrf_token, $submitted_token)
    ) {
        http_response_code(403);
        exit("Invalid request. Please reload the page.");
    }

    $action = $_POST['action'] ?? "";

    // ------------------------------------
    // UPDATE EOI STATUS
    // ------------------------------------

    if ($action === "update_status") {

        $eoi_number = filter_var(
            $_POST['eoi_number'] ?? "",
            FILTER_VALIDATE_INT
        );

        $new_status = $_POST['status'] ?? "";

        $valid_statuses = ["New", "Current", "Final"];

        if (
            $eoi_number === false ||
            $eoi_number === null ||
            $eoi_number < 1
        ) {
            $message = "Invalid EOI number.";
            $message_type = "error";

        } elseif (!in_array($new_status, $valid_statuses, true)) {

            $message = "Invalid status selected.";
            $message_type = "error";

        } else {

            $sql = "UPDATE eoi
                    SET status = ?
                    WHERE EOInumber = ?";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "si",
                $new_status,
                $eoi_number
            );

            if (mysqli_stmt_execute($stmt)) {

                if (mysqli_stmt_affected_rows($stmt) >= 0) {
                    $message = "EOI status updated successfully.";
                    $message_type = "success";
                }

            } else {
                $message = "Unable to update EOI status.";
                $message_type = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }

    // ------------------------------------
    // DELETE EOIs BY JOB REFERENCE
    // ------------------------------------

    elseif ($action === "delete_eoi") {

        $delete_reference = clean_input(
            $_POST['job_reference'] ?? ""
        );

        if (
            strlen($delete_reference) !== 5 ||
            !ctype_alnum($delete_reference)
        ) {

            $message = "Please enter a valid 5-character job reference.";
            $message_type = "error";

        } else {

            $sql = "DELETE FROM eoi
                    WHERE job_reference = ?";

            $stmt = mysqli_prepare($conn, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "s",
                $delete_reference
            );

            if (mysqli_stmt_execute($stmt)) {

                $deleted_count = mysqli_stmt_affected_rows($stmt);

                if ($deleted_count > 0) {
                    $message = $deleted_count .
                        " EOI record(s) deleted successfully.";
                    $message_type = "success";
                } else {
                    $message = "No EOI records found for this job reference.";
                    $message_type = "error";
                }

            } else {
                $message = "Unable to delete EOI records.";
                $message_type = "error";
            }

            mysqli_stmt_close($stmt);
        }
    }
}

// ========================================
// 6. SEARCH AND FILTER
// ========================================

$search_reference = clean_input(
    $_GET['job_reference'] ?? ""
);

$search_first_name = clean_input(
    $_GET['first_name'] ?? ""
);

$search_last_name = clean_input(
    $_GET['last_name'] ?? ""
);

// ========================================
// 7. SORTING
// ========================================

// Only allow predefined database columns.
// Never insert an unrestricted user input
// into the SQL ORDER BY statement.

$allowed_sort_fields = [
    "EOInumber" => "EOInumber",
    "job_reference" => "job_reference",
    "first_name" => "first_name",
    "last_name" => "last_name",
    "dob" => "dob",
    "email" => "email",
    "status" => "status"
];

$sort_field = $_GET['sort'] ?? "EOInumber";

if (!array_key_exists($sort_field, $allowed_sort_fields)) {
    $sort_field = "EOInumber";
}

$sort_order = strtoupper($_GET['order'] ?? "DESC");

if (!in_array($sort_order, ["ASC", "DESC"], true)) {
    $sort_order = "DESC";
}

// ========================================
// 8. CHECK EOI TABLE
// ========================================

$table_check = mysqli_query(
    $conn,
    "SHOW TABLES LIKE 'eoi'"
);

$table_exists = (
    $table_check &&
    mysqli_num_rows($table_check) > 0
);

$eoi_records = [];
$total_records = 0;

if ($table_exists) {

    // Search using prepared statement.
    $sql = "SELECT *
            FROM eoi
            WHERE
                (? = '' OR job_reference = ?)
                AND (? = '' OR first_name LIKE ?)
                AND (? = '' OR last_name LIKE ?)
            ORDER BY " . $allowed_sort_fields[$sort_field] .
            " " . $sort_order;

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

    if (mysqli_stmt_execute($stmt)) {

        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            $eoi_records[] = $row;
        }

        $total_records = count($eoi_records);
    }

    mysqli_stmt_close($stmt);
}

mysqli_close($conn);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Applications | LearnBridge</title>

    <link rel="stylesheet" href="styles/styles.css">
</head>

<body class="manage-page">

<?php include "header.inc"; ?>
<?php include "nav.inc"; ?>

<main id="main">

    <h1>HR Manager Dashboard</h1>

    <p>
        Welcome,
        <strong><?php echo escape_output($_SESSION['username'] ?? 'Manager'); ?></strong>.
        Manage all job applications below.
    </p>

    <p>
        <a href="logout.php">Log out</a>
    </p>

    <!-- ==================================
         SUCCESS AND ERROR MESSAGES
    =================================== -->

    <?php if ($message !== ""): ?>

        <p role="status"
           class="<?php echo escape_output($message_type); ?>">
            <?php echo escape_output($message); ?>
        </p>

    <?php endif; ?>


    <!-- ==================================
         EOI OVERVIEW
    =================================== -->

    <section>

        <h2>EOI Applications</h2>

        <p>
            Total records displayed:
            <strong><?php echo $total_records; ?></strong>
        </p>

    </section>


    <!-- ==================================
         SEARCH AND FILTER
    =================================== -->

    <section>

        <h2>Search Applications</h2>

        <form action="manage.php" method="get">

            <p>
                <label for="job_reference">
                    Job Reference
                </label><br>

                <input
                    type="text"
                    id="job_reference"
                    name="job_reference"
                    maxlength="5"
                    value="<?php echo escape_output($search_reference); ?>"
                >
            </p>

            <p>
                <label for="first_name">
                    Applicant First Name
                </label><br>

                <input
                    type="text"
                    id="first_name"
                    name="first_name"
                    value="<?php echo escape_output($search_first_name); ?>"
                >
            </p>

            <p>
                <label for="last_name">
                    Applicant Last Name
                </label><br>

                <input
                    type="text"
                    id="last_name"
                    name="last_name"
                    value="<?php echo escape_output($search_last_name); ?>"
                >
            </p>

            <p>
                <label for="sort">
                    Sort By
                </label><br>

                <select id="sort" name="sort">

                    <?php foreach ($allowed_sort_fields as $key => $value): ?>

                        <option
                            value="<?php echo escape_output($key); ?>"
                            <?php echo ($sort_field === $key) ? "selected" : ""; ?>
                        >
                            <?php echo escape_output($key); ?>
                        </option>

                    <?php endforeach; ?>

                </select>
            </p>

            <p>
                <label for="order">
                    Sort Order
                </label><br>

                <select id="order" name="order">

                    <option value="ASC"
                        <?php echo ($sort_order === "ASC") ? "selected" : ""; ?>>
                        Ascending
                    </option>

                    <option value="DESC"
                        <?php echo ($sort_order === "DESC") ? "selected" : ""; ?>>
                        Descending
                    </option>

                </select>
            </p>

            <button type="submit">Search Applications</button>

            <a href="manage.php">Clear Filters</a>

        </form>

    </section>


    <!-- ==================================
         DELETE EOIs
    =================================== -->

    <section>

        <h2>Delete Applications</h2>

        <p>
            Delete all applications belonging to a specific job reference.
        </p>

        <form action="manage.php" method="post">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo escape_output($csrf_token); ?>"
            >

            <input
                type="hidden"
                name="action"
                value="delete_eoi"
            >

            <label for="delete_reference">
                Job Reference
            </label>

            <input
                type="text"
                id="delete_reference"
                name="job_reference"
                maxlength="5"
                required
            >

            <button
                type="submit"
                onclick="return confirm('Are you sure you want to delete all EOIs for this job reference?');"
            >
                Delete Applications
            </button>

        </form>

    </section>


    <!-- ==================================
         EOI RECORDS TABLE
    =================================== -->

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

            <div class="table-container">

                <table>

                    <thead>

                        <tr>
                            <th>EOI Number</th>
                            <th>Job Reference</th>
                            <th>First Name</th>
                            <th>Last Name</th>
                            <th>Date of Birth</th>
                            <th>Gender</th>
                            <th>Address</th>
                            <th>Suburb</th>
                            <th>State</th>
                            <th>Postcode</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Skills</th>
                            <th>Other Skills</th>
                            <th>Status</th>
                            <th>Update</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php foreach ($eoi_records as $record): ?>

                        <tr>

                            <td>
                                <?php echo escape_output($record['EOInumber']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['job_reference']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['first_name']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['last_name']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['dob']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['gender']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['street_address']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['suburb']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['state']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['postcode']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['email']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['phone']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['skills']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['other_skills']); ?>
                            </td>

                            <td>
                                <?php echo escape_output($record['status']); ?>
                            </td>

                            <td>

                                <form action="manage.php" method="post">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?php echo escape_output($csrf_token); ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="update_status"
                                    >

                                    <input
                                        type="hidden"
                                        name="eoi_number"
                                        value="<?php echo escape_output($record['EOInumber']); ?>"
                                    >

                                    <select name="status">

                                        <?php
                                        $statuses = ["New", "Current", "Final"];

                                        foreach ($statuses as $status):
                                        ?>

                                            <option
                                                value="<?php echo escape_output($status); ?>"
                                                <?php echo ($record['status'] === $status) ? "selected" : ""; ?>
                                            >
                                                <?php echo escape_output($status); ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button type="submit">
                                        Update
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</main>

<?php include "footer.inc"; ?>

</body>
</html>
