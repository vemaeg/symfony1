<?php

/*
 * This file is part of the symfony package.
 * (c) 2004-2006 Fabien Potencier <fabien.potencier@symfony-project.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

require_once __DIR__.'/../../bootstrap/unit.php';

ob_start();
$plan = 18;
$t = new lime_test($plan);

if (!extension_loaded('SQLite') && !extension_loaded('pdo_SQLite')) {
    $t->skip('SQLite needed to run these tests', $plan);

    return;
}

// initialize the storage
$database = new sfPDODatabase(['dsn' => 'sqlite::memory:']);
$connection = $database->getConnection();
$connection->exec('CREATE TABLE session (sess_id, sess_data, sess_time)');

ini_set('session.use_cookies', 0);
ini_set('session.use_strict_mode', 1);
ini_set('session.lazy_write', 1);

$options = ['db_table' => 'session', 'database' => $database, 'auto_shutdown' => false];
$storage = new sfPDOSessionStorage(['session_id' => 'unknown'] + $options);
$session_id = session_id();
$t->ok('' !== $session_id && 'unknown' !== $session_id, 'Strict mode replaces an unknown session ID');
$t->is($connection->query("SELECT COUNT(*) FROM session WHERE sess_id = 'unknown'")->fetchColumn(), 0, 'Validating an unknown ID does not create a record');
$storage->shutdown();

$connection->exec('UPDATE session SET sess_time = 0');
$storage = new sfPDOSessionStorage(['session_id' => $session_id] + $options);
$t->is(session_id(), $session_id, 'Strict mode accepts an existing session with empty data');
$storage->shutdown();
$t->ok($connection->query('SELECT sess_time FROM session')->fetchColumn() > 0, 'Closing an unchanged session refreshes its timestamp');

$storage = new sfPDOSessionStorage(['session_id' => $session_id] + $options);
$t->ok($storage instanceof sfStorage, 'sfPDOSessionStorage is an instance of sfStorage');
$t->ok($storage instanceof sfDatabaseSessionStorage, 'sfPDOSessionStorage is an instance of sfDatabaseSessionStorage');

// regenerate()
$oldSessionData = 'foo:bar';
$storage->sessionWrite($session_id, $oldSessionData);
$storage->regenerate(false);

$newSessionData = 'foo:bar:baz';
$storage->sessionWrite(session_id(), $newSessionData);
$t->isnt(session_id(), $session_id, 'regenerate() regenerated the session with a different session id');

// checking if the old session record still exists
$result = $connection->query(sprintf('SELECT sess_id, sess_data FROM session WHERE sess_id = "%s"', $session_id));
$data = $result->fetchAll();
$t->is(count($data), 1, 'regenerate() has kept destroyed old session');

// checking if the new session record has been created
$result = $connection->query(sprintf('SELECT sess_id, sess_data FROM session WHERE sess_id = "%s"', session_id()));
$data = $result->fetchAll();
$t->is(count($data), 1, 'regenerate() has created a new session record');
$t->is($data[0]['sess_data'], $newSessionData, 'regenerate() has created a new record with correct data');

$session_id = session_id();

// sessionRead()
try {
    $retrieved_data = $storage->sessionRead($session_id);
    $t->pass('sessionRead() does not throw an exception');
} catch (Exception $e) {
    $t->fail('sessionRead() does not throw an exception');
}
$t->is($retrieved_data, $newSessionData, 'sessionRead() reads session data');

// sessionWrite()
$otherSessionData = 'foo:foo:foo';

try {
    $write = $storage->sessionWrite($session_id, $otherSessionData);
    $t->pass('sessionWrite() does not throw an exception');
} catch (Exception $e) {
    $t->fail('sessionWrite() does not throw an exception');
}

$t->ok($write, 'sessionWrite() returns true');
$t->is($storage->sessionRead($session_id), $otherSessionData, 'sessionWrite() wrote session data');

// sessionGC()
try {
    $storage->sessionGC(0);
    $t->pass('sessionGC() does not throw an exception');
} catch (Exception $e) {
    $t->fail('sessionGC() does not throw an exception');
}

// destroy the session
try {
    $storage->sessionDestroy($session_id);
    $t->pass('sessionDestroy() does not throw an exception');
} catch (Exception $e) {
    $t->fail('sessionClose() does not throw an exception');
}
$result = $connection->query(sprintf('SELECT sess_id, sess_data FROM session WHERE sess_id = "%s"', $session_id));
$data = $result->fetchAll();
$t->is(count($data), 0, 'session is removed from the database');

// shutdown the storage
$storage->shutdown();
