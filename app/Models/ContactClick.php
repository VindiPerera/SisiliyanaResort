<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactClick extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['kind', 'page', 'service'];
}
