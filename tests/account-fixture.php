<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Sunrice\Account\Auth\Actions\CreateProvenAccount;
use Sunrice\Account\Auth\Users;

[$script, $root, $action, $email] = $argv;
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('local', 'testing') || config('mail.default') !== 'log' || ! str_ends_with($email, '@example.test')) {
    throw new RuntimeException('Use a disposable local app with the log mailer and a synthetic address.');
}

match ($action) {
    'passwordless' => app(CreateProvenAccount::class)->handle($email, 'Pembeli Sela', 'id'),
    'assert-unknown' => Users::findByEmail($email) === null ?: throw new RuntimeException('An unknown address became a user.'),
    default => throw new InvalidArgumentException('Unknown test action.'),
};
