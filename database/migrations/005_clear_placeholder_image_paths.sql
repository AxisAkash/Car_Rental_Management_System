-- 005: some cars point at the old shared placeholder drawings (assets/images/fleet-*.svg),
-- which were removed. Clearing the path makes them use the new line illustration for their
-- type. Uploaded photos (uploads/...) are not touched.

UPDATE cars SET image_path = NULL WHERE image_path LIKE 'assets/images/%';

INSERT IGNORE INTO schema_migrations (migration) VALUES ('005_clear_placeholder_image_paths');
