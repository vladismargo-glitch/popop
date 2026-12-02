<?php
namespace Service;

use Illuminate\Database\Capsule\Manager;
use Model\Employee;
use Model\EmployeeStatus;

final class PersonnelHistory
{
    public static function record(Employee $employee, ?int $statusId = null): void
    {
        $db = Manager::connection();
        $date = date('Y-m-d H:i:s');
        $positions = $db->table('position_histories')->where('employee_id', $employee->id);
        $current = (clone $positions)->whereNull('end_date')->orderByDesc('id')->first();
        if ($current === null || (string) $current->department_id !== (string) $employee->department_id
            || $current->position !== $employee->position) {
            (clone $positions)->whereNull('end_date')->update(['end_date' => $date]);
            $db->table('position_histories')->insert([
                'employee_id' => $employee->id,
                'department_id' => $employee->department_id,
                'department_name' => $employee->department()->value('name'),
                'position' => $employee->position,
                'start_date' => $date,
                'end_date' => null,
            ]);
        }

        $statuses = $db->table('employee_status_links')->where('employee_id', $employee->id);
        $previousId = (clone $statuses)->orderByDesc('id')->value('status_id');
        $statusId ??= $previousId === null
            ? (int) EmployeeStatus::where('status_name', EmployeeStatus::OPTIONS[0])->value('id') : (int) $previousId;
        if ($statusId !== (int) $previousId) {
            $db->table('employee_status_links')->insert([
                'employee_id' => $employee->id,
                'status_id' => $statusId,
                'set_date' => $date,
            ]);
        }
    }

    public static function currentStatus(Employee $employee): ?int
    {
        if (!$employee->exists) {
            return null;
        }
        $statusId = Manager::table('employee_status_links')->where('employee_id', $employee->id)
            ->orderByDesc('id')->value('status_id');
        return $statusId === null ? null : (int) $statusId;
    }

    public static function forEmployee(Employee $employee): array
    {
        return [
            'positions' => Manager::table('position_histories')->where('employee_id', $employee->id)
                ->orderByDesc('id')->get(),
            'statuses' => Manager::table('employee_status_links as link')->where('link.employee_id', $employee->id)
                ->join('employee_statuses as status', 'status.id', '=', 'link.status_id')
                ->orderByDesc('link.id')->get(['status.status_name', 'link.set_date']),
        ];
    }
}
