<?php $loginLogo = !empty($login_branding['logo_image'])
    ? base_url('assets/images/system-branding/' . html_escape($login_branding['logo_image']))
    : base_url('assets/images/peanut-kisses.png'); ?>
<div class="login-transition" id="loginTransition" aria-hidden="true">
    <svg class="login-transition-veil" id="loginTransitionVeil" xmlns="http://www.w3.org/2000/svg"
        preserveAspectRatio="none">
        <defs>
            <mask id="loginTransitionMask" maskUnits="userSpaceOnUse" style="mask-type:luminance">
                <rect class="login-transition-mask-field" width="100%" height="100%" />
                <circle class="login-transition-aperture" id="loginTransitionAperture" r="1" />
            </mask>
        </defs>
        <rect class="login-transition-canvas" width="100%" height="100%" mask="url(#loginTransitionMask)" />
    </svg>
    <span class="login-transition-glow" id="loginTransitionGlow"></span>
    <img class="login-transition-logo" id="loginTransitionLogo" src="<?= html_escape($loginLogo) ?>"
        width="800" height="395" alt="" decoding="async" fetchpriority="high">
</div>
