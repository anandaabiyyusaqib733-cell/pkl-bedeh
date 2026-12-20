SELECT
    current_database(),
    current_user,
    session_user,
    COALESCE(current_schema(), ''),
    current_setting('search_path'),
    db_role.rolsuper::text,
    db_role.rolcreatedb::text,
    has_database_privilege(current_user, 'postgres', 'CONNECT')::text
FROM pg_roles AS db_role
WHERE db_role.rolname = current_user;
