<?php
use Illuminate\Database\Capsule\Manager;
use Model\Department;
use Model\Employee;

return static function (): void {
    Manager::connection()->transaction(static function (): void {
        $departments = [
            'teaching' => 'Кафедра технологий',
            'support' => 'Учебная часть',
            'administrative' => 'Хозяйственный отдел',
        ];
        foreach ($departments as $type => $name) {
            $departments[$type] = Department::firstOrCreate(['name' => $name, 'type' => $type]);
        }
        foreach ([
            ['Соколова', 'Мария', 'female', '1988-05-17', 'Преподаватель', 'teaching'],
            ['Петров', 'Илья', 'male', '1993-10-24', 'Методист', 'support'],
            ['Смирнова', 'Анна', 'female', '1985-02-13', 'Руководитель отдела', 'administrative'],
        ] as [$last, $first, $gender, $date, $position, $type]) {
            $employee = Employee::firstOrCreate(['last_name' => $last, 'first_name' => $first, 'birth_date' => $date], [
                'gender' => $gender, 'address' => 'Демонстрационный адрес',
                'position' => $position, 'department_id' => $departments[$type]->id,
            ]);
            \Service\PersonnelHistory::record($employee);
        }
    });
};
