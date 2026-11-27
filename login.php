<?php
// login.php - manager login page (protects manage.php)

session_set_cookie_params([
    'httponly' => true,       // JavaScript cannot read the session cookie
    'samesite' => 'Strict',   // cookie is not sent on cross-site requests
]);
session_start();

require_once 'settings.php';   // must define $host, $user, $pwd, $sql_db

// Already logged in: go straight to the manager page
if (!empty($_SESSION['user_id'])) {
    header('Location: manage.php');
    exit;
}

$page_title = 'Manager Login';
$error = '';

// Connect to the database
$conn = @mysqli_connect($host, $user, $pwd, $sql_db);
if (!$conn) {
    die('Database connection failed. Please try again later.');
}

// Create the users table if it does not exist
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Add the default account (admin / admin) if the table is empty.
// The password is stored as a hash, never as plain text.
$result = mysqli_query($conn, 'SELECT COUNT(*) AS total FROM users');
$row = mysqli_fetch_assoc($result);
if ((int) $row['total'] === 0) {
    $default_user = 'admin';
    $default_hash = password_hash('admin', PASSWORD_DEFAULT);
    $stmt = mysqli_prepare($conn, 'INSERT INTO users (username, password_hash) VALUES (?, ?)');
    mysqli_stmt_bind_param($stmt, 'ss', $default_user, $default_hash);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// CSRF token for the login form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Simple brute-force protection: lock for 60 seconds after 5 failed attempts
$max_attempts = 5;
$lock_seconds = 60;
if (!empty($_SESSION['lock_until']) && time() < $_SESSION['lock_until']) {
    $locked = true;
} else {
    $locked = false;
    if (!empty($_SESSION['lock_until'])) {
        unset($_SESSION['lock_until']);
        $_SESSION['attempts'] = 0;
    }
}

$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $token    = $_POST['csrf_token'] ?? '';

    if ($locked) {
        $error = 'Too many failed attempts. Please wait a minute and try again.';
    } elseif (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Invalid request. Please reload the page and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        // Look up the user with a prepared statement (prevents SQL injection)
        $stmt = mysqli_prepare($conn, 'SELECT id, username, password_hash FROM users WHERE username = ?');
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $user_row = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        // Always run password_verify so the response time does not reveal
        // whether the username exists
        $dummy_hash = '$2y$10$usesomesillystringforsalt.OqZQ0w0Lr8iYb2V4m3oZ4Zx1d3x7a';
        $hash_to_check = $user_row ? $user_row['password_hash'] : $dummy_hash;
        $valid = password_verify($password, $hash_to_check) && $user_row;

        if ($valid) {
            session_regenerate_id(true);   // prevents session fixation
            $_SESSION['user_id']       = (int) $user_row['id'];
            $_SESSION['username']      = $user_row['username'];
            $_SESSION['last_activity'] = time();
            unset($_SESSION['attempts'], $_SESSION['lock_until']);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            mysqli_close($conn);
            header('Location: manage.php');
            exit;
        }

        // Same message for wrong username or wrong password
        $_SESSION['attempts'] = ($_SESSION['attempts'] ?? 0) + 1;
        if ($_SESSION['attempts'] >= $max_attempts) {
            $_SESSION['lock_until'] = time() + $lock_seconds;
        }
        $error = 'Incorrect username or password.';
    }
}

mysqli_close($conn);
?>
<?php include 'header.inc'; ?>
<?php include 'nav.inc'; ?>

<main id="main">
  <h1>Manager Login</h1>
  <p>This area is for HR managers only.</p>

  <?php if (isset($_GET['logged_out'])): ?>
    <p role="status">You have been logged out.</p>
  <?php endif; ?>

  <?php if (isset($_GET['timeout'])): ?>
    <p role="alert">Your session expired. Please log in again.</p>
  <?php endif; ?>

  <?php if ($error !== ''): ?>
    <p role="alert"><?php echo htmlspecialchars($error); ?></p>
  <?php endif; ?>

  <form action="login.php" method="post" novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

    <p>
      <label for="username">Username</label><br>
      <input type="text" id="username" name="username"
             value="<?php echo htmlspecialchars($username); ?>"
             autocomplete="username">
    </p>

    <p>
      <label for="password">Password</label><br>
      <input type="password" id="password" name="password" autocomplete="current-password">
    </p>

    <p><button type="submit">Log in</button></p>
  </form>
</main>

<?php include 'footer.inc'; ?>