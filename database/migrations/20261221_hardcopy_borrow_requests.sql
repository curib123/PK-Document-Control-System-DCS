CREATE TABLE IF NOT EXISTS `hardcopy_borrows` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_id` bigint(20) UNSIGNED NOT NULL,
  `borrower_name` varchar(190) NOT NULL,
  `subsidiary_name` varchar(190) DEFAULT NULL,
  `borrowed_on` date NOT NULL,
  `due_on` date DEFAULT NULL,
  `duration_days` int(10) UNSIGNED DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'borrowed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `hardcopy_borrows_request` (`request_id`),
  KEY `hardcopy_borrows_borrower` (`borrower_name`),
  CONSTRAINT `hardcopy_borrows_request_fk` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`),
  CONSTRAINT `hardcopy_borrows_approved_by_fk` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `hardcopy_borrow_documents` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `borrow_id` bigint(20) UNSIGNED NOT NULL,
  `hardcopy_id` bigint(20) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hardcopy_borrow_document_unique` (`borrow_id`,`hardcopy_id`),
  KEY `hardcopy_borrow_document_hardcopy` (`hardcopy_id`),
  CONSTRAINT `hardcopy_borrow_document_borrow_fk` FOREIGN KEY (`borrow_id`) REFERENCES `hardcopy_borrows` (`id`),
  CONSTRAINT `hardcopy_borrow_document_hardcopy_fk` FOREIGN KEY (`hardcopy_id`) REFERENCES `hardcopy_documents` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `workflows` (`workflow_key`,`name`,`description`,`request_type`,`active`,`created_by`)
SELECT 'hardcopy_borrow','External Hardcopy Borrow','DCO review and approval for lending hardcopy documents to an external borrower.','hardcopy_borrow',1,u.id
FROM (SELECT id FROM users ORDER BY id LIMIT 1) u
WHERE NOT EXISTS (SELECT 1 FROM workflows WHERE workflow_key='hardcopy_borrow');

INSERT INTO `workflow_versions` (`workflow_id`,`version_number`,`status`,`is_default`,`graph`,`created_by`,`published_at`)
SELECT w.id,1,'published',1,
 JSON_OBJECT('steps',JSON_ARRAY(JSON_OBJECT('key','step_1','name','DCO Review and Approval',
 'approver',JSON_OBJECT('type','role','value',r.id,'label',r.name)))),w.created_by,NOW()
FROM workflows w JOIN roles r ON r.name='Document Control Officer' AND r.active=1
WHERE w.workflow_key='hardcopy_borrow'
 AND NOT EXISTS (SELECT 1 FROM workflow_versions v WHERE v.workflow_id=w.id);
