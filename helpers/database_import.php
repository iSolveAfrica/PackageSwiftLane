<?php
/** Data-only SQL import for the superadmin migration page. Schema changes are never run. */

/** Extract exactly one SQL file without trusting paths or expanding an unbounded ZIP. */
function cdp_import_extract_zip($archivePath, $destination, $maxBytes = 2147483648)
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('ZIP upload needs the PHP zip extension on the temp server.');
    }
    $zip = new ZipArchive();
    if ($zip->open($archivePath) !== true) {
        throw new RuntimeException('The ZIP file could not be opened.');
    }
    try {
        if ($zip->numFiles > 100) {
            throw new RuntimeException('The ZIP contains too many entries. Upload one SQL export.');
        }
        $entry = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if (!$stat || !isset($stat['name'])) {
                throw new RuntimeException('The ZIP contains an unreadable entry.');
            }
            $name = $stat['name'];
            if (substr($name, -1) === '/') {
                continue;
            }
            if (!preg_match('/\.sql$/i', $name) || $entry !== null) {
                throw new RuntimeException('A ZIP must contain exactly one .sql file and no other files.');
            }
            if (($stat['size'] ?? 0) > $maxBytes || ($stat['size'] ?? 0) <= 0) {
                throw new RuntimeException('The SQL file inside the ZIP must be under 2 GB.');
            }
            $entry = $name;
        }
        if ($entry === null) {
            throw new RuntimeException('No .sql file was found inside the ZIP.');
        }
        $input = $zip->getStream($entry);
        $output = fopen($destination, 'wb');
        if (!$input || !$output) {
            if ($input) fclose($input);
            if ($output) fclose($output);
            throw new RuntimeException('The SQL file inside the ZIP could not be extracted.');
        }
        $bytes = 0;
        try {
            while (!feof($input)) {
                $chunk = fread($input, 1024 * 1024);
                if ($chunk === false) throw new RuntimeException('Could not read the ZIP contents.');
                if ($chunk === '' && !feof($input)) throw new RuntimeException('The ZIP stream stopped before extraction finished.');
                $bytes += strlen($chunk);
                if ($bytes > $maxBytes) throw new RuntimeException('The extracted SQL exceeds 2 GB.');
                if ($chunk !== '' && fwrite($output, $chunk) !== strlen($chunk)) throw new RuntimeException('Could not write the extracted SQL file.');
            }
        } finally {
            fclose($input);
            fclose($output);
        }
        if ($bytes === 0) throw new RuntimeException('The SQL file inside the ZIP is empty.');
    } finally {
        $zip->close();
    }
}

/** Decompress a gzip SQL export into the private temporary import file. */
function cdp_import_extract_gzip($archivePath, $destination, $maxBytes = 2147483648)
{
    if (!function_exists('gzopen')) {
        throw new RuntimeException('Gzip upload needs the PHP zlib extension on the temp server.');
    }
    $input = @gzopen($archivePath, 'rb');
    $output = fopen($destination, 'wb');
    if (!$input || !$output) {
        if ($input) gzclose($input);
        if ($output) fclose($output);
        throw new RuntimeException('The .sql.gz file could not be opened.');
    }
    $bytes = 0;
    try {
        while (!gzeof($input)) {
            $chunk = gzread($input, 1024 * 1024);
            if ($chunk === false || ($chunk === '' && !gzeof($input))) {
                throw new RuntimeException('Could not decompress the .sql.gz file.');
            }
            $bytes += strlen($chunk);
            if ($bytes > $maxBytes) throw new RuntimeException('The decompressed SQL exceeds 2 GB.');
            if ($chunk !== '' && fwrite($output, $chunk) !== strlen($chunk)) {
                throw new RuntimeException('Could not write the decompressed SQL file.');
            }
        }
    } finally {
        gzclose($input);
        fclose($output);
    }
    if ($bytes === 0) throw new RuntimeException('The .sql.gz file is empty.');
}

function cdp_import_statements($path, $callback)
{
    $handle = fopen($path, 'rb');
    if (!$handle) {
        throw new RuntimeException('Cannot read the uploaded SQL file.');
    }
    $statement = '';
    $quote = '';
    $escaped = false;
    try {
        while (($line = fgets($handle, 1024 * 1024)) !== false) {
            $trim = ltrim($line);
            if (trim($statement) === '' && ($trim === '' || strncmp($trim, '--', 2) === 0 || $trim[0] === '#' || strncmp($trim, '/*', 2) === 0)) {
                $statement = '';
                continue;
            }
            $length = strlen($line);
            for ($i = 0; $i < $length; $i++) {
                $char = $line[$i];
                if ($quote !== '') {
                    $statement .= $char;
                    if ($escaped) {
                        $escaped = false;
                    } elseif ($char === '\\') {
                        $escaped = true;
                    } elseif ($char === $quote) {
                        if ($i + 1 < $length && $line[$i + 1] === $quote) {
                            $statement .= $line[++$i];
                        } else {
                            $quote = '';
                        }
                    }
                } elseif ($char === "'" || $char === '"' || $char === '`') {
                    $quote = $char;
                    $statement .= $char;
                } elseif ($char === ';') {
                    $sql = trim($statement);
                    if ($sql !== '') {
                        $callback($sql);
                    }
                    $statement = '';
                } else {
                    $statement .= $char;
                }
            }
            if (strlen($statement) > 8 * 1024 * 1024) {
                throw new RuntimeException('A SQL statement exceeds the 8 MB safety limit. Export smaller INSERT batches.');
            }
        }
        if ($quote !== '' || trim($statement) !== '') {
            throw new RuntimeException('The SQL file ends with an incomplete statement.');
        }
    } finally {
        fclose($handle);
    }
}

function cdp_import_plan($path, PDO $pdo, $allowFixes = false)
{
    $source = [];
    $sourceTypes = [];
    $sourceCreate = [];
    $inserts = [];
    cdp_import_statements($path, function ($sql) use (&$source, &$sourceTypes, &$sourceCreate, &$inserts) {
        if (preg_match('/^CREATE TABLE(?: IF NOT EXISTS)? `?([a-zA-Z0-9_]+)`?\s*\(/i', $sql, $match)) {
            preg_match_all('/^\s*`([^`]+)`\s+\S+/m', $sql, $columns);
            $source[$match[1]] = $columns[1];
            $sourceCreate[$match[1]] = $sql;
            preg_match_all('/^\s*`([^`]+)`\s+([a-zA-Z]+(?:\([^)]*\))?(?:\s+unsigned)?)/im', $sql, $types, PREG_SET_ORDER);
            foreach ($types as $type) {
                $sourceTypes[$match[1]][$type[1]] = strtolower($type[2]);
            }
        } elseif (preg_match('/^INSERT INTO `?([a-zA-Z0-9_]+)`?\s*(?:\(([^)]*)\))?\s*VALUES\s*\(/is', $sql, $match)) {
            $table = $match[1];
            $cols = isset($match[2]) && trim($match[2]) !== '' ? array_map(function ($col) { return trim($col, " `\t\r\n"); }, explode(',', $match[2])) : null;
            if (isset($inserts[$table]) && $inserts[$table] !== $cols) {
                throw new RuntimeException("Inconsistent INSERT columns for $table.");
            }
            $inserts[$table] = $cols;
        } elseif (preg_match('/^(?:SET|START TRANSACTION|COMMIT|CREATE TABLE|ALTER TABLE|DROP TABLE|LOCK TABLES|UNLOCK TABLES)\b/i', $sql)) {
            // SQL dumps contain schema and session commands. They are inspected only.
        } else {
            throw new RuntimeException('Unsupported SQL command in upload: ' . substr(preg_replace('/\s+/', ' ', $sql), 0, 70));
        }
    });
    if (!$inserts) {
        throw new RuntimeException('No INSERT data found. Upload a SQL export with data.');
    }
    $schema = $pdo->prepare('SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, ORDINAL_POSITION');
    $schema->execute([CDP_DB_NAME]);
    $target = [];
    foreach ($schema->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $target[$row['TABLE_NAME']][$row['COLUMN_NAME']] = $row;
    }
    $issues = [];
    $fixes = [];
    foreach ($inserts as $table => $explicit) {
        if (!isset($target[$table])) {
            // With $allowFixes a table that is only in the dump is created from the dump's own definition,
            // when every part of it passes cdp_import_safe_create(); otherwise the import is refused as before.
            $create = $allowFixes && isset($sourceCreate[$table]) ? cdp_import_safe_create($table, $sourceCreate[$table]) : null;
            if ($create) {
                $fixes[] = ['table' => $table, 'kind' => 'table', 'what' => "create table $table (" . count($source[$table]) . ' columns)', 'sql' => $create];
            } else {
                $issues[] = "$table: table missing on temp" . ($allowFixes ? (isset($sourceCreate[$table]) ? ' (its definition in the dump could not be checked as safe)' : ' (the dump has no CREATE TABLE for it)') : '');
            }
            continue;
        }
        $columns = $explicit ?: (isset($source[$table]) ? $source[$table] : null);
        if (!$columns) {
            $issues[] = "$table: positional INSERT needs a CREATE TABLE definition in the upload";
            continue;
        }
        $missing = array_diff($columns, array_keys($target[$table]));
        if ($missing && $allowFixes) {
            // Columns only in the dump are added (never changed or dropped) from the dump's definition.
            $defs = isset($sourceCreate[$table]) ? cdp_import_column_defs($sourceCreate[$table]) : [];
            foreach ($missing as $k => $col) {
                $def = $defs[$col] ?? null;
                $safe = $def !== null ? cdp_import_safe_column($def, false) : null;
                if ($safe !== null) {
                    $fixes[] = ['table' => $table, 'kind' => 'column', 'what' => "add column $table.$col", 'sql' => 'ALTER TABLE `' . $table . '` ADD COLUMN ' . $safe];
                    unset($missing[$k]);
                }
            }
        }
        if ($missing) {
            $issues[] = "$table: missing target columns " . implode(', ', $missing);
        }
        foreach ($columns as $name) {
            if (isset($sourceTypes[$table][$name], $target[$table][$name]) && !cdp_import_type_fits($sourceTypes[$table][$name], $target[$table][$name]['COLUMN_TYPE'])) {
                $issues[] = "$table.$name: source type " . $sourceTypes[$table][$name] . ' differs from temp type ' . $target[$table][$name]['COLUMN_TYPE'];
            }
        }
        foreach ($target[$table] as $name => $definition) {
            if (!in_array($name, $columns, true) && $definition['IS_NULLABLE'] === 'NO' && $definition['COLUMN_DEFAULT'] === null && strpos($definition['EXTRA'], 'auto_increment') === false) {
                $issues[] = "$table: required target column $name has no source value";
            }
        }
        // A positional INSERT is given the dump's own column list on import (sl_dbApply), so the order only
        // matters where that is not done (backup.php, no fixes).
        if (!$explicit && !$allowFixes && $columns !== array_keys($target[$table])) {
            $issues[] = "$table: positional column order differs; export with explicit INSERT columns";
        }
    }
    return ['tables' => $inserts, 'source' => $source, 'issues' => $issues, 'fixes' => $fixes];
}

/** Column definitions of a CREATE TABLE statement: [column => full definition text], keys left out. */
function cdp_import_column_defs($createSql)
{
    $open = strpos($createSql, '(');
    $close = strrpos($createSql, ')');
    if ($open === false || $close === false || $close <= $open) {
        return [];
    }
    $out = [];
    foreach (cdp_import_split_top(substr($createSql, $open + 1, $close - $open - 1)) as $part) {
        $part = trim($part);
        if (preg_match('/^`?([A-Za-z0-9_]+)`?\s+/', $part, $m) && !preg_match('/^(?:PRIMARY|UNIQUE|KEY|INDEX|CONSTRAINT|FOREIGN|FULLTEXT|SPATIAL|CHECK)\b/i', $part)) {
            $out[$m[1]] = $part;
        }
    }
    return $out;
}

/** Splits on commas that are not inside brackets or quotes. */
function cdp_import_split_top($body)
{
    $parts = [];
    $cur = '';
    $depth = 0;
    $quote = null;
    $n = strlen($body);
    for ($i = 0; $i < $n; $i++) {
        $ch = $body[$i];
        if ($quote !== null) {
            $cur .= $ch;
            if ($ch === '\\' && $i + 1 < $n) {
                $cur .= $body[++$i];
            } elseif ($ch === $quote) {
                $quote = null;
            }
            continue;
        }
        if ($ch === "'" || $ch === '"' || $ch === '`') {
            $quote = $ch;
        } elseif ($ch === '(') {
            $depth++;
        } elseif ($ch === ')') {
            $depth--;
        } elseif ($ch === ',' && $depth === 0) {
            $parts[] = $cur;
            $cur = '';
            continue;
        }
        $cur .= $ch;
    }
    if (trim($cur) !== '') {
        $parts[] = $cur;
    }
    return $parts;
}

/**
 * One column definition from a dump, rebuilt only from parts on an allow-list (name, a plain type, UNSIGNED,
 * CHARACTER SET / COLLATE, NULL / NOT NULL, a literal or CURRENT_TIMESTAMP default, ON UPDATE CURRENT_TIMESTAMP,
 * a quoted COMMENT; for a new table also AUTO_INCREMENT and PRIMARY KEY). Anything else (generated columns,
 * expressions, a second statement) returns null, so nothing but a column definition ever reaches ALTER / CREATE.
 */
function cdp_import_safe_column($def, $newTable)
{
    $str = "'(?:[^'\\\\]|\\\\.|'')*'";
    $type = '(?:(?:tiny|small|medium|big)?int(?:\(\d+\))?|integer|bool(?:ean)?|bit\(\d+\)|(?:decimal|numeric|dec)\(\d+(?:,\s*\d+)?\)|float(?:\(\d+(?:,\s*\d+)?\))?|double(?:\s+precision)?(?:\(\d+,\s*\d+\))?|real'
        . '|(?:var)?char\(\d+\)|(?:var)?binary\(\d+\)|(?:tiny|medium|long)?text|(?:tiny|medium|long)?blob|date|datetime(?:\(\d\))?|timestamp(?:\(\d\))?|time(?:\(\d\))?|year(?:\(4\))?|json'
        . '|(?:enum|set)\(\s*' . $str . '(?:\s*,\s*' . $str . ')*\s*\))';
    $lit = '(?:' . $str . '|[-+]?\d+(?:\.\d+)?|NULL|TRUE|FALSE|b\'[01]*\'|current_timestamp(?:\(\d?\))?|now\(\))';
    $attrs = ['unsigned', 'zerofill', '(?:character\s+set|charset)\s+[a-z0-9_]+', 'collate\s+[a-z0-9_]+', 'not\s+null', 'null',
        'default\s+' . $lit, 'default\s+\(\s*' . $lit . '\s*\)', 'on\s+update\s+current_timestamp(?:\(\d?\))?', 'comment\s+' . $str];
    if ($newTable) {
        $attrs[] = 'auto_increment';
        $attrs[] = 'primary\s+key';
        $attrs[] = 'unique(?:\s+key)?';
    }
    $re = '/^`?([A-Za-z0-9_]+)`?\s+(' . $type . ')((?:\s+(?:' . implode('|', $attrs) . '))*)\s*$/is';
    $def = trim($def);
    if (!preg_match($re, $def, $m)) {
        return null;
    }
    return '`' . $m[1] . '` ' . $m[2] . preg_replace('/\s+/', ' ', $m[3]);
}

/**
 * CREATE TABLE IF NOT EXISTS for a table that only the dump has, rebuilt from cdp_import_safe_column() and plain
 * PRIMARY / UNIQUE / KEY clauses. Foreign keys, full-text and check clauses are left out (data only needs the
 * columns). Returns null when any column or key fails the allow-list.
 */
function cdp_import_safe_create($table, $createSql)
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
        return null;
    }
    $open = strpos($createSql, '(');
    $close = strrpos($createSql, ')');
    if ($open === false || $close === false || $close <= $open) {
        return null;
    }
    $lines = [];
    $cols = 0;
    $idx = '`?[A-Za-z0-9_]+`?(?:\(\d+\))?(?:\s+(?:ASC|DESC))?';
    foreach (cdp_import_split_top(substr($createSql, $open + 1, $close - $open - 1)) as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        if (preg_match('/^(?:CONSTRAINT|FOREIGN|FULLTEXT|SPATIAL|CHECK)\b/i', $part)) {
            continue;
        }
        if (preg_match('/^(PRIMARY\s+KEY|UNIQUE(?:\s+(?:KEY|INDEX))?(?:\s+`?[A-Za-z0-9_]+`?)?|(?:KEY|INDEX)\s+`?[A-Za-z0-9_]+`?)\s*\(\s*(' . $idx . '(?:\s*,\s*' . $idx . ')*)\s*\)(?:\s+USING\s+(?:BTREE|HASH))?$/i', $part, $k)) {
            $lines[] = preg_replace('/\s+/', ' ', $k[1]) . ' (' . preg_replace('/\s+/', ' ', $k[2]) . ')';
            continue;
        }
        $col = cdp_import_safe_column($part, true);
        if ($col === null) {
            return null;
        }
        $lines[] = $col;
        $cols++;
    }
    if (!$cols) {
        return null;
    }
    return 'CREATE TABLE IF NOT EXISTS `' . $table . "` (\n  " . implode(",\n  ", $lines) . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
}

/**
 * Can every value of a source column type be stored in the target column type without loss?
 * Same type, or the target is wider in the same family (varchar(100) into varchar(300) or text, int into
 * bigint, decimal(10,2) into decimal(12,2), date into datetime...). A narrower or different kind of target
 * is a real mismatch and still blocks the import.
 */
function cdp_import_type_fits($source, $target)
{
    $s = cdp_import_normalize_type(trim($source));
    $t = cdp_import_normalize_type(trim($target));
    if ($s === $t) return true;
    $parse = function ($ty) {
        preg_match('/^([a-z]+)(?:\(([^)]*)\))?\s*(unsigned)?/', $ty, $m);
        return [$m[1] ?? $ty, isset($m[2]) ? array_map('trim', explode(',', $m[2])) : [], !empty($m[3])];
    };
    [$sb, $sa, $su] = $parse($s);
    [$tb, $ta, $tu] = $parse($t);
    $ints = ['tinyint' => 1, 'smallint' => 2, 'mediumint' => 3, 'int' => 4, 'integer' => 4, 'bigint' => 5];
    if (isset($ints[$sb], $ints[$tb])) {
        if ($sb === 'tinyint' && ($sa[0] ?? '') === '1' && $tb !== 'tinyint') return true; // boolean flag
        if ($su === $tu) return $ints[$tb] >= $ints[$sb];
        return !$su && $tu ? false : $ints[$tb] > $ints[$sb];       // unsigned into a strictly wider signed type
    }
    $texts = ['char' => 0, 'varchar' => 0, 'tinytext' => 255, 'text' => 65535, 'mediumtext' => 16777215, 'longtext' => 4294967295];
    if (isset($texts[$sb], $texts[$tb])) {
        $len = function ($b, $a) use ($texts) { return in_array($b, ['char', 'varchar'], true) ? (int) ($a[0] ?? 255) : $texts[$b]; };
        return $len($tb, $ta) >= $len($sb, $sa);
    }
    if ($sb === 'decimal' && $tb === 'decimal') {
        $sp = (int) ($sa[0] ?? 10); $ss = (int) ($sa[1] ?? 0); $tp = (int) ($ta[0] ?? 10); $ts = (int) ($ta[1] ?? 0);
        return $ts >= $ss && ($tp - $ts) >= ($sp - $ss);
    }
    if (isset($ints[$sb]) && $tb === 'decimal') return ((int) ($ta[0] ?? 10) - (int) ($ta[1] ?? 0)) >= [1 => 3, 2 => 5, 3 => 8, 4 => 10, 5 => 20][$ints[$sb]];
    if (in_array($sb, ['float', 'decimal'], true) && $tb === 'double') return true;
    if ($sb === 'date' && in_array($tb, ['datetime', 'timestamp'], true)) return true;
    if (in_array($sb, ['datetime', 'timestamp'], true) && in_array($tb, ['datetime', 'timestamp'], true)) return true;
    if (in_array($sb, ['enum', 'set'], true) && $sb === $tb) return !array_diff($sa, $ta);   // every source option exists here
    if (in_array($sb, ['enum', 'set'], true) && isset($texts[$tb])) return true;
    if (in_array($sb, ['blob', 'tinyblob'], true) && in_array($tb, ['blob', 'mediumblob', 'longblob'], true)) return true;
    return false;
}

function cdp_import_normalize_type($type)
{
    $type = strtolower($type);
    return preg_replace('/^(tinyint|smallint|mediumint|int|bigint)\(\d+\)/', '$1', $type);
}

function cdp_import_apply($path, PDO $pdo)
{
    $plan = cdp_import_plan($path, $pdo);
    if ($plan['issues']) {
        throw new RuntimeException('Schema mismatch: ' . implode('; ', $plan['issues']));
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    foreach ($plan['tables'] as $table => $_) {
        $count = $pdo->query('SELECT 1 FROM `' . $table . '` LIMIT 1')->fetchColumn();
        if ($count !== false) {
            throw new RuntimeException("$table already has data. Import into an empty temp database to avoid duplicate or mixed records.");
        }
    }
    $pdo->beginTransaction();
    try {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        cdp_import_statements($path, function ($sql) use ($pdo, $plan) {
            if (!preg_match('/^INSERT INTO `?([a-zA-Z0-9_]+)`?\s*(?:\(([^)]*)\))?\s*VALUES\s*\(/is', $sql, $match)) {
                return;
            }
            $table = $match[1];
            if (!isset($plan['tables'][$table])) {
                throw new RuntimeException("Unexpected table $table.");
            }
            if (empty($match[2])) {
                $sql = preg_replace('/^(INSERT INTO `?[a-zA-Z0-9_]+`?)\s+VALUES/is', '$1 (' . implode(', ', array_map(function ($col) { return '`' . $col . '`'; }, $plan['source'][$table])) . ') VALUES', $sql, 1);
            }
            $pdo->exec($sql);
        });
        // Re-enable checks before commit; CHECK TABLE and app-level validation can follow.
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        throw $e;
    }
    return count($plan['tables']);
}
