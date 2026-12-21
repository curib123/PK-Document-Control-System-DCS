-- One editable template release per approved softcopy revision.
CREATE TABLE IF NOT EXISTS revision_template_releases (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    document_id BIGINT UNSIGNED NOT NULL,
    revision_id BIGINT UNSIGNED NOT NULL,
    requester_id BIGINT UNSIGNED NOT NULL,
    request_id BIGINT UNSIGNED DEFAULT NULL,
    file_id BIGINT UNSIGNED NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    downloaded_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY revision_template_release_revision (revision_id),
    UNIQUE KEY revision_template_release_file (file_id),
    KEY revision_template_release_requester (requester_id, downloaded_at, expires_at),
    CONSTRAINT revision_template_release_document_fk FOREIGN KEY (document_id) REFERENCES softcopy_documents (id) ON DELETE CASCADE,
    CONSTRAINT revision_template_release_revision_fk FOREIGN KEY (revision_id) REFERENCES softcopy_revisions (id) ON DELETE CASCADE,
    CONSTRAINT revision_template_release_requester_fk FOREIGN KEY (requester_id) REFERENCES users (id),
    CONSTRAINT revision_template_release_request_fk FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE SET NULL,
    CONSTRAINT revision_template_release_file_fk FOREIGN KEY (file_id) REFERENCES files (id),
    CONSTRAINT revision_template_release_uploader_fk FOREIGN KEY (uploaded_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
