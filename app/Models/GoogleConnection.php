<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A Google account linked from Settings > Integrations for one report source
 * (gsc or ads). The refresh token is encrypted with APP_KEY.
 */
class GoogleConnection extends Model
{
    protected $fillable = [
        'source', 'google_email', 'refresh_token', 'account_id', 'account_name',
        'login_customer_id', 'reauth_required', 'last_error', 'connected_by',
    ];

    protected $hidden = ['refresh_token'];

    protected function casts(): array
    {
        return [
            'refresh_token' => 'encrypted',
            'reauth_required' => 'boolean',
        ];
    }
}
