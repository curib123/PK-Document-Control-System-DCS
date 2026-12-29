<!doctype html>
<html lang="en" <?= !empty($login_transition) ? ' data-login-transition' : '' ?>>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="<?= html_escape($appearance_theme['brand_color'] ?? '#C9224D') ?>">
    <title><?= html_escape($title) ?> · PK Document Control</title>
    <script src="<?= base_url('assets/js/theme.js?v=' . filemtime(FCPATH . 'assets/js/theme.js')) ?>"></script>
    <link rel="icon" href="<?= base_url('assets/images/peanut-kisses.png') ?>">
    <?php $this->load->view('reusable_components/pwa_head'); ?>
    <!-- Local libraries; no internet access is required on office clients. -->
    <link rel="stylesheet" href="<?= base_url('assets/css/vendor/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/vendor/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/vendor/poppins.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/colors.css?v=' . filemtime(FCPATH . 'assets/css/colors.css')) ?>">
    <?php $this->load->view('reusable_components/theme_palette', ['appearance_theme'=>$appearance_theme ?? []]); ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css?v=' . filemtime(FCPATH . 'assets/css/app.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/document-view.css?v=' . filemtime(FCPATH . 'assets/css/document-view.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/unified-ux.css?v=' . filemtime(FCPATH . 'assets/css/unified-ux.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/roles-permission.css?v=' . filemtime(FCPATH . 'assets/css/roles-permission.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/action-feedback.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/dashboard.css?v=' . filemtime(FCPATH . 'assets/css/dashboard.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/motion.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/backup.css?v=' . filemtime(FCPATH . 'assets/css/backup.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/logout-transition.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/plan-enhancements.css?v=' . filemtime(FCPATH . 'assets/css/plan-enhancements.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/view-modals.css?v=' . filemtime(FCPATH . 'assets/css/view-modals.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/pwa.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/theme.css?v=' . filemtime(FCPATH . 'assets/css/theme.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/document-header.css?v=' . filemtime(FCPATH . 'assets/css/document-header.css')) ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/registers.css?v=' . filemtime(FCPATH . 'assets/css/registers.css')) ?>">
    <?php if (($content_view ?? '') === 'pages/administration/audit'): ?>
        <link rel="stylesheet" href="<?= base_url('assets/css/activity.css?v=' . filemtime(FCPATH . 'assets/css/activity.css')) ?>">
    <?php endif; ?>
    <?php if (in_array(($content_view ?? ''), ['pages/appearance/index', 'pages/system_information/manage'], TRUE)): ?>
        <link rel="stylesheet" href="<?= base_url('assets/css/theme-builder.css?v=' . filemtime(FCPATH . 'assets/css/theme-builder.css')) ?>">
    <?php endif; ?>
    <?php if (($content_view ?? '') === 'pages/workflow_builder/index'): ?>
        <link rel="stylesheet" href="<?= base_url('assets/css/workflow-builder.css?v=' . filemtime(FCPATH . 'assets/css/workflow-builder.css')) ?>">
    <?php endif; ?>
    <?php if (strtolower($this->router->fetch_class()) === 'system_information'): ?>
        <link rel="stylesheet" href="<?= base_url('assets/css/system-information.css?v=' . filemtime(FCPATH . 'assets/css/system-information.css')) ?>">
        <?php if (isset($org_chart)): ?>
            <link rel="stylesheet" href="<?= base_url('assets/css/organization-chart.css?v=' . filemtime(FCPATH . 'assets/css/organization-chart.css')) ?>">
        <?php endif; ?>
    <?php endif; ?>
    <?php if (!empty($login_transition)): ?>
        <link rel="preload" as="image" href="<?= base_url('assets/images/peanut-kisses.png') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/css/login-transition.css') ?>">
        <style>
            html[data-login-transition]:not([data-login-stage]) .app-shell {
                visibility: hidden
            }
        </style>
        <noscript>
            <style>
                html[data-login-transition] {
                    overflow: auto
                }

                html[data-login-transition] .app-shell {
                    visibility: visible !important
                }

                #loginTransition {
                    display: none
                }
            </style>
        </noscript>
        <script src="<?= base_url('assets/js/login-transition.js?v=' . filemtime(FCPATH . 'assets/js/login-transition.js')) ?>"></script>
    <?php endif; ?>
</head>

<body<?= str_starts_with($content_view ?? '', 'pages/request/') ? ' data-request-page' : '' ?>>
    <?php $this->load->view('reusable_components/logout_transition'); ?>
    <?php if (!empty($login_transition))
        $this->load->view('reusable_components/login_transition'); ?>
