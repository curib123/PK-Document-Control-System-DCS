<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'services/administration/theme_service.php';
$themeVariables = Theme_service::css_variables($appearance_theme ?? []);
?>
<?php if ($themeVariables !== ''): ?>
    <style id="custom-brand-theme">:root { <?= $themeVariables ?>; }</style>
<?php endif; ?>
