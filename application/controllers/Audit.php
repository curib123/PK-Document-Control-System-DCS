<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Audit extends MY_Controller
{
    public function index()
    {
        $this->require_permission('audit', 'view');
        require_once APPPATH . 'services/audit/audit_service.php';
        $table = $this->table_state('timestamp');
        if (!in_array($table['status'], ['', 'success', 'failed'], TRUE))
            show_error('Choose a valid activity result.', 400);
        if (!isset(Audit_describer::TYPES[$table['type']])) show_error('Choose a valid activity type.', 400);
        $table['actor'] = $this->input->get('actor') ?? '';
        $table['record'] = $this->input->get('record') ?? '';
        $table['until'] = $this->input->get('until') ?? '';
        if (!is_string($table['until']) || ($table['until'] !== '' &&
            !preg_match('/^\d{4}-\d{2}-\d{2}:[1-9]\d{0,8}$/D', $table['until'])))
            show_error('Invalid activity page. Refresh Activity Logs.', 400);
        if (!is_string($table['actor']) || !preg_match('/^\d{0,18}$/D', $table['actor']) ||
            !is_string($table['record']) || strlen($table['record']) > 120 ||
            ($table['record'] !== '' && !preg_match('/^[a-z_]+(?::\d+)*$/D', $table['record'])))
            show_error('Choose a valid user or record.', 400);
        $table['sort'] = 'timestamp';
        if ($this->input->get('dir') === NULL)
            $table['dir'] = 'DESC';
        $names = array_column($this->db->select('id,CONCAT_WS(" ",first_name,last_name) AS name', FALSE)
            ->get('users')->result_array(), 'name', 'id');
        $result = (new Audit_service(PK_ROOT . '/storage/audit'))->listing($table, $names);
        $table['page'] = $result['page'];
        $this->render('Activity Logs', 'pages/administration/audit', [
            'rows' => $result['rows'],
            'total' => $result['total'],
            'counts' => $result['counts'],
            'until' => $result['until'],
            'actor_filter' => $names[$table['actor']] ?? ($table['actor'] === '0' ? 'Unauthenticated' : 'User #' . $table['actor']),
            'table' => $table,
            'audit_warnings' => $result['warnings']
        ]);
    }
}
