<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasFactory, Notifiable;
    
    protected $table = 'orders';

    protected $fillable = [
        'transaction_id', 'name', 'email', 'phone', 'amount', 'currency', 'status', 'address',
    ];
}
