<?php

/*
  filename: process_eoi.php
  author: Nguyen Ba Thanh Trung
  description: Validates job applications, checks job availability,
               stores EOI records in the database and displays
               application results.
*/


session_start();

require_once "job_functions.inc";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: apply.php");
    exit;
}

$csrf_token = $_POST["csrf_token"] ?? "";


if (
    !is_string($csrf_token) ||
    empty($_SESSION["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $csrf_token)
) {
    http_response_code(403);
    exit("Invalid request. Please return to the application form.");
}

$errors = [];

function clean_input($data) {
    if (!is_string($data)) {
        return "";
    }

    $data = trim($data);
    $data = stripslashes($data);

    return $data;
}

 /*
 HTML escaping is performed in manage.php using escape_output() when displaying EOI records. This preserves the original data and prevents double encoding.
 */


function show_result($title, $message) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($title); ?></title>
        <link rel="stylesheet" href="styles/styles.css">
    </head>

    <body class="apply-page">

        <?php include "header.inc"; ?>

        <main id="main">
            <section class="result-box">

                <h1><?php echo htmlspecialchars($title); ?></h1>

                <?php echo $message; ?>

                <a href="apply.php">Back to Application</a>

                <a href="index.php">Return to Home</a>

            </section>
        </main>

        <?php include "footer.inc"; ?>

    </body>
    </html>
    <?php
}


$first_name = clean_input($_POST["first-name"] ?? "");

if ($first_name == "") {
    $errors[] = "First name is required";
} elseif (strlen($first_name) > 20) {
    $errors[] = "First name must not exceed 20 characters";
} elseif (!preg_match('/^[A-Za-z ]+$/D', $first_name)) {
    $errors[] = "First name must contain letters and spaces only";
}


$last_name = clean_input($_POST["last-name"] ?? "");

if ($last_name == "") {
    $errors[] = "Last name is required";
} elseif (strlen($last_name) > 20) {
    $errors[] = "Last name must not exceed 20 characters";
} elseif (!preg_match('/^[A-Za-z ]+$/D', $last_name)) {
    $errors[] = "Last name must contain letters and spaces only";
}


$job_reference = clean_input($_POST["job-reference"] ?? "");

if ($job_reference == "") {
    $errors[] = "Job reference is required";
} elseif (strlen($job_reference) != 5) {
    $errors[] = "Job reference must contain exactly 5 characters";
} elseif (!ctype_alnum($job_reference)) {
    $errors[] = "Job reference must contain letters and numbers only";
}


$email = clean_input($_POST["email"] ?? "");

if ($email == "") {
    $errors[] = "Email is required";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "Invalid email address";
}


$phone = clean_input($_POST["phone"] ?? "");

if ($phone == "") {
    $errors[] = "Phone number is required";
} elseif (!ctype_digit($phone)) {
    $errors[] = "Phone number must contain digits only";
} elseif (strlen($phone) < 8 || strlen($phone) > 12) {
    $errors[] = "Phone number must contain 8 to 12 digits";
}


$postcode = clean_input($_POST["postcode"] ?? "");

if ($postcode == "") {
    $errors[] = "Postcode is required";
} elseif (!ctype_digit($postcode)) {
    $errors[] = "Postcode must contain digits only";
} elseif (strlen($postcode) != 4) {
    $errors[] = "Postcode must contain exactly 4 digits";
}


$street_address = clean_input($_POST["street-address"] ?? "");

if ($street_address == "") {
    $errors[] = "Street address is required";
} elseif (strlen($street_address) > 40) {
    $errors[] = "Street address must not exceed 40 characters";
}


$suburb = clean_input($_POST["suburb-town"] ?? "");

if ($suburb == "") {
    $errors[] = "Suburb is required";
} elseif (strlen($suburb) > 40) {
    $errors[] = "Suburb must not exceed 40 characters";
}


$state = clean_input($_POST["province"] ?? "");
$valid_states = ["VIC", "NSW", "QLD", "NT", "WA", "SA", "TAS", "ACT"];

if ($state == "") {
    $errors[] = "State is required";
} elseif (!in_array($state, $valid_states, true)) {
    $errors[] = "Invalid state";
}


$gender = clean_input($_POST["gender"] ?? "");
$valid_genders = ["male", "female", "prefer-not-to-say"];

if ($gender == "") {
    $errors[] = "Gender is required";
} elseif (!in_array($gender, $valid_genders, true)) {
    $errors[] = "Invalid gender";
}


$skills = $_POST["skills"] ?? [];
$valid_skills = ["html-css", "javascript", "web-design", "accessibility"];

if (!is_array($skills)) {
    $errors[] = "Invalid skills";
} elseif (empty($skills)) {
    $errors[] = "Please select at least one skill";
} else {
    foreach ($skills as $skill) {
        if (!in_array($skill, $valid_skills, true)) {
            $errors[] = "Invalid skill selected";
            break;
        }
    }
}

$other_skills = clean_input($_POST["other-skills"] ?? "");


/* AI used for dob validation */
$dob = clean_input($_POST["date-of-birth"] ?? "");

if ($dob == "") {
    $errors[] = "Date of birth is required";
} else {
    $date = DateTime::createFromFormat("!Y-m-d", $dob);

    if (!$date || $date->format("Y-m-d") !== $dob) {
        $errors[] = "Invalid date of birth";
    } elseif ($date > new DateTime("today")) {
        $errors[] = "Date of birth cannot be in the future";
    }
}


if (!empty($errors)) {

    $message = "<p>Please correct the following errors:</p>";
    $message .= "<ul>";

    foreach ($errors as $error) {
        $message .= "<li>" . htmlspecialchars($error) . "</li>";
    }

    $message .= "</ul>";

    show_result("Application Unsuccessful", $message);

    exit;
}


/* Check whether the job exists and is still open */
$jobs = get_jobs(
    "WHERE job_ref = ? AND closing_date >= ?",
    "ss",
    [$job_reference, date("Y-m-d")]
);

if ($jobs === false) {
    show_result(
        "Application Unsuccessful",
        "<p>Our service is temporarily unavailable. Please try again later.</p>"
    );
    exit;
}

if (empty($jobs)) {
    show_result(
        "Application Unsuccessful",
        "<p>The selected job does not exist or is no longer accepting applications.</p>"
    );
    exit;
}

try {
    $conn = mysqli_connect($host, $user, $pwd, $sql_db);
    mysqli_set_charset($conn, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    show_result(
        "Application Unsuccessful",
        "<p>Our service is temporarily unavailable. Please try again later.</p>"
    );
    exit;
}


$sql = "CREATE TABLE IF NOT EXISTS eoi (
    EOInumber INT AUTO_INCREMENT PRIMARY KEY,
    job_reference VARCHAR(5) NOT NULL,
    first_name VARCHAR(20) NOT NULL,
    last_name VARCHAR(20) NOT NULL,
    dob DATE NOT NULL,
    gender VARCHAR(20) NOT NULL,
    street_address VARCHAR(40) NOT NULL,
    suburb VARCHAR(40) NOT NULL,
    state VARCHAR(3) NOT NULL,
    postcode VARCHAR(4) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(12) NOT NULL,
    skills TEXT NOT NULL,
    other_skills TEXT,
    status ENUM('New', 'Current', 'Final') NOT NULL DEFAULT 'New'
)";

try {
    mysqli_query($conn, $sql);
} catch (mysqli_sql_exception $e) {
    show_result(
        "Application Unsuccessful",
        "<p>Our service is temporarily unavailable. Please try again later.</p>"
    );
    exit;
}


$skills_text = implode(", ", $skills);


$sql = "INSERT INTO eoi (
    job_reference, first_name, last_name,
    dob, gender, street_address, suburb,
    state, postcode, email, phone,
    skills, other_skills
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";


/* AI used for prepared statement to prevent SQL injection */
try {
    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "sssssssssssss",
        $job_reference,
        $first_name,
        $last_name,
        $dob,
        $gender,
        $street_address,
        $suburb,
        $state,
        $postcode,
        $email,
        $phone,
        $skills_text,
        $other_skills
    );

    mysqli_stmt_execute($stmt);

    $eoi_number = mysqli_insert_id($conn);

show_result(
    "Application Successful",
    "<p>Thank you for applying to LearnBridge.</p>
     <p>Your EOI number is: <strong>$eoi_number</strong></p>
     <p>Please keep this number for future reference.</p>"
);

    mysqli_stmt_close($stmt);
} catch (mysqli_sql_exception $e) {
    show_result(
        "Application Unsuccessful",
        "<p>Our service is temporarily unavailable. Please try again later.</p>"
    );
    exit;
}

mysqli_close($conn);
?>