<?php

namespace App\Models;

use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Models\Domain;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase;

    /**
     * The database connection name for the model.
     * Always use central connection, even when tenancy is initialized.
     *
     * @var string|null
     */
    protected $connection = 'central';

    /**
     * Indicates if the IDs are auto-incrementing.
     * Since tenant IDs are strings (not auto-incrementing), set this to false.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * The "type" of the primary key ID.
     *
     * @var string
     */
    protected $keyType = 'string';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'company_name',
        'email',
        'phone',
        'alternative_phone',
        'contact_person_name',
        'contact_person_email',
        'contact_person_phone',
        'address',
        'city',
        'state',
        'country',
        'postal_code',
        'tax_id',
        'registration_number',
        'status',
        'subscription_start_date',
        'subscription_end_date',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'subscription_start_date' => 'date',
        'subscription_end_date' => 'date',
        'data' => 'array', // Cast the data JSON column
    ];

    /**
     * Get the custom columns that should be stored in database columns (not in the data JSON column).
     * This method is used by the tenancy package to determine which attributes are actual database columns.
     * 
     * IMPORTANT: 'id' must be included here because it's the primary key and should be stored as a column,
     * not in the data JSON column. The BaseTenant's default includes 'id', so we must include it too.
     * Also include 'created_at' and 'updated_at' as they are actual database columns.
     *
     * @return array
     */
    public static function getCustomColumns(): array
    {
        return [
            'id', // Primary key - must be included!
            'company_name',
            'email',
            'phone',
            'alternative_phone',
            'contact_person_name',
            'contact_person_email',
            'contact_person_phone',
            'address',
            'city',
            'state',
            'country',
            'postal_code',
            'tax_id',
            'registration_number',
            'status',
            'subscription_start_date',
            'subscription_end_date',
            'notes',
            'created_at',
            'updated_at',
        ];
    }


    /**
     * Override the setAttribute method to ensure custom columns are saved to database columns,
     * not the data JSON column.
     * 
     * This ensures that attributes listed in getCustomColumns() are always saved as actual
     * database columns, even if the BaseTenant tries to put them in the data column.
     */
    public function setAttribute($key, $value)
    {
        // If this is a custom column, ensure it's treated as a database column
        // by calling parent but ensuring it doesn't go to the data column
        if (in_array($key, static::getCustomColumns())) {
            // Use parent to handle casting and mutators properly
            parent::setAttribute($key, $value);
            // Ensure it's in attributes array and not in data
            if (isset($this->attributes['data']) && is_array($this->attributes['data'])) {
                // Remove from data array if it somehow got there
                unset($this->attributes['data'][$key]);
            }
            return $this;
        }
        
        // For non-custom columns, use parent behavior (might go to data column)
        return parent::setAttribute($key, $value);
    }

    public function domains()
    {
        return $this->hasMany(Domain::class, 'tenant_id');
    }
}

