<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrandRequest extends Model
{
    protected $fillable = [
        'seller_id',
        'brand_name',
        'category_id',
        'logo',
        'description',
        'status',
        'admin_notes',
        'approved_brand_id',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function approvedBrand()
    {
        return $this->belongsTo(Brand::class, 'approved_brand_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }
}
