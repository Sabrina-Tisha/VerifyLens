<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VerifyLens | Evidence-Based Fact Checking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/verifylens/assets/css/style.css">
</head>
<body class="bg-light d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="/verifylens/index.php">
            <span class="text-info">Verify</span>Lens
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-2">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'index.php' ? 'active' : ''; ?>" href="/verifylens/index.php">Fact Checks</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'submit_claim.php' ? 'active' : ''; ?>" href="/verifylens/submit_claim.php">Submit a Claim</a>
                </li>
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'my_claims.php' ? 'active' : ''; ?>" href="/verifylens/my_claims.php">My Claims</a>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link text-info">
                            <?php echo htmlspecialchars($_SESSION['full_name']); ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="/verifylens/logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="btn btn-outline-info btn-sm" href="/verifylens/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-info btn-sm text-dark fw-semibold" href="/verifylens/register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container my-4 flex-grow-1">