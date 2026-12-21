<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'services/administration/theme_service.php';

class Appearance extends MY_Controller
{
    public function index()
    {
        $this->require_permission('*', '*');
        $appearance = (new Theme_service())->current();
        $this->render('Theme Builder', 'pages/appearance/index', [
            'appearance'=>$appearance, 'appearance_theme'=>$appearance
        ]);
    }

    public function save()
    {
        $this->require_permission('*', '*');
        $this->confirmed();
        try {
            $changes = (new Theme_service())->save($this->input->post() ?: []);
            $this->notice(
                ($this->input->post('reset_color_theme') === '1' ? 'Default color theme restored.' : 'Color theme updated.'),
                'success', $changes
            );
        } catch (Throwable $error) {
            $this->error_notice($error);
        }
        redirect('admin/theme');
    }
}
