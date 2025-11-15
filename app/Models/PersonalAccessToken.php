<?php

namespace App\Models;

use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    /**
     * Get the database connection name for the model.
     * Use central connection when there's no tenant context (for super admin).
     */
    public function getConnectionName()
    {
        // If no tenant context, use central database for tokens
        if (!tenant()) {
            return 'central';
        }
        
        // Otherwise, use default connection (tenant database)
        return parent::getConnectionName();
    }
}

