<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'services/administration/system_information_service.php';

class System_information extends MY_Controller
{
    public function index()
    {
        $this->authenticate();
        $this->render('System Information', 'pages/system_information/index', [
            'sections'=>(new System_information_service())->sections(),
            'can_edit'=>FALSE
        ]);
    }

    public function manage()
    {
        $this->require_permission('*', '*');
        $this->render('Manage System Information', 'pages/system_information/index', [
            'sections'=>(new System_information_service())->sections(),
            'can_edit'=>TRUE
        ]);
    }

    public function save($section = '')
    {
        $this->require_permission('*', '*');
        if (!isset(System_information_service::SECTIONS[$section])) { show_404(); return; }
        $this->confirmed();
        try {
            $changes = (new System_information_service())->save(
                $section, $this->input->post(), $_FILES['pdf'] ?? [], (int) $this->user['id']
            );
            $this->notice(System_information_service::SECTIONS[$section] . ' updated.', 'success', $changes);
        } catch (Throwable $error) {
            $this->error_notice($error);
        }
        redirect('admin/system-information');
    }

    public function pdf($section = '')
    {
        $this->authenticate();
        try {
            $file = (new System_information_service())->published_pdf($section);
        } catch (DomainException $error) {
            $file = NULL;
        }
        if (!$file) { show_404(); return; }
        $this->audit_event('system-information/' . $section . '/pdf', 'files:' . (int) $file['id']);
        $name = preg_replace('/[^a-zA-Z0-9._ -]/', '_', $file['original_name']);
        $this->output->parse_exec_vars = FALSE;
        $this->output->set_header('Cache-Control: no-store, private')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_header("Content-Security-Policy: frame-ancestors 'self'")
            ->set_header('Content-Disposition: inline; filename="' . $name . '"')
            ->set_content_type('application/pdf')
            ->set_output(file_get_contents(PK_ROOT . '/storage/documents/' . $file['storage_name']));
    }
}
