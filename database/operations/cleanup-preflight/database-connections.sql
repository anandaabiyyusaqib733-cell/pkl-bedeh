WITH expected(database_name) AS (
    VALUES
        ('pkl_monitor_restore_verify_20261219_181114_041cd1cb'),
        ('pkl_monitor_restore_verify_20261219_181305_121f2712'),
        ('pkl_monitor'),
        ('pkl_monitor_concurrency_test')
)
SELECT
    expected.database_name,
    count(activity.pid)::text,
    count(activity.pid) FILTER (WHERE activity.state = 'active')::text,
    count(activity.pid) FILTER (WHERE activity.state = 'idle')::text,
    count(activity.pid) FILTER (WHERE activity.state = 'idle in transaction')::text
FROM expected
LEFT JOIN pg_stat_activity AS activity
    ON activity.datname = expected.database_name
    AND activity.pid <> pg_backend_pid()
GROUP BY expected.database_name
ORDER BY expected.database_name;
