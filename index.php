<?php
/*
  filename: index.php
  author: Nguyen Tri Dung (page content)
          Minh Nguyen (conversion to PHP)
  description: Home page.
               The vacancy cards come from the jobs table.
*/

$open_job_count = 0;
$open_roles_word = "open roles";

require_once "home_jobs.inc";
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="LearnBridge is hiring web developers and designers to build accessible, inclusive online learning platforms.">
  <title>Home | LearnBridge Careers</title>
  <link rel="stylesheet" href="styles/styles.css">

  <style>
    .home .slogan {
      font-size: 1.3rem;
      font-style: italic;
      color: #ffdd57;
    }
  </style>
</head>
<body class="home">
  <!-- header.inc already contains the skip link and navigation -->
<?php include __DIR__ . "/header.inc"; ?>

  <main id="main">
    <section class="hero">
      <div class="hero-text">
        <span class="eyebrow">We are hiring</span>
        <h1>LearnBridge</h1>
        <p class="slogan">Learning without barriers</p>
        <p>LearnBridge is an educational technology company creating accessible and inclusive digital learning tools. We are growing our team and looking for web developers and designers who care about great education.</p>
        <p><a class="btn btn-light" href="jobs.php">View open positions</a></p>
      </div>
      <img class="hero-img" src="images/hero.png" alt="Laptop displaying an online learning lesson" width="480" height="320">
    </section>

    <div class="search-section">
      <form class="search-box" action="search.php" method="get" role="search">
        <label for="search">Search for a job</label>
        <div class="search-row">
          <input type="search" id="search" name="q" placeholder="e.g. front-end developer">
          <button type="submit">Search</button>
        </div>
      </form>
    </div>

    <section aria-label="LearnBridge in numbers">
      <ul class="stats-list">
        <li><strong>50,000+</strong> active learners</li>
        <li><strong>120</strong> partner schools</li>
<?php if ($open_job_count > 0) { ?>
        <li><strong><?php echo $open_job_count; ?></strong> <?php echo $open_roles_word; ?></li>
<?php } ?>
        <li><strong>WCAG 2.2</strong> AA standard</li>
      </ul>
    </section>

    <section>
      <h2>Why work with us?</h2>
      <p class="section-intro">We believe good technology removes barriers to learning.
         Here is what you can expect when you join our team.</p>
      <ul class="card-grid">
        <li class="card">
          <h3>Meaningful work</h3>
          <p>Your code and designs help thousands of students learn online every day.</p>
        </li>
        <li class="card">
          <h3>Accessibility first</h3>
          <p>We build to WCAG standards from day one, so every learner can take part.</p>
        </li>
        <li class="card">
          <h3>Flexible working</h3>
          <p>Hybrid arrangements and flexible hours that fit your life.</p>
        </li>
        <li class="card">
          <h3>Room to grow</h3>
          <p>A training budget and mentoring for every team member.</p>
        </li>
      </ul>
    </section>

    <section>
      <h2>Current vacancies</h2>