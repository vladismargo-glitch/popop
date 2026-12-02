<?php
namespace Model;

use Illuminate\Database\Eloquent\Model;

final class EmployeePhoto extends Model
{
    public $timestamps = false;
    protected $fillable = ['employee_id', 'mime', 'content'];
    protected $hidden = ['content'];
}
