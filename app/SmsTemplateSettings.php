<?php

namespace App;

use App\Business;
use App\BusinessLocation;
use Illuminate\Database\Eloquent\Model;

class SmsTemplateSettings extends Model
{
    protected $guarded = ['id'];

    public function business()
    {
        return $this->belongsTo(Business::class);
    }
}
