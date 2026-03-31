<?php
$sql = file_get_contents(__DIR__ . '/sql/schema.sql');
$sql = preg_replace('/^CREATE DATABASE.*?;/im', '', $sql);
$sql = preg_replace('/^USE.*?;/im', '', $sql);
$sql = preg_replace('/^SET FOREIGN_KEY_CHECKS.*?;/im', '', $sql);
$sql = preg_replace('/^DROP TABLE.*?;/im', '', $sql);
$stmts = array_filter(array_map('trim', explode(';', $sql)));
$creates = array_filter($stmts, fn($s) => str_contains(strtoupper($s), 'CREATE TABLE'));
echo count($creates) . " CREATE TABLE statements found\n";
foreach (array_values($creates) as $s) {
    echo "TABLE: " . substr($s, 0, 60) . "\n";
}
