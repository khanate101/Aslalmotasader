<?php
declare(strict_types=1);
// Dedicated offers page uses the same secure availability and pricing logic as the trips listing.
$_GET['offers'] = '1';
require __DIR__ . '/trips.php';
