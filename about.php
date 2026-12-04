<?php
/*
  filename: about.php
  author: Vu Minh Viet (page content)
          Minh Nguyen (conversion to PHP)
  description: About page: the company and the project team.
*/

require_once "settings.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($host, $user, $pwd, $sql_db);

    mysqli_set_charset($conn, "utf8mb4");

   $sql = "SELECT student_id, member_name,
               project1_contribution, project2_contribution
        FROM about
        ORDER BY id ASC";

    $result = mysqli_query($conn, $sql);

} catch (mysqli_sql_exception $e) {
    die("Unable to load the About page. Please try again later.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Learn about LearnBridge and our G06 project team.">

    <title>About Us | LearnBridge Careers</title>

    <link rel="stylesheet" href="styles/styles.css">

</head>

<body>
    <!-- Common header and menu -->
<?php include "header.inc"; ?>

    <main id="main">
        <h1>About LearnBridge</h1>

<section class="about-section">
    <h2>Who We Are</h2>
            <p>
                LearnBridge is an educational technology company founded in 2026.
                We develop digital learning tools and online platforms used by
                schools, universities and training providers across Australia.
            </p>
        </section>

        <section>
            <h2>Our Mission</h2>
            <p>
                To make quality education accessible to every learner,
                regardless of ability, location or background.
            </p>
        </section>

        <section>
            <h2>Our Values</h2>
            <ul>
                <li><strong>Inclusion:</strong> We design for a wide range of learners.</li>
                <li><strong>Quality:</strong> We write clean, tested and reliable code.</li>
                <li><strong>Collaboration:</strong> We share knowledge and support each other.</li>
                <li><strong>Curiosity:</strong> We keep learning and improving.</li>
            </ul>
        </section>

<section class="about-section">
    <h2>Our Project Team</h2>
    <p>This website is presented by group G06.</p>

    <div class="group-details">
        <h3>Group and Class Details</h3>
        <ul>
            <li>Group: G06</li>
            <li>Class day: Friday</li>
            <li>Class time: 9:00 am–12:00 pm</li>
        </ul>
    </div>

    <h3>Group Members</h3>

    <div class="group-members">

    <?php while ($member = mysqli_fetch_assoc($result)) { ?>

        <article class="member-card">
            <h4>
                <?php echo htmlspecialchars($member['member_name']); ?>
            </h4>

            <ul>
                <li>
                    <strong>Student ID:</strong>
                    <?php echo htmlspecialchars($member['student_id']); ?>
                </li>

                <li>
                    <strong>Project 1 Contribution:</strong>
                    <?php echo htmlspecialchars(
                        $member['project1_contribution'] ?? 'Not specified'
                    ); ?>
                </li>

                <li>
                    <strong>Project 2 Contribution:</strong>
                    <?php echo htmlspecialchars(
                        $member['project2_contribution'] ?? 'Not specified'
                    ); ?>
                </li>
            </ul>
        </article>

    <?php } ?>

</div>

</section>

        <section>
            <h2>Our Group Photo</h2>

            <figure>
                <!-- Cho gr photo vào đây. -->
                <img src="images/group_photo.png"
                     alt="Members of group G06"
                     loading="lazy">
                <figcaption>
                    Group G06 — LearnBridge project team.
                </figcaption>
            </figure>
        </section>

        <section>
            <h2>Fun Facts About Our Team</h2>

            <table>
                <caption>Interesting Facts About G06 Members</caption>
                <thead>
                    <tr>
                        <th scope="col">Group Member</th>
                        <th scope="col">Fun Fact</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>Nguyen Tri Dung</td>
                        <td>Enjoys listening to music while relaxing.</td>
                    </tr>
                    <tr>
                        <td>Nguyen Ba Thanh Trung</td>
                        <td>Likes trying different foods.</td>
                    </tr>
                    <tr>
                        <td>Vu Minh Viet</td>
                        <td>Often stays up late watching videos.</td>
                    </tr>
                    <tr>
                        <td>Nguyen Huu Binh Minh</td>
                        <td>Enjoys sleeping in on weekends.</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- Contact details -->
        <section class="contact-section">
            <h2>Contact Us</h2>
            <address>
                LearnBridge Pty Ltd<br>
                123 Street, Melbourne VIC 3000, Australia<br>
                Email:
                <a href="mailto:G06@learnbridge.edu.au">
                    G06@learnbridge.edu.au
                </a><br>
                Phone:
                <a href="tel:+61390000000">+61 3 9000 0000</a>
            </address>
        </section>
    </main>

    <!-- Footer -->
<?php include "footer.inc"; ?>
</body>
</html>
<?php
mysqli_free_result($result);
mysqli_close($conn);
?>