-- Restore pre-2.0 (legacy 1.x) plugin data for Interactive Polish Map.
--
-- Use for testing the legacy-configuration import flow: after running
-- this file the database looks like an authentic pre-2.0 install —
-- only ipm_type, ipm_menu and ipm_districts_* exist, no schema-version
-- marker — so the "There is legacy configuration…" admin notice shows
-- and the Import action can be exercised.
--
-- Usage:
--   wp db query < this-file.sql
--   (or) wp db import this-file.sql   — works as a plain SQL file too
--
-- Existing plugin options are removed first so the restore is repeatable.
-- All URLs point to example.com and are safe test data.

-- 1. Clean slate: remove all current plugin options (old and new format).
DELETE FROM `wp_options` WHERE `option_name` LIKE 'ipm\_%';

-- 2. Legacy map size (pre-2.0 used ipm_type; 2.x renamed it to ipm_size).
INSERT INTO `wp_options` (`option_name`, `option_value`, `autoload`)
VALUES ('ipm_type', '500', 'yes');

-- 3. Legacy districts-list position (Polish pre-2.0 values).
INSERT INTO `wp_options` (`option_name`, `option_value`, `autoload`)
VALUES ('ipm_menu', 'ponizej', 'yes');

-- 4. Legacy province URLs (one option per province, Polish names).
INSERT INTO `wp_options` (`option_name`, `option_value`, `autoload`) VALUES
('ipm_districts_dolnoslaskie',        'https://example.com/dolnoslaskie',        'yes'),
('ipm_districts_kujawsko_pomorskie',  'https://example.com/kujawsko_pomorskie',  'yes'),
('ipm_districts_lubelskie',           'https://example.com/lubelskie',           'yes'),
('ipm_districts_lubuskie',            'https://example.com/lubuskie',            'yes'),
('ipm_districts_lodzkie',             'https://example.com/lodzkie',             'yes'),
('ipm_districts_malopolskie',         'https://example.com/malopolskie',         'yes'),
('ipm_districts_mazowieckie',         'https://example.com/mazowieckie',         'yes'),
('ipm_districts_opolskie',            'https://example.com/opolskie',            'yes'),
('ipm_districts_podkarpackie',        'https://example.com/podkarpackie',        'yes'),
('ipm_districts_podlaskie',           'https://example.com/podlaskie',           'yes'),
('ipm_districts_pomorskie',           'https://example.com/pomorskie',           'yes'),
('ipm_districts_slaskie',             'https://example.com/slaskie',             'yes'),
('ipm_districts_swietokrzyskie',      'https://example.com/swietokrzyskie',      'yes'),
('ipm_districts_warminsko_mazurskie', 'https://example.com/warminsko_mazurskie', 'yes'),
('ipm_districts_wielkopolskie',       'https://example.com/wielkopolskie',       'yes'),
('ipm_districts_zachodniopomorskie',  'https://example.com/zachodniopomorskie',  'yes');
