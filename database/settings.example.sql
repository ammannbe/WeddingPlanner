-- Beispielstruktur ohne produktive oder personenbezogene Werte.
-- Die Werte werden installationsspezifisch direkt in content_settings gepflegt.

-- admin_password_hash: password_hash() des Brautpaar-Passworts, danach im Brautpaar-Bereich änderbar.

INSERT INTO content_settings (setting_key, setting_value) VALUES
('admin_password_hash', ''),
('site_name', ''),
('partner_one', ''),
('partner_two', ''),
('timezone', 'UTC'),
('wedding_at', ''),
('rsvp_closes_at', ''),
('accommodation_enabled', '0'),
('accommodation_location', ''),
('accommodation_closes_at', ''),
('accommodation_url', ''),
('accommodation_prices', ''),
('accommodation_prices_note', ''),
('photos_release_at', ''),
('photos_release_end_at', ''),
('photos_download_release_at', ''),
('photos_download_release_end_at', ''),
('wall_release_at', ''),
('menu_release_at', ''),
('change_contact', ''),
('toastmaster_names', ''),
('toastmaster_email', ''),
('toastmaster_phone', ''),
('locations_json', '{}'),
('photos_json', '{}'),
('bank_iban', ''),
('bank_account_holders', ''),
('bank_address', ''),
('bank_qr_svg', ''),
('planning_notes', '')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);
