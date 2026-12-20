WITH manifest(object_text) AS (
    SELECT json_build_array('schema', namespace.nspname)::text
    FROM pg_namespace AS namespace
    WHERE namespace.nspname !~ '^pg_'
      AND namespace.nspname <> 'information_schema'

    UNION ALL

    SELECT json_build_array(
        'type',
        namespace.nspname,
        type.typname,
        type.typtype,
        type.typcategory,
        pg_get_userbyid(type.typowner)
    )::text
    FROM pg_type AS type
    JOIN pg_namespace AS namespace
        ON namespace.oid = type.typnamespace
    WHERE namespace.nspname !~ '^pg_'
      AND namespace.nspname <> 'information_schema'
      AND type.typtype <> 'p'

    UNION ALL

    SELECT json_build_array(
        'table',
        namespace.nspname,
        relation.relname,
        relation.relkind
    )::text
    FROM pg_class AS relation
    JOIN pg_namespace AS namespace
        ON namespace.oid = relation.relnamespace
    WHERE namespace.nspname !~ '^pg_'
      AND namespace.nspname <> 'information_schema'
      AND relation.relkind IN ('r', 'p')

    UNION ALL

    SELECT json_build_array(
        'view',
        namespace.nspname,
        relation.relname,
        relation.relkind,
        pg_get_viewdef(relation.oid, true)
    )::text
    FROM pg_class AS relation
    JOIN pg_namespace AS namespace
        ON namespace.oid = relation.relnamespace
    WHERE namespace.nspname !~ '^pg_'
      AND namespace.nspname <> 'information_schema'
      AND relation.relkind IN ('v', 'm')

    UNION ALL

    SELECT json_build_array(
        'column',
        namespace.nspname,
        relation.relname,
        attribute.attnum,
        attribute.attname,
        format_type(attribute.atttypid, attribute.atttypmod),
        attribute.attnotnull,
        COALESCE(pg_get_expr(default_value.adbin, default_value.adrelid), ''),
        attribute.attidentity,
        attribute.attgenerated
    )::text
    FROM pg_attribute AS attribute
    JOIN pg_class AS relation
        ON relation.oid = attribute.attrelid
    JOIN pg_namespace AS namespace
        ON namespace.oid = relation.relnamespace
    LEFT JOIN pg_attrdef AS default_value
        ON default_value.adrelid = attribute.attrelid
        AND default_value.adnum = attribute.attnum
    WHERE namespace.nspname !~ '^pg_'
      AND namespace.nspname <> 'information_schema'
      AND relation.relkind IN ('r', 'p')
      AND attribute.attnum > 0
      AND NOT attribute.attisdropped

    UNION ALL

    SELECT json_build_array(
        'constraint',
        namespace.nspname,
        relation.relname,
        cstr.conname,
        cstr.contype,
        cstr.condeferrable,
        cstr.condeferred,
        cstr.convalidated,
        pg_get_constraintdef(cstr.oid, true)
    )::text
    FROM pg_constraint AS cstr
    JOIN pg_class AS relation
        ON relation.oid = cstr.conrelid
    JOIN pg_namespace AS namespace
        ON namespace.oid = relation.relnamespace
    WHERE namespace.nspname !~ '^pg_'
      AND namespace.nspname <> 'information_schema'

    UNION ALL

    SELECT json_build_array(
        'index',
        indexes.schemaname,
        indexes.tablename,
        indexes.indexname,
        indexes.indexdef
    )::text
    FROM pg_indexes AS indexes
    WHERE indexes.schemaname !~ '^pg_'
      AND indexes.schemaname <> 'information_schema'

    UNION ALL

    SELECT json_build_array(
        'trigger',
        namespace.nspname,
        relation.relname,
        trg.tgname,
        trg.tgenabled,
        pg_get_triggerdef(trg.oid, true)
    )::text
    FROM pg_trigger AS trg
    JOIN pg_class AS relation
        ON relation.oid = trg.tgrelid
    JOIN pg_namespace AS namespace
        ON namespace.oid = relation.relnamespace
    WHERE NOT trg.tgisinternal
      AND namespace.nspname !~ '^pg_'
      AND namespace.nspname <> 'information_schema'

    UNION ALL

    SELECT json_build_array(
        'function',
        namespace.nspname,
        routine.proname,
        pg_get_function_identity_arguments(routine.oid),
        language.lanname,
        routine.prosecdef,
        COALESCE(routine.proconfig::text, ''),
        md5(pg_get_functiondef(routine.oid))
    )::text
    FROM pg_proc AS routine
    JOIN pg_namespace AS namespace
        ON namespace.oid = routine.pronamespace
    JOIN pg_language AS language
        ON language.oid = routine.prolang
    WHERE namespace.nspname !~ '^pg_'
      AND namespace.nspname <> 'information_schema'

    UNION ALL

    SELECT json_build_array(
        'sequence',
        seq.schemaname,
        seq.sequencename,
        seq.data_type::text,
        seq.start_value,
        seq.min_value,
        seq.max_value,
        seq.increment_by,
        seq.cycle,
        seq.cache_size,
        seq.last_value
    )::text
    FROM pg_sequences AS seq
    WHERE seq.schemaname !~ '^pg_'
      AND seq.schemaname <> 'information_schema'
)
SELECT object_text
FROM manifest
ORDER BY object_text;
