ALTER TABLE `hardcopy_borrows`
  ADD COLUMN `returned_at` datetime DEFAULT NULL AFTER `approved_by`,
  ADD COLUMN `returned_by` bigint(20) UNSIGNED DEFAULT NULL AFTER `returned_at`,
  ADD COLUMN `returned_by_name` varchar(190) DEFAULT NULL AFTER `returned_by`,
  ADD CONSTRAINT `hardcopy_borrows_returned_by_fk` FOREIGN KEY (`returned_by`) REFERENCES `users` (`id`);

ALTER TABLE `hardcopy_borrow_documents`
  ADD COLUMN `borrowed_area_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `hardcopy_id`,
  ADD COLUMN `borrowed_specific_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `borrowed_area_id`,
  ADD COLUMN `borrowed_asset_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `borrowed_specific_id`,
  ADD COLUMN `borrowed_location_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `borrowed_asset_id`,
  ADD COLUMN `returned_at` datetime DEFAULT NULL AFTER `borrowed_location_id`,
  ADD COLUMN `returned_location_id` bigint(20) UNSIGNED DEFAULT NULL AFTER `returned_at`;

UPDATE `hardcopy_borrow_documents` bd
JOIN `hardcopy_documents` d ON d.id=bd.hardcopy_id
SET bd.borrowed_area_id=d.area_id,
    bd.borrowed_specific_id=d.specific_id,
    bd.borrowed_asset_id=d.asset_id,
    bd.borrowed_location_id=d.location_id
WHERE bd.borrowed_location_id IS NULL;

INSERT INTO `workflows` (`workflow_key`,`name`,`description`,`request_type`,`active`,`created_by`)
SELECT 'hardcopy_return','External Hardcopy Return','Configured step 1 confirms each physical hardcopy has returned to its recorded location.','hardcopy_return',1,u.id
FROM (SELECT id FROM users ORDER BY id LIMIT 1) u
WHERE NOT EXISTS (SELECT 1 FROM workflows WHERE workflow_key='hardcopy_return');

INSERT INTO `workflow_versions` (`workflow_id`,`version_number`,`status`,`is_default`,`graph`,`created_by`,`published_at`)
SELECT w.id,1,'published',1,
 JSON_OBJECT('steps',JSON_ARRAY(JSON_OBJECT('key','step_1','name','Confirm Physical Return',
 'approver',JSON_OBJECT('type','role','value',r.id,'label',r.name)))),w.created_by,NOW()
FROM workflows w JOIN roles r ON r.name='Document Control Officer' AND r.active=1
WHERE w.workflow_key='hardcopy_return'
 AND NOT EXISTS (SELECT 1 FROM workflow_versions v WHERE v.workflow_id=w.id);
