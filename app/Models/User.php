<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;


class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'role_id',
        'approval_status',
        'is_active',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'name',
        'email',
        'password',
        'phone',
        'phone_verified_at',
        'email_verified_at',
        'parish_id',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'approved_at'       => 'datetime',
            'rejected_at'       => 'datetime',
            'is_active'         => 'boolean',
            'password'          => 'hashed',
        ];
    }
protected static function booted(): void
{
    static::creating(function (User $user) {
        $user->uuid ??= (string) Str::uuid();      // every new user gets a uuid
    });
}

public function getRouteKeyName(): string
{
    return 'uuid';                                  // route('members.show', $user) now builds a uuid URL
}
    /* ---------- relations ---------- */
    public function role()
    {
        return $this->belongsTo(Role::class);
    }
    public function parish()
    {
        return $this->belongsTo(Parish::class);
    }
    public function profile()
    {
        return $this->hasOne(Profile::class)->withDefault();
    }
    public function addresses()
    {
        return $this->hasMany(Address::class);
    }
    public function permanentAddress()
    {
        return $this->hasOne(Address::class)->where('type', 'permanent');
    }
    public function presentAddress()
    {
        return $this->hasOne(Address::class)->where('type', 'present');
    }
    public function socialLinks()
    {
        return $this->hasMany(SocialLink::class);
    }
    public function galleryImages()
    {
        return $this->hasMany(GalleryImage::class);
    }

    protected function foraneName(): Attribute
    {
        return Attribute::get(fn() => $this->parish?->forane?->name);
    }

    protected function dioceseName(): Attribute
    {
        return Attribute::get(fn() => $this->parish?->forane?->diocese?->name);
    }

    protected function riteName(): Attribute
    {
        return Attribute::get(fn() => $this->parish?->forane?->diocese?->rite?->name);
    }

    protected function firstName(): Attribute
    {
        return Attribute::get(fn() => Str::words($this->name, 1, ''));
    }

    public function isAdmin(): bool
    {
        return $this->role?->name === 'admin';
    }
    public function isMember(): bool
    {
        return $this->role?->name === 'member';
    }
    public function isGuest(): bool
    {
        return $this->role?->name === 'guest';
    }
    public function isApprover(): bool
    {
        return $this->role?->name === 'approver';
    }
    public function isApproved(): bool
    {
        return ($this->approval_status ?? 'approved') === 'approved';
    }
    public function isPendingApproval(): bool
    {
        return $this->approval_status === 'pending';
    }
    public function isRejectedApproval(): bool
    {
        return $this->approval_status === 'rejected';
    }
    public function assignedParishes()
    {
        return $this->belongsToMany(Parish::class, 'approver_parish', 'approver_id', 'parish_id')->withTimestamps();
    }
    public function canManageParish(?int $parishId): bool
    {
        if (!$parishId) {
            return false;
        }
        if ($this->isAdmin()) {
            return true;
        }
        if (!$this->isApprover() || !$this->is_active) {
            return false;
        }
        return $this->assignedParishes()->where('parishes.id', $parishId)->exists();
    }
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
    public function rejector()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }
    public function approvalLogs()
    {
        return $this->hasMany(MemberApprovalLog::class, 'user_id')->latest('id');
    }
    public function handledApprovals()
    {
        return $this->hasMany(MemberApprovalLog::class, 'actor_id')->latest('id');
    }
    public function scopeApprovedMembers($q)
    {
        return $q->where('approval_status', 'approved');
    }
    public function scopePendingApproval($q)
    {
        return $q->where('approval_status', 'pending');
    }
    public function scopeRejectedApproval($q)
    {
        return $q->where('approval_status', 'rejected');
    }
    public function scopeApprovers($q)
    {
        return $q->whereHas('role', fn ($r) => $r->where('name', 'approver'));
    }
    public function savedProfiles()
    {
        return $this->belongsToMany(User::class, 'saved_profiles', 'user_id', 'saved_user_id')->withTimestamps();
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'user_id');
    }

    public function sellerOrderItems()
    {
        return $this->hasMany(OrderItem::class, 'seller_id');
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'buyer_id');
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function productReviews()
    {
        return $this->hasMany(ProductReview::class);
    }

public function blockedUsers()
{
    return $this->belongsToMany(User::class, 'blocked_profiles', 'user_id', 'blocked_user_id')->withTimestamps();
}

/** ids blocked by me OR who blocked me */
public function blockedIds(): array
{
    return DB::table('blocked_profiles')->where('user_id', $this->id)->pluck('blocked_user_id')
        ->merge(DB::table('blocked_profiles')->where('blocked_user_id', $this->id)->pluck('user_id'))
        ->map(fn ($i) => (int) $i)->unique()->values()->all();
}

public function hasBlocked(User $u): bool
{
    return DB::table('blocked_profiles')->where('user_id', $this->id)->where('blocked_user_id', $u->id)->exists();
}
/** Share list: saved profiles FIRST, then everyone else A-Z */
public static function shareCandidates(User $me, ?string $q = null, int $limit = 20)
{
    return static::query()
        ->with(['profile.job', 'presentAddress.district'])
        ->whereKeyNot($me->id)
         ->nonAdmin()
        ->whereNotIn('id', $me->blockedIds())
        ->when($q, fn ($x) => $x->where('name', 'like', '%' . $q . '%'))
        ->orderByRaw('EXISTS (SELECT 1 FROM saved_profiles sp WHERE sp.user_id = ? AND sp.saved_user_id = users.id) DESC', [$me->id])
        ->orderBy('name')
        ->limit($limit)
        ->get();
}
public function sharedProfiles()
{
    return $this->hasMany(SharedProfile::class, 'user_id');
}
public function brandRequests()
{
    return $this->hasMany(BrandRequest::class, 'seller_id');
}
    public function scopeNonAdmin($q)
    {
        return $q->whereDoesntHave('role', fn ($r) => $r->where('name', 'admin'));
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\MemberResetPasswordNotification($token));
    }
}