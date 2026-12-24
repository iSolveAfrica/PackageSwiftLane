<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require_once("lib/OtpService.php");
require_once("helpers/csrf.php");

$core = new Core();
$db = new Conexion();
$otp = new OtpService();
$message = '';
$error = '';

if (empty($_SESSION['forgot_reset_token'])) {
    header('Location: forgot-password.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pass  = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $pass2 = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

    if (!cdp_csrf_validate_request()) {
        $error = 'Your form session expired. Please try again.';
    } elseif (strlen($pass) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($pass !== $pass2) {
        $error = 'Passwords do not match.';
    } else {
        $userId = $otp->consumeResetSession($_SESSION['forgot_reset_token']);
        if (!$userId) {
            $error = 'Reset session expired. Please restart forgot password flow.';
        } else {
            $db->cdp_query("UPDATE cdb_users SET password=:password WHERE id=:id");
            $db->bind(':password', password_hash($pass, PASSWORD_DEFAULT));
            $db->bind(':id', (int)$userId);
            $db->cdp_execute();

            unset($_SESSION['forgot_reset_token']);
            $otp->revokeAllTrustedDevices($userId);
            if (function_exists('sc_credentialsChanged')) sc_credentialsChanged($userId, true);
            
            $message = 'Password updated successfully. You can now log in.';
        }
    }
}
?>
<?php if (!function_exists('cdp_asset')) { require_once __DIR__ . '/../../helpers/asset.php'; } ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="keywords" content="Swiftlane - Integrated Web Shipping System">
    <meta name="author" content="iSolveAfrica Ltd.">
    <meta name="description" content="">
    <!-- favicon -->
    <title>Reset Password | <?php echo $core->site_name; ?></title>
    <link rel="icon" type="image/png" sizes="16x16" href="assets/<?php echo $core->favicon ?>">

    <!-- Bootstrap -->
    <link href="<?= cdp_asset('assets/css_main_swiftlane/css/bootstrap.min.css') ?>" rel="stylesheet" type="text/css" />
    <!-- Icons -->
    <link href="<?= cdp_asset('assets/css_main_swiftlane/css/materialdesignicons.min.css') ?>" rel="stylesheet" type="text/css" />
    <!-- Main Css -->
    <link href="<?= cdp_asset('assets/css_main_swiftlane/css/style.css') ?>" rel="stylesheet" type="text/css" id="theme-opt" />
    <link href="<?= cdp_asset('assets/css_main_swiftlane/css/colors/default.css') ?>" rel="stylesheet" id="color-opt">
    <?php $cdpAuthPhoto = 'forgot'; include 'views/inc/auth_head.php'; ?>
</head>

<body class="auth-page">

    <!-- Loader -->
    <div id="preloader">
        <div id="status">
            <div class="spinner">
                <div class="double-bounce1"></div>
                <div class="double-bounce2"></div>
            </div>
        </div>
    </div>
    <!-- Loader -->

    <?php cdp_authFrameOpen($core, [
        'photo' => 'forgot',
        'badge' => 'Reset Access',
        'title' => 'Set a new password and get back in.',
        'links' => [['href' => 'login.php', 'label' => 'Sign In', 'icon' => 'log-in', 'primary' => true]],
    ]); ?>

        <div class="card auth-card auth-card--compact login-page border-0" style="z-index: 1">
            <div class="auth-card__top text-center">
                <a class="logo" href="index.php">
                    <?php echo ($core->logo_web) ? '<img src="assets/' . $core->logo_web . '" alt="' . $core->site_name . '" width="' . $core->thumb_web . '" height="' . $core->thumb_hweb . '"/>' : $core->site_name; ?>
                </a>
            </div>
            <div class="card-body">
                <h1 class="auth-heading text-center">Set New Password</h1>
                <p class="text-center auth-subtitle">Choose a strong password for your account.</p>

                <div id="msgholder2" aria-live="polite" aria-atomic="true">
                    <?php if ($message): ?>
                        <div class="alert alert-success" id="success-alert" role="status">
                            <p class="mb-0"><?php echo $message; ?> <a href="login.php" class="fw-bold">Sign in</a></p>
                        </div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger" id="success-alert" role="alert">
                            <p class="mb-0"><span class="icon-minus-sign"></span>
                                <i class="close icon-remove-circle"></i>
                                <span>Error!</span> <?php echo $error; ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>

                <div id="loader" style="display:none"></div>

                <?php if (!$message): ?>
                <form class="login-form mt-4" method="post">
                    <input type="hidden" name="<?php echo cdp_csrf_param(); ?>" value="<?php echo cdp_csrf_token(); ?>">
                    <div class="row">
                        <div class="col-12">
                            <div class="mb-3">
                                <label for="new-password" class="form-label">New Password <span class="text-danger" aria-hidden="true">*</span></label>
                                <div class="form-icon position-relative">
                                    <i data-feather="lock" class="fea icon-sm icons"></i>
                                    <input type="password" name="password" id="new-password" class="form-control ps-5" placeholder="Enter new password" required minlength="8" autocomplete="new-password" aria-describedby="password-help">
                                </div>
                                <p id="password-help" class="form-text">Use at least 8 characters.</p>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="mb-3">
                                <label for="password-confirm" class="form-label">Confirm Password <span class="text-danger" aria-hidden="true">*</span></label>
                                <div class="form-icon position-relative">
                                    <i data-feather="lock" class="fea icon-sm icons"></i>
                                    <input type="password" name="password_confirm" id="password-confirm" class="form-control ps-5" placeholder="Confirm new password" required minlength="8" autocomplete="new-password">
                                </div>
                            </div>
                        </div>

                        <div class="col-12 mb-0">
                            <div class="d-grid">
                                <button type="submit" class="btn btn-grad">Update Password</button>
                            </div>
                        </div>

                        <div class="col-12 text-center auth-footer-links">
                            <small class="text-dark me-2">Remember your password?</small>
                            <a href="login.php" class="text-dark fw-bold">Sign in</a>
                        </div>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>

    <?php cdp_authFrameClose($core); ?>

    <!-- javascript -->
    <script src="assets/custom_dependencies/jquery-3.6.0.min.js"></script>
    <script src="<?= cdp_asset('assets/css_main_swiftlane/js/bootstrap.bundle.min.js') ?>"></script>
    <!-- Icons -->
    <script src="<?= cdp_asset('assets/css_main_swiftlane/js/feather.min.js') ?>"></script>
    <!-- Main Js -->
    <script src="<?= cdp_asset('assets/css_main_swiftlane/js/plugins.init.js') ?>"></script>
    <script src="<?= cdp_asset('assets/css_main_swiftlane/js/app.js') ?>"></script>

</body>
</html>
