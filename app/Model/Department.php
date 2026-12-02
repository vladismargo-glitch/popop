<?php
namespace Model;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    public const TYPES = [
        'teaching' => 'Профессорско-преподавательский состав',
        'support' => 'Учебно-вспомогательный состав',
        'administrative' => 'Административно-хозяйственный состав',
    ];

    public $timestamps = false;
    protected $fillable = ['name', 'type'];

    public function employees()
    {
        return $this->hasMany(Employee::class);
    }
}
