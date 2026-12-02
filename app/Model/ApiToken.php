<?php
namespace Model;

use Illuminate\Database\Eloquent\Model;

final class ApiToken extends Model
{
    public $timestamps = false;
    protected $fillable = ['user_id', 'token_hash', 'expires_at'];
    protected $hidden = ['token_hash'];
    protected $casts = ['expires_at' => 'immutable_datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
