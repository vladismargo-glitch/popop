<?php
namespace Model;

use Illuminate\Database\Eloquent\Model;

final class EmployeeStatus extends Model
{
    public const OPTIONS = ['Работает', 'В отпуске', 'Уволен'];

    public $timestamps = false;
    protected $fillable = ['status_name'];
}
