-- Preserve existing grants, identifiers and custom roles.
UPDATE permissions
SET name = 'Activity Logs: View', module_label = 'Activity Logs',
    description = 'View activity logs, IP addresses and changes to records.'
WHERE module_key = 'audit' AND action_key = 'view';
