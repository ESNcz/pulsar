<?php

namespace App\Support\Esn;

use RuntimeException;

/**
 * ESN Accounts could not be reached or sent something unusable; the message says what, for admins.
 */
class EsnAccountsUnavailable extends RuntimeException {}
