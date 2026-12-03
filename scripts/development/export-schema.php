<?php
// Run only against a configured development database; produces documentation without modifying data.
$database = getenv('DB_DATABASE') ?: '';
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$user = getenv('DB_USERNAME') ?: '';
$password = getenv('DB_PASSWORD') ?: '';
if (!$database) throw new RuntimeException('DB_DATABASE is required');
$pdo = new PDO("mysql:host={$host};port={$port};dbname=information_schema;charset=utf8mb4", $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$query = function (string $sql) use ($pdo, $database): array { $statement = $pdo->prepare($sql); $statement->execute([$database]); return $statement->fetchAll(PDO::FETCH_ASSOC); };
$tables = $query('SELECT TABLE_NAME, TABLE_COMMENT FROM TABLES WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME');
$columns = $query('SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA FROM COLUMNS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, ORDINAL_POSITION');
$foreign = $query("SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME, CONSTRAINT_NAME FROM KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, CONSTRAINT_NAME");
$indexes = $query('SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME FROM STATISTICS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX');
$dir = __DIR__.'/../../docs/database';
if (!is_dir($dir)) mkdir($dir, 0775, true);
$dictionary = ['# Data dictionary', '', 'Generated from the isolated development MySQL-compatible schema. Migration files are authoritative.', ''];
foreach ($tables as $table) {
    $name = $table['TABLE_NAME'];
    $dictionary[] = "## {$name}";
    $dictionary[] = '';
    $dictionary[] = '| Column | Type | Nullable | Default | Key | Extra |';
    $dictionary[] = '|---|---|---|---|---|---|';
    foreach ($columns as $column) if ($column['TABLE_NAME'] === $name) $dictionary[] = '| '.implode(' | ', array_map(fn ($value) => str_replace('|', '\\|', (string) ($value ?? '')), array_values(array_diff_key($column, ['TABLE_NAME' => true])))).' |';
    $dictionary[] = '';
}
file_put_contents($dir.'/DATA_DICTIONARY.md', implode("\n", $dictionary)."\n");
$schema = ['# Database schema', '', 'Actual tables: '.count($tables).'. MySQL-compatible development instance. InnoDB and utf8mb4 are configured in Laravel.', '', '## Foreign keys', '', '| Table | Column | References | Constraint |', '|---|---|---|---|'];
foreach ($foreign as $row) $schema[] = "| {$row['TABLE_NAME']} | {$row['COLUMN_NAME']} | {$row['REFERENCED_TABLE_NAME']}.{$row['REFERENCED_COLUMN_NAME']} | {$row['CONSTRAINT_NAME']} |";
file_put_contents($dir.'/DATABASE_SCHEMA.md', implode("\n", $schema)."\n");
$indexDoc = ['# Indexing strategy', '', 'Composite indexes target year and organization archives, publication and deadline lists, crawl retry queues, source fingerprints, notification delivery, and trending retrieval. Verify with EXPLAIN on realistic volumes; small fixtures cannot predict production performance.', '', '| Table | Index | Unique | Columns |', '|---|---|---|---|'];
$groups = [];
foreach ($indexes as $row) $groups[$row['TABLE_NAME'].'|'.$row['INDEX_NAME']]['rows'][] = $row;
foreach ($groups as $key => $group) { [$table, $index] = explode('|', $key); $rows = $group['rows']; $indexDoc[] = "| {$table} | {$index} | ".($rows[0]['NON_UNIQUE'] ? 'No' : 'Yes').' | '.implode(', ', array_column($rows, 'COLUMN_NAME')).' |'; }
file_put_contents($dir.'/INDEXING_STRATEGY.md', implode("\n", $indexDoc)."\n");
echo 'Exported '.count($tables)." tables, ".count($columns)." columns, ".count($foreign)." foreign keys.\n";
