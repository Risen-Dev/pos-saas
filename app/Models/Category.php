<?php

// app/Models/Category.php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'slug',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class)->withTrashed();
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
