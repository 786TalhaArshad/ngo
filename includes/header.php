<?php
if (!isset($page_title)) $page_title = 'Dashboard';
$base_url = (strpos($_SERVER['PHP_SELF'], '/pages/') !== false) ? '../' : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo getOrgName(); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="<?php echo $base_url; ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-content flex-grow-1">
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm px-4">
            <button class="btn btn-sm btn-outline-success me-3" id="sidebarToggle" style="border-color: var(--border);">
                <i class="fas fa-bars"></i>
            </button>
            <span class="navbar-brand mb-0 h5"><?php echo $page_title; ?></span>
            <div class="ms-auto d-flex align-items-center">
                <span class="text-muted me-3">
                    <i class="fas fa-user-circle"></i> <?php echo $current_user_name; ?>
                </span>
                <a href="<?php echo $base_url; ?>logout.php" class="btn btn-sm btn-outline-danger">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </nav>
        <div class="content-wrapper p-4">
