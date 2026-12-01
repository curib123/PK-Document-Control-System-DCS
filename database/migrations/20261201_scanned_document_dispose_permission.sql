-- Direct disposal of scanned documents. Apply after 20261117_scanned_documents.sql. Safe to rerun.
-- Not granted to any role automatically: an administrator assigns it under Administration > Roles.
INSERT INTO permissions (name,module_key,module_label,action_key,action_label,description,version) VALUES
 ('Scanned Documents: Dispose','scanned_documents','Scanned Documents','dispose','Dispose','Dispose of active scanned documents directly, with a recorded reason.',1)
ON DUPLICATE KEY UPDATE name=VALUES(name),description=VALUES(description);
