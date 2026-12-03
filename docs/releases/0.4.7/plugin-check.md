# Plugin Check | 0.4.7 Public Beta

Installed release archive: **0 errors, 373 warnings**. Counts below are aggregated from the accepted ZIP's Plugin Check run, not a new audit. Static findings require review in context; this report does not classify them as harmless or as confirmed vulnerabilities.

| Finding | Warnings |
| --- | ---: |
| `WordPress.DB.DirectDatabaseQuery.NoCaching` | 99 |
| `WordPress.DB.DirectDatabaseQuery.DirectQuery` | 99 |
| `WordPress.DB.PreparedSQL.InterpolatedNotPrepared` | 88 |
| `PluginCheck.Security.DirectDB.UnescapedDBParameter` | 45 |
| `WordPress.Security.NonceVerification.Recommended` | 9 |
| `WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber` | 8 |
| `WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound` | 7 |
| `WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare` | 5 |
| `WordPress.Security.ValidatedSanitizedInput.MissingUnslash` | 4 |
| `WordPress.Security.ValidatedSanitizedInput.InputNotSanitized` | 4 |
| `WordPress.Security.NonceVerification.Missing` | 2 |
| `WordPress.DB.DirectDatabaseQuery.SchemaChange` | 2 |
| `WordPress.DB.SlowDBQuery.slow_db_query_meta_key` | 1 |
