
<?php
/*
  filename: about.php
  author: Vu Minh Viet
  description: LearnBridge company information and G06 project team.
*/

// Connect to the LearnBridge database.
require_once "settings.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = mysqli_connect($host, $user, $pwd, $sql_db);
    mysqli_set_charset($conn, "utf8mb4");

    // Retrieve group members in ascending database ID order.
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

    <style>
        /* Main About page theme */
        .about-page {
            --burgundy: #6a1424;
            --burgundy-dark: #48101c;
            --cream: #faf7f2;
            --soft-cream: #f1ebe3;
            --text: #292421;
            --muted: #746b65;

            max-width: 1100px;
            margin: 0 auto;
            padding: 2rem 1.5rem 4rem;
            color: var(--text);
        }

        .about-page * {
            box-sizing: border-box;
        }

        /* Hero introduction */
        .about-hero {
            padding: 4rem 3rem;
            margin-bottom: 2rem;
            color: #ffffff;
            background: var(--burgundy);
            border-radius: 16px;
        }

        .about-hero .eyebrow {
            margin-bottom: 1rem;
            color: #ead5d5;
            font-size: 0.85rem;
            font-weight: bold;
            letter-spacing: 0.15rem;
            text-transform: uppercase;
        }

        .about-hero h1 {
            margin: 0 0 1rem;
            font-size: clamp(2rem, 5vw, 3.5rem);
            line-height: 1.15;
        }

        .about-hero p {
            max-width: 650px;
            margin: 0;
            color: #f5e9e7;
            font-size: 1.05rem;
            line-height: 1.8;
        }

        /* General content sections */
        .about-page .modern-section {
            padding: 2rem;
            margin-bottom: 1.5rem;
            background: #ffffff;
            border: 1px solid #e7dfd6;
            border-radius: 12px;
        }

        .about-page .section-label {
            margin-bottom: 0.5rem;
            color: var(--burgundy);
            font-size: 0.8rem;
            font-weight: bold;
            letter-spacing: 0.12rem;
            text-transform: uppercase;
        }

        .about-page .modern-section h2 {
            margin-top: 0;
            margin-bottom: 1rem;
            color: var(--burgundy-dark);
            font-size: 1.7rem;
        }

        .about-page .modern-section p {
            line-height: 1.8;
        }

        /* Mission and values */
        .about-intro-grid,
        .values-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .intro-card,
        .value-card {
            padding: 1.75rem;
            background: var(--cream);
            border: 1px solid #e7dfd6;
            border-radius: 12px;
        }

        .intro-card h2,
        .value-card h3 {
            margin-top: 0;
            color: var(--burgundy);
        }

        .intro-card p,
        .value-card p {
            margin-bottom: 0;
            line-height: 1.7;
        }

        /* Group details */
        .group-info {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1rem;
        }

        .group-info-item {
            padding: 1.25rem;
            background: var(--cream);
            border-radius: 8px;
        }

        .group-info-item strong {
            display: block;
            margin-bottom: 0.4rem;
            color: var(--burgundy);
        }

        /* Member cards */
        .member-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
            margin-top: 1.5rem;
        }

        .member-card {
            padding: 1.5rem;
            background: var(--cream);
            border: 1px solid #e7dfd6;
            border-top: 4px solid var(--burgundy);
            border-radius: 10px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .member-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(72, 16, 28, 0.1);
        }

        .member-card h3 {
            margin-top: 0;
            margin-bottom: 1rem;
            color: var(--burgundy);
            font-size: 1.2rem;
        }

        .member-card ul {
            margin: 0;
            padding-left: 1.2rem;
        }

        .member-card li {
            margin-bottom: 0.75rem;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .member-card li:last-child {
            margin-bottom: 0;
        }

        .no-members {
            padding: 1.5rem;
            color: var(--muted);
            background: var(--cream);
            border-radius: 8px;
        }

        /* Group photo */
        .group-photo {
            margin: 0;
            padding: 1rem;
            text-align: center;
            background: var(--cream);
            border-radius: 12px;
        }

        .group-photo img {
            display: block;
            width: 100%;
            max-width: 750px;
            height: auto;
            margin: 0 auto;
            border-radius: 8px;
        }

        .group-photo figcaption {
            margin-top: 1rem;
            color: var(--muted);
        }

        /* Fun facts table */
        .facts-table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .facts-table {
            width: 100%;
            border-collapse: collapse;
        }

        .facts-table th,
        .facts-table td {
            padding: 1rem;
            border: 1px solid #e7dfd6;
            text-align: left;
            line-height: 1.6;
        }

        .facts-table th {
            color: #ffffff;
            background: var(--burgundy);
        }

        .facts-table tbody tr:nth-child(even) {
            background: var(--cream);
        }

        /* Contact section */
        .about-contact {
            color: #ffffff;
            background: var(--burgundy) !important;
        }

        .about-contact h2 {
            color: #ffffff !important;
        }

        .about-contact address {
            font-style: normal;
            line-height: 2;
        }

        .about-contact a {
            color: #ffffff;
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .about-contact a:hover {
            color: #f0d8d8;
        }

        /* Keyboard accessibility */
        .about-page a:focus-visible {
            outline: 3px solid #d9a6a6;
            outline-offset: 4px;
        }

        /* Mobile layout */
        @media (max-width: 600px) {
            .about-page {
                padding: 1rem 0.75rem 2rem;
            }

            .about-hero {
                padding: 2.5rem 1.5rem;
            }

            .about-page .modern-section {
                padding: 1.25rem;
            }

            .about-intro-grid,
            .values-grid,
            .member-grid {
                grid-template-columns: 1fr;
            }

            .group-info {
                grid-template-columns: 1fr;
            }

            .member-card {
                padding: 1.25rem;
            }

            .facts-table th,
            .facts-table td {
                padding: 0.65rem;
                font-size: 0.9rem;
            }
        }
    </style>
</head>

<body>

    <!-- Shared website header and navigation -->
    <?php include "header.inc"; ?>

    <main id="main" class="about-page">

        <!-- Main introduction -->
        <header class="about-hero">
            <p class="eyebrow">About LearnBridge</p>
            <h1>Building a better future through education.</h1>
            <p>
                LearnBridge is an educational technology company founded in 2026.
                We develop digital learning tools and online platforms used by
                schools, universities and training providers across Australia.
            </p>
        </header>

        <!-- Company mission -->
        <div class="about-intro-grid">
            <section class="intro-card">
                <p class="section-label">Our Purpose</p>
                <h2>Our Mission</h2>
                <p>
                    To make quality education accessible to every learner,
                    regardless of ability, location or background.
                </p>
            </section>

            <section class="intro-card">
                <p class="section-label">Our Direction</p>
                <h2>Our Vision</h2>
                <p>
                    To support a more connected learning environment through
                    accessible and useful digital education tools.
                </p>
            </section>
        </div>

        <!-- Company values -->
        <section class="modern-section">
            <p class="section-label">What Matters to Us</p>
            <h2>Our Values</h2>

            <div class="values-grid">
                <article class="value-card">
                    <h3>Inclusion</h3>
                    <p>We design for a wide range of learners.</p>
                </article>

                <article class="value-card">
                    <h3>Quality</h3>
                    <p>We write clean, tested and reliable code.</p>
                </article>

                <article class="value-card">
                    <h3>Collaboration</h3>
                    <p>We share knowledge and support each other.</p>
                </article>

                <article class="value-card">
                    <h3>Curiosity</h3>
                    <p>We keep learning and improving.</p>
                </article>
            </div>
        </section>

        <!-- Project team information -->
        <section class="modern-section">
            <p class="section-label">Meet the Team</p>
            <h2>Our Project Team</h2>

            <p>
                This website is presented by group G06.
                We work together to develop the LearnBridge project.
            </p>

            <h3>Group and Class Details</h3>

            <div class="group-info">
                <div class="group-info-item">
                    <strong>Group</strong>
                    G06
                </div>

                <div class="group-info-item">
                    <strong>Class Day</strong>
                    Friday
                </div>

                <div class="group-info-item">
                    <strong>Class Time</strong>
                    9:00 am–12:00 pm
                </div>
            </div>

            <h3>Group Members</h3>

            <!-- Display members retrieved from the database -->
            <div class="member-grid">
                <?php if (mysqli_num_rows($result) > 0) { ?>

                    <?php while ($member = mysqli_fetch_assoc($result)) { ?>
                        <article class="member-card">
                            <h3>
                                <?php echo htmlspecialchars($member['member_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </h3>

                            <ul>
                                <li>
                                    <strong>Student ID:</strong>
                                    <?php echo htmlspecialchars($member['student_id'], ENT_QUOTES, 'UTF-8'); ?>
                                </li>

                                <li>
                                    <strong>Project 1 Contribution:</strong>
                                    <?php echo htmlspecialchars($member['project1_contribution'] ?? 'Not specified', ENT_QUOTES, 'UTF-8'); ?>
                                </li>

                                <li>
                                    <strong>Project 2 Contribution:</strong>
                                    <?php echo htmlspecialchars($member['project2_contribution'] ?? 'Not specified', ENT_QUOTES, 'UTF-8'); ?>
                                </li>
                            </ul>
                        </article>
                    <?php } ?>

                <?php } else { ?>

                    <p class="no-members">
                        No group members have been added yet.
                    </p>

                <?php } ?>
            </div>
        </section>

        <!-- Group photo -->
        <section class="modern-section">
            <p class="section-label">Together as G06</p>
            <h2>Our Group Photo</h2>

            <figure class="group-photo">
                <img src="images/group_photo.png"
                     alt="Members of group G06"
                     loading="lazy">

                <figcaption>
                    Group G06 — LearnBridge project team.
                </figcaption>
            </figure>
        </section>

        <!-- Fun facts about team members -->
        <section class="modern-section">
            <p class="section-label">A Little About Us</p>
            <h2>Fun Facts About Our Team</h2>

            <div class="facts-table-wrapper">
                <table class="facts-table">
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
            </div>
        </section>

        <!-- Company contact information -->
        <section class="modern-section about-contact">
            <p class="section-label">Get in Touch</p>
            <h2>Contact Us</h2>

            <address>
                LearnBridge Pty Ltd<br>
                123 Street, Melbourne VIC 3000, Australia<br>

                Email:
                <a href="mailto:G06@learnbridge.edu.au">
                    G06@learnbridge.edu.au
                </a><br>

                Phone:
                <a href="tel:+61390000000">
                    +61 3 9000 0000
                </a>
            </address>
        </section>

    </main>

    <!-- Shared website footer -->
    <?php include "footer.inc"; ?>

</body>
</html>

<?php
// Release database resources.
mysqli_free_result($result);
mysqli_close($conn);
?>
