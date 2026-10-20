<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
class User extends Authenticatable {
    protected $fillable = ['email','name','google_sub','avatar'];
    protected $hidden = ['google_sub','remember_token'];
    protected $casts = ['email_verified_at'=>'datetime','xp'=>'integer','total_quizzes'=>'integer','wins'=>'integer','correct_answers'=>'integer','total_answers'=>'integer'];
}
