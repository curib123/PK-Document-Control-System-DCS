<?php
$branding = $branding + [
    'system_name'=>'PK Document Control',
    'system_subtitle'=>'PK Document Control System',
    'system_description'=>'Find records, track requests and review documents.',
    'feature_documents_title'=>'Documents together',
    'feature_documents_description'=>'Browse scanned, softcopy, hardcopy and external records in one workspace.',
    'feature_requests_title'=>'Requests with clear status',
    'feature_requests_description'=>'Submit changes and follow each request through review.',
    'feature_activity_title'=>'Activity you can trace',
    'feature_activity_description'=>'Review document changes and important actions in the activity history.'
];
$logoUrl = !empty($branding['logo_image'])
    ? base_url('assets/images/system-branding/' . html_escape($branding['logo_image']))
    : base_url('assets/images/peanut-kisses.png');
$backgroundUrl = !empty($branding['background_image'])
    ? base_url('assets/images/system-branding/' . html_escape($branding['background_image']))
    : base_url('assets/images/building.jpg');
?>
<!doctype html>
<html lang="en" data-logout-destination<?= !empty($logout_expired) ? ' data-auth-expired' : '' ?>>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="<?= html_escape($appearance_theme['brand_color'] ?? '#C9224D') ?>">

    <title>Sign In · <?= html_escape($branding['system_name']) ?></title>

    <link rel="icon" href="<?= html_escape($logoUrl) ?>">
    <?php $this->load->view('reusable_components/pwa_head'); ?>

    <!-- Office LAN assets; no external CDN requests. -->
    <link rel="stylesheet" href="<?= base_url('assets/css/vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/vendor/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/vendor/poppins.css') ?>">

    <link rel="stylesheet" href="<?= base_url('assets/css/colors.css?v=' . filemtime(FCPATH . 'assets/css/colors.css')) ?>">
    <?php $this->load->view('reusable_components/theme_palette', ['appearance_theme'=>$appearance_theme ?? []]); ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=' . filemtime(FCPATH . 'assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/motion.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/unified-ux.css?v=' . filemtime(FCPATH . 'assets/css/unified-ux.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/login-transition.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/logout-transition.css') ?>">
    <script src="<?= base_url('assets/js/logout-transition.js') ?>"></script>
</head>

<body class="login-page" style="background-image: url('<?= html_escape($backgroundUrl) ?>')">
    <?php $this->load->view('reusable_components/logout_transition'); ?>

    <main class="login-shell">

        <section class="login-cover" aria-labelledby="loginWelcomeHeading">
            <div class="login-intro">
                <span class="login-kicker">Your document workspace</span>
                <h1 id="loginWelcomeHeading" class="login-welcome"><?= html_escape($branding['system_name']) ?></h1>
                <p><?= nl2br(html_escape($branding['system_description'])) ?></p>
                <ul class="login-highlights" aria-label="What you can do">
                    <?php foreach ([
                        ['fa-folder-tree', 'feature_documents_title', 'feature_documents_description'],
                        ['fa-diagram-project', 'feature_requests_title', 'feature_requests_description'],
                        ['fa-clock-rotate-left', 'feature_activity_title', 'feature_activity_description']
                    ] as [$icon, $heading, $description]): ?>
                        <li class="login-highlight">
                            <span class="login-highlight-icon"><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i></span>
                            <span><strong><?= html_escape($branding[$heading]) ?></strong><small><?= nl2br(html_escape($branding[$description])) ?></small></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>

        <section class="login-panel" aria-labelledby="loginHeading">

            <div class="login-card">

                <div class="container">
                    <img src="<?= html_escape($logoUrl) ?>" alt="<?= html_escape($branding['system_name']) ?> logo">
                </div>
                <h2 id="loginHeading">Sign in to your account</h2>
                <p class="login-subtitle"><?= html_escape($branding['system_subtitle']) ?></p>

                <form method="post" action="<?= site_url('login') ?>">

                    <!-- CSRF Protection -->
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>"
                        value="<?= $this->security->get_csrf_hash() ?>">

                    <div class="mb-3">
                        <label class="form-label" for="login">
                            Username
                        </label>

                        <input class="form-control login-input" id="login" name="login" type="text"
                            placeholder="Enter your username" autocomplete="username" required autofocus>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="password">
                            Password
                        </label>

                        <div class="position-relative">
                            <input class="form-control login-input pe-5" id="password" name="password" type="password"
                                placeholder="Enter your password" autocomplete="current-password" required>
                            <button type="button" id="togglePassword" aria-controls="password" aria-label="Show password"
                                class="btn position-absolute top-0 end-0 h-100 text-secondary" hidden>
                                <i class="fa-solid fa-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <button class="btn btn-primary login-submit w-100" type="submit">
                        Sign In
                    </button>

                </form>

                <section class="login-contact" aria-labelledby="login-contact-heading">
                    <div class="login-contact-heading">
                        <h3 id="login-contact-heading">Contact Us</h3>
                        <?php if (count($contacts) > 1): ?>
                            <div class="login-contact-nav" hidden>
                                <button type="button" aria-label="Previous contact" aria-controls="login-contact-details">
                                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                                </button>
                                <span aria-live="polite" aria-atomic="true"></span>
                                <button type="button" aria-label="Next contact" aria-controls="login-contact-details">
                                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div id="login-contact-details">
                        <?php $this->load->view('pages/system_information/contact_details', [
                            'contacts'=>$contacts, 'compact'=>TRUE
                        ]); ?>
                    </div>
                </section>

                <p class="login-footnote">
                    Account access is managed by your system administrator.
                </p>

            </div>
        </section>

    </main>

    <?php if (count($contacts) > 1): ?>
        <script src="<?= base_url('assets/js/login-contacts.js?v=' . filemtime(FCPATH . 'assets/js/login-contacts.js')) ?>"></script>
    <?php endif; ?>
    <script src="<?= base_url('assets/js/login-password.js?v=' . filemtime(FCPATH . 'assets/js/login-password.js')) ?>"></script>
    <script src="<?= base_url('assets/js/motion.js') ?>"></script>
    <?php $this->load->view('reusable_components/auth_alert'); ?>
</body>

</html>
