<?php
namespace Controller;

use DateTimeImmutable;
use Illuminate\Database\Capsule\Manager;
use Model\Department;
use Model\Employee;
use Model\EmployeePhoto;
use Model\EmployeeStatus;
use Popop\Statistics\AgeStatistics;
use Service\CsvExport;
use Service\EmployeeDirectory;
use Service\PersonnelHistory;
use Src\HttpException;
use Src\Request;
use Src\Validator\Validator;
use Src\View;

final class EmployeeController
{
    public function index(Request $request): View
    {
        $directory = new EmployeeDirectory();
        $query = $directory->query($request);
        $employees = $query->withExists('photo')->get();

        $grouped = $request->get('group') === 'department';
        $groups = [['title' => '', 'employees' => $employees]];
        if ($grouped) {
            $groups = [];
            foreach ($employees->groupBy('department_id') as $group) {
                $groups[] = [
                    'title' => $group->first()->department?->name ?? 'Без подразделения',
                    'employees' => $group,
                ];
            }
        }

        return new View('employee.index', [
            'groups' => $groups,
            'departments' => $this->departments(),
            'search' => $request->get('q') ?? $request->get('search') ?? '',
            'departmentId' => $request->get('department_id'),
            'type' => $request->get('type'),
            'grouped' => $grouped,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Employee());
    }

    public function store(Request $request): ?View
    {
        return $this->save(new Employee(), $request);
    }

    public function edit(Request $request): View
    {
        return $this->form($this->employee($request));
    }

    public function update(Request $request): ?View
    {
        return $this->save($this->employee($request), $request);
    }

    public function transferForm(Request $request): View
    {
        $employee = $this->employee($request);
        $this->checkTransfer($employee);
        return new View('employee.transfer', [
            'employee' => $employee, 'departments' => $this->departments(),
        ]);
    }

    public function transfer(Request $request): ?View
    {
        $employee = $this->employee($request);
        $validator = new Validator($request->all(), ['department_id' => ['required', 'department']]);
        if ($validator->fails()) {
            http_response_code(422);
            return new View('employee.transfer', [
                'employee' => $employee, 'departments' => $this->departments(), 'message' => $validator->message(),
            ]);
        }
        $departmentId = (int) $request->get('department_id');
        Manager::connection()->transaction(function () use ($employee, $departmentId): void {
            $locked = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $this->checkTransfer($locked);
            if ((int) $locked->department_id === $departmentId) {
                throw new HttpException('Сотрудник уже находится в этом подразделении', 422);
            }
            $locked->update(['department_id' => $departmentId]);
            PersonnelHistory::record($locked);
        }, 3);
        app()->route->redirect('/employees');
        return null;
    }

    public function history(Request $request): View
    {
        $employee = $this->employee($request);
        return new View('employee.history', ['employee' => $employee] + PersonnelHistory::forEmployee($employee));
    }

    public function averageAge(): View
    {
        $statistics = new AgeStatistics();
        $today = new DateTimeImmutable('today');
        $employees = (new EmployeeDirectory())->query(new Request([]))->get()
            ->where('current_status', '!=', 'Уволен');
        $all = $statistics->summarize($employees->pluck('birth_date')->all(), $today);
        $departments = $this->departments();
        $groups = [];
        foreach ($departments as $department) {
            $birthDates = $employees->where('department_id', $department->id)->pluck('birth_date')->all();
            $summary = $statistics->summarize($birthDates, $today);
            $groups[] = [
                'name' => $department->name,
                'count' => $summary['count'],
                'average' => $summary['average'],
            ];
        }
        $unassigned = $employees->whereNull('department_id');
        if ($unassigned->isNotEmpty()) {
            $summary = $statistics->summarize($unassigned->pluck('birth_date')->all(), $today);
            $groups[] = ['name' => 'Без подразделения', 'count' => $summary['count'], 'average' => $summary['average']];
        }

        return new View('employee.average', [
            'averageAge' => $all['average'],
            'totalEmployees' => $all['count'],
            'ageByDepartment' => $groups,
        ]);
    }

    public function photo(Request $request): void
    {
        $photo = $this->employee($request)->photo;
        if ($photo === null || !in_array($photo->mime, ['image/png', 'image/jpeg'], true)) {
            throw new HttpException('Фото не найдено', 404);
        }
        header('Content-Type: ' . $photo->mime);
        header('Content-Disposition: inline');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo base64_decode($photo->content, true);
    }

    public function destroy(Request $request): void
    {
        $this->employee($request)->delete();
        app()->route->redirect('/employees');
    }

    public function export(): void
    {
        $rows = (new EmployeeDirectory())->query(new Request([]))->reorder()->lazyById()->map(static fn (Employee $employee): array => [
            $employee->last_name, $employee->first_name, $employee->patronymic,
            $employee->gender === 'male' ? 'Мужской' : 'Женский', $employee->birth_date, $employee->address,
            $employee->position, $employee->department?->name, $employee->current_status ?? 'Работает',
        ]);
        CsvExport::send('employees_' . date('Y-m-d'), [
            'Фамилия', 'Имя', 'Отчество', 'Пол', 'Дата рождения', 'Адрес', 'Должность', 'Подразделение', 'Статус',
        ], $rows);
    }

    private function form(Employee $employee, ?string $message = null, ?int $statusId = null): View
    {
        return new View('employee.form', [
            'employee' => $employee,
            'message' => $message,
            'departments' => $this->departments(),
            'statuses' => EmployeeStatus::orderBy('id')->get(),
            'statusId' => $statusId ?? PersonnelHistory::currentStatus($employee),
        ]);
    }

    private function departments()
    {
        return Department::orderBy('name')->get();
    }

    private function employee(Request $request): Employee
    {
        $id = filter_var($request->get('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return Employee::find($id ?: null) ?? throw new HttpException('Сотрудник не найден', 404);
    }

    private function checkTransfer(Employee $employee): void
    {
        $status = EmployeeStatus::find(PersonnelHistory::currentStatus($employee));
        if ($status?->status_name === 'Уволен') {
            throw new HttpException('Уволенного сотрудника нельзя перевести', 422);
        }
    }

    private function save(Employee $employee, Request $request): ?View
    {
        $fields = array_intersect_key($request->all(), array_flip($employee->getFillable()));
        $file = $request->files()['photo'] ?? null;
        $validator = new Validator($fields + ['photo' => $file], [
            'last_name' => ['required', 'length:1,80'], 'first_name' => ['required', 'length:1,80'],
            'patronymic' => ['length:1,80'], 'gender' => ['choice:male,female'],
            'birth_date' => ['date', 'age'], 'address' => ['required', 'length:1,255'],
            'position' => ['required', 'length:1,120'], 'department_id' => ['department'], 'photo' => ['photo'],
        ]);
        $submittedStatus = $employee->exists ? $request->get('status_id') : null;
        $statusId = $submittedStatus === null ? null : filter_var($submittedStatus, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($statusId === false || ($statusId !== null && !EmployeeStatus::whereKey($statusId)->exists())) {
            http_response_code(422);
            $employee->fill(array_filter($fields, 'is_string'));
            return $this->form($employee, 'Выберите статус из списка.');
        }
        if ($validator->fails()) {
            http_response_code(422);
            $employee->fill(array_filter($fields, 'is_string'));
            return $this->form($employee, $validator->message(), $statusId);
        }

        $fields['department_id'] = empty($fields['department_id']) ? null : (int) $fields['department_id'];
        Manager::connection()->transaction(static function () use ($employee, $fields, $file, $statusId): void {
            $employee = $employee->exists ? Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail() : new Employee();
            $employee->fill($fields)->save();
            PersonnelHistory::record($employee, $statusId);
            if (($file['error'] ?? null) === UPLOAD_ERR_OK) {
                $content = file_get_contents($file['tmp_name']);
                if ($content === false) {
                    throw new HttpException('Не удалось прочитать фотографию', 422);
                }
                $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);
                EmployeePhoto::upsert([[
                    'employee_id' => $employee->id, 'mime' => $mime, 'content' => base64_encode($content),
                ]], ['employee_id'], ['mime', 'content']);
            }
        }, 3);
        app()->route->redirect('/employees');
        return null;
    }
}
