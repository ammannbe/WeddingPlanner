-- Demo data for trying the application locally. Everything here is fictional.
-- Load it into an empty database after the schema exists (the first HTTP request creates it):
--   ddev mysql < database/demo-seed.sql
-- Couple login:  /brautpaar  with the password  demo-password
-- Guest logins:  "Familie Muster", "Anna & Ben Beispiel", "Tante Erika"

INSERT INTO content_settings (setting_key, setting_value) VALUES
('admin_password_hash', '$2y$10$G3G8V7zbA6ECc7IxqONI8.cG4NBLIB0PYBPqJCAjgL3u3ugDsgOSK'),
('site_name', 'Alex & Sam'),
('partner_one', 'Alex'),
('partner_two', 'Sam'),
('timezone', 'Europe/Zurich'),
('wedding_at', '2030-06-15T14:00'),
('rsvp_closes_at', '2030-05-01T23:59')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

INSERT INTO guest_groups (display_name, normalized_login) VALUES
('Familie Muster', 'familie muster'),
('Anna & Ben Beispiel', 'anna & ben beispiel'),
('Tante Erika', 'tante erika')
ON DUPLICATE KEY UPDATE display_name = VALUES(display_name);

INSERT IGNORE INTO guests (group_id, display_name, is_child, is_toastmaster, sort_order)
SELECT id, 'Max Muster', 0, 1, 1 FROM guest_groups WHERE normalized_login = 'familie muster';
INSERT IGNORE INTO guests (group_id, display_name, is_child, sort_order)
SELECT id, 'Mia Muster', 0, 2 FROM guest_groups WHERE normalized_login = 'familie muster';
INSERT IGNORE INTO guests (group_id, display_name, is_child, sort_order)
SELECT id, 'Leo Muster', 1, 3 FROM guest_groups WHERE normalized_login = 'familie muster';
INSERT IGNORE INTO guests (group_id, display_name, sort_order)
SELECT id, 'Anna Beispiel', 1 FROM guest_groups WHERE normalized_login = 'anna & ben beispiel';
INSERT IGNORE INTO guests (group_id, display_name, sort_order)
SELECT id, 'Ben Beispiel', 2 FROM guest_groups WHERE normalized_login = 'anna & ben beispiel';
INSERT IGNORE INTO guests (group_id, display_name, sort_order)
SELECT id, 'Erika Beispiel', 1 FROM guest_groups WHERE normalized_login = 'tante erika';

INSERT INTO wishlist_items (title, description, sort_order) VALUES
('Honeymoon', 'A contribution to our trip.', 10),
('Cooking class for two', 'Something to enjoy together.', 20),
('Garden bench', 'For lazy summer evenings.', 30);

INSERT INTO music_tracks (moment, title, artist, fixed, sort_order) VALUES
('Einzug', 'Canon in D', 'Johann Pachelbel', 1, 10),
('Eröffnungstanz', 'Can''t Help Falling in Love', 'Elvis Presley', 1, 20),
('Party', 'September', 'Earth, Wind & Fire', 0, 30);
