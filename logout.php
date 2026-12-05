<?php
declare(strict_types=1);

require __DIR__ . '/config/bootstrap.php';

logout_user();
flash('You have been logged out.', 'ok');
redirect('index.php');
