<?php

namespace Modules\Center\Models;

use App\Models\Traits\HasTableColumns;
use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    use HasTableColumns;

    protected $fillable = ['name', 'iso2', 'iso3', 'phonecode', 'currency'];

    public function states()
    {
        return $this->hasMany(State::class);
    }
}
