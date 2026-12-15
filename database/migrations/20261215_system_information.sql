-- One independently versioned setting per section. Re-running preserves published content.
INSERT IGNORE INTO settings (setting_key, value) VALUES
    ('system_information.contact', '{}'),
    ('system_information.about', '{}'),
    ('system_information.user-guide', '{}'),
    ('system_information.dfd', '{}');
