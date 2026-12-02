<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;


class User extends Authenticatable
{
    use HasFactory, Notifiable;

    
    protected $fillable = ['name', 'email', 'contact', 'password', 'role', 'location', 'yape_qr', 'yape_phone'];


    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_active' => 'boolean', 'verified_at' => 'datetime'];
    }

   
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

   
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

  
    public function receivedOrders(): HasMany
    {
        return $this->hasMany(Order::class, 'producer_id');
    }

    
    public static function normalizeContact(string $contact): string
    {
        $contact = trim($contact);

        return filter_var($contact, FILTER_VALIDATE_EMAIL) ? strtolower($contact) : $contact;
    }

    
    public function homeHash(): string
    {
        return $this->role === 'comprador' ? '#Catalogo' : '#Panel';
    }

    
    public function toPublicArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'role' => $this->role, 'contact' => $this->contact, 'location' => $this->location, 'verified' => $this->verified_at !== null, 'yape_qr' => $this->yape_qr, 'yape_phone' => $this->yape_phone];
    }
}
