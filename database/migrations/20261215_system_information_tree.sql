-- Published staff directory. Membership is independent of accounts and workflow assignments.
-- Chart writes serialize on the existing system_information.about settings row.
CREATE TABLE IF NOT EXISTS organization_members (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    manager_id INT UNSIGNED NULL,
    sort_order INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    job_title VARCHAR(150) NOT NULL,
    department VARCHAR(120) NOT NULL,
    photo MEDIUMBLOB NULL,
    photo_key CHAR(16) CHARACTER SET ascii NULL,
    PRIMARY KEY (id),
    KEY org_reports (manager_id, sort_order, id),
    CONSTRAINT org_manager FOREIGN KEY (manager_id) REFERENCES organization_members (id) ON DELETE RESTRICT,
    CONSTRAINT org_required CHECK (CHAR_LENGTH(TRIM(name)) > 0 AND CHAR_LENGTH(TRIM(job_title)) > 0
        AND CHAR_LENGTH(TRIM(department)) > 0 AND sort_order > 0),
    CONSTRAINT org_photo CHECK ((photo IS NULL AND photo_key IS NULL) OR
        (photo IS NOT NULL AND photo_key IS NOT NULL AND OCTET_LENGTH(photo) BETWEEN 1 AND 262144))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
