-- Track request status updates already seen by each requester.
CREATE TABLE IF NOT EXISTS request_notification_receipts (
    user_id BIGINT UNSIGNED NOT NULL,
    request_id BIGINT UNSIGNED NOT NULL,
    seen_updated_at DATETIME NOT NULL,
    PRIMARY KEY (user_id, request_id),
    KEY idx_request_notification_receipt_request (request_id),
    CONSTRAINT fk_request_notification_receipt_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_request_notification_receipt_request FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Start from a clean unread state for existing requests; future status changes create badges.
INSERT IGNORE INTO request_notification_receipts (user_id, request_id, seen_updated_at)
SELECT requested_by, id, updated_at
FROM requests
WHERE status IN ('submitted', 'approved', 'rejected', 'completed');
