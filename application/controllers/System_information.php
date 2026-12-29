<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'services/administration/system_information_service.php';
require_once APPPATH . 'services/administration/organization_service.php';

class System_information extends MY_Controller
{
    public function index($section = '')
    {
        $this->authenticate();
        if ($section === '') {
            redirect('system-information/contact');
            return;
        }
        if (!isset(System_information_service::SECTIONS[$section])) { show_404(); return; }
        $published = (new System_information_service())->sections($section);
        $this->render(System_information_service::SECTIONS[$section], 'pages/system_information/index', [
            'section'=>$section,
            'content'=>$published[$section]['content'] ?? [],
            'updated_at'=>$published[$section]['updated_at'] ?? NULL,
            'org_chart'=>$section === 'about' ? (new Organization_service())->chart() : NULL
        ]);
    }

    public function manage()
    {
        $this->require_permission('*', '*');
        require_once APPPATH . 'services/administration/theme_service.php';
        $this->render('System Settings', 'pages/system_information/manage', [
            'sections'=>(new System_information_service())->sections(),
            'has_chart'=>$this->db->count_all('organization_members') > 0,
            'appearance'=>(new Theme_service())->current()
        ]);
    }

    public function organization()
    {
        $this->require_permission('*', '*');
        $this->render('Organizational Structure', 'pages/system_information/organization_chart', [
            'org_chart'=>(new Organization_service())->chart(), 'chart_admin'=>TRUE
        ]);
    }

    public function save($section = '')
    {
        $this->require_permission('*', '*');
        if (!isset(System_information_service::SECTIONS[$section])) { show_404(); return; }
        $this->confirmed();
        try {
            $changes = (new System_information_service())->save(
                $section, $this->input->post(), $_FILES['pdf'] ?? [], (int) $this->user['id'], [
                    'logo_image'=>$_FILES['logo_image'] ?? [],
                    'background_image'=>$_FILES['background_image'] ?? []
                ]
            );
            $this->notice(System_information_service::SECTIONS[$section] . ' updated.', 'success', $changes);
        } catch (Throwable $error) {
            $this->error_notice($error);
        }
        redirect('admin/system-information');
    }

    private function chart_response(array $data, int $status = 200)
    {
        $this->output->parse_exec_vars = FALSE;
        return $this->output->set_status_header($status)->set_header('Cache-Control: no-store, private')
            ->set_content_type('application/json')->set_output(json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function chart()
    {
        $this->authenticate();
        $version = $this->input->get('version');
        $data = (new Organization_service())->chart(is_string($version) ? $version : NULL);
        if ($this->can('*', '*')) $data['csrf'] = $this->chart_token();
        return $this->chart_response($data);
    }

    private function chart_token(): array
    {
        return ['name'=>$this->security->get_csrf_token_name(), 'value'=>$this->security->get_csrf_hash()];
    }

    public function photo($id = 0, $key = '')
    {
        $this->authenticate();
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        $photo = (new Organization_service())->photo((int)$id, $key);
        if (!$photo) { show_404(); return; }
        $this->output->parse_exec_vars = FALSE;
        return $this->output->set_header('Cache-Control: private, no-store')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_header("Content-Security-Policy: default-src 'none'")
            ->set_content_type('image/jpeg')->set_output($photo);
    }

    public function member($action = '')
    {
        $this->require_permission('*', '*');
        if (!in_array($action, ['add','edit','move','remove'], TRUE)) { show_404(); return; }
        $this->confirmed();
        $route = 'admin/system-information/organization/' . $action;
        $data = ['csrf'=>$this->chart_token()];
        try {
            $result = (new Organization_service())->change($action, $this->input->post(), $_FILES['photo'] ?? []);
        } catch (Throwable $error) {
            $expected = $error instanceof DomainException;
            if (!$expected) log_message('error', 'Organization update failed: ' . $error->getMessage());
            $message = $expected ? $error->getMessage() : 'The chart could not be saved. Please try again.';
            $this->audit_event($route, NULL, ['reason'=>$message], NULL, 'failed');
            return $this->chart_response($data + ['error'=>$message], $expected ? ($error->getCode() === 409 ? 409 : 422) : 500);
        }
        if (!$this->audit_event($route, 'organization_member:' . $result['id'], $result['audit']))
            $data['warning'] = 'Chart saved. Activity logging failed. Contact your administrator.';
        return $this->chart_response($data + ['id'=>$result['id'], 'chart'=>$result['chart']]);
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
