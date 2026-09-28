<?php

/**
 * CLI-only script to create the first Super Admin user.
 * Usage: php bin/create_admin.php "Full Name" email@example.com
 * You will be prompted for a password (not passed as an argv, so it
 * never ends up in shell history or process listings).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('This script can only be run from the command line.');
}

require_once __DIR__ . '/../app/autoload.php';

use App\Models\User;

$name  = $argv[1] ?? null;
$email = $argv[2] ?? null;

if (!$name || !$email) {
    fwrite(STDERR, "Usage: php bin/create_admin.php \"Full Name\" email@example.com\n");
    exit(1);
}

if (User::findByEmail(strtolower($email))) {
    fwrite(STDERR, "A user with that email already exists.\n");
    exit(1);
}

fwrite(STDOUT, "Enter password for {$email}: ");
system('stty -echo');
$password = trim(fgets(STDIN));
system('stty echo');
fwrite(STDOUT, "\n");

if (strlen($password) < 10) {
    fwrite(STDERR, "Password must be at least 10 characters.\n");
    exit(1);
}

$id = User::create($name, strtolower($email), $password, 'super_admin');
fwrite(STDOUT, "Super admin created (id={$id}).\n");
