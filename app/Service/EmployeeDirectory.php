<?php
namespace Service;

use Illuminate\Database\Eloquent\Builder;
use Model\Department;
use Model\Employee;
use Src\HttpException;
use Src\Request;

final class EmployeeDirectory
{
    public function query(Request $request): Builder
    {
        $search = $request->get('q') ?? $request->get('search') ?? '';
        $department = $request->get('department_id') ?? '';
        $type = $request->get('type') ?? '';
        if (!is_string($search) || mb_strlen($search) > 120
            || ($department !== '' && !filter_var($department, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]))
            || !is_string($type) || ($type !== '' && !isset(Department::TYPES[$type]))) {
            throw new HttpException('Некорректные параметры списка сотрудников', 400);
        }

        $query = Employee::query()->with('department')->orderBy('last_name')->orderBy('first_name')->orderBy('id');
        $query->addSelect(['current_status' => \Model\EmployeeStatus::query()
            ->select('employee_statuses.status_name')
            ->join('employee_status_links', 'employee_status_links.status_id', '=', 'employee_statuses.id')
            ->whereColumn('employee_status_links.employee_id', 'employees.id')
            ->orderByDesc('employee_status_links.id')->limit(1)]);
        if ($department !== '') {
            $query->where('department_id', (int) $department);
        }
        if ($type !== '') {
            $query->whereHas('department', static fn (Builder $builder) => $builder->where('type', $type));
        }
        if ($search !== '') {
            $sqlite = $query->getConnection()->getDriverName() === 'sqlite';
            if ($sqlite) {
                $query->getConnection()->getPdo()->sqliteCreateFunction(
                    'hr_lower', static fn (?string $value): string => mb_strtolower($value ?? ''), 1
                );
            }
            $lower = $sqlite ? 'hr_lower' : 'LOWER';
            $terms = preg_split('/\s+/u', mb_strtolower(trim($search)), -1, PREG_SPLIT_NO_EMPTY);
            foreach ($terms as $term) {
                $pattern = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
                $query->where(static function (Builder $builder) use ($lower, $pattern): void {
                    foreach (['last_name', 'first_name', 'patronymic', 'position'] as $column) {
                        $builder->orWhereRaw("$lower($column) LIKE ? ESCAPE '!'", [$pattern]);
                    }
                });
            }
        }

        return $query;
    }
}
