WITH expected(database_name) AS (
    VALUES
        ('pkl_monitor_restore_verify_20261219_181114_041cd1cb'),
        ('pkl_monitor_restore_verify_20261219_181305_121f2712'),
        ('pkl_monitor'),
        ('pkl_monitor_concurrency_test')
)
SELECT
    expected.database_name,
    (db_catalog.oid IS NOT NULL)::text,
    CASE
        WHEN db_catalog.oid IS NULL THEN ''
        ELSE pg_database_size(db_catalog.datname)::text
    END,
    CASE
        WHEN db_catalog.oid IS NULL THEN ''
        ELSE pg_size_pretty(pg_database_size(db_catalog.datname))
    END,
    CASE
        WHEN db_catalog.oid IS NULL THEN ''
        ELSE (db_catalog.datdba = db_role.oid OR db_role.rolsuper)::text
    END
FROM expected
LEFT JOIN pg_database AS db_catalog
    ON db_catalog.datname = expected.database_name
JOIN pg_roles AS db_role
    ON db_role.rolname = current_user
ORDER BY expected.database_name;
