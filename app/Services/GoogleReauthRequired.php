<?php

namespace App\Services;

use RuntimeException;

/** Google rejected a stored refresh token: it expired or was revoked. */
final class GoogleReauthRequired extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Google no longer accepts the saved sign-in. It expired or access was removed. Reconnect the account in Settings > Integrations.', 401);
    }
}
