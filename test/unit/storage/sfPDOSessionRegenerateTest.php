<?php

require_once __DIR__.'/../../bootstrap/unit.php';

ob_start();
$t = new lime_test(3);

if (!extension_loaded('pdo_sqlite')) {
    $t->skip('SQLite needed to run these tests', 3);

    return;
}

ini_set('session.use_strict_mode', 1);
ini_set('session.use_cookies', 0);
$database = new sfPDODatabase(['dsn' => 'sqlite::memory:']);
$database->getConnection()->exec('CREATE TABLE session (sess_id, sess_data, sess_time)');
$options = ['db_table' => 'session', 'database' => $database, 'auto_shutdown' => false];
$storage = new sfPDOSessionStorage($options);
$oldId = session_id();
$storage->write('key', 'value');
$storage->regenerate(true);
$newId = session_id();
$t->isnt($newId, $oldId, '->regenerate(true) issues a new ID');
$t->ok(!$storage->sessionValidateId($oldId), '->regenerate(true) leaves the old ID invalid');
$storage->shutdown();

$storage = new sfPDOSessionStorage(['session_id' => $newId] + $options);
$t->is($storage->read('key'), 'value', 'The new ID restores the original session data');
$storage->shutdown();
