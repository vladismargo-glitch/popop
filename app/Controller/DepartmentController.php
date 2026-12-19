<?php
namespace Controller;

use Illuminate\Database\Capsule\Manager;
use Model\Department;
use Service\PersonnelHistory;
use Src\HttpException;
use Src\Request;
use Src\View;
use Src\Validator\Validator;

final class DepartmentController
{
    public function index(): View
    {
        return new View('department.index', ['departments' => Department::withCount('employees')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return new View('department.create');
    }

    public function store(Request $request): ?View
    {
        $data = [
            'name' => $request->get('name'),
            'type' => $request->get('type'),
        ];

        $validator = new Validator($data, [
            'name' => ['required', 'length:1,120'],
            'type' => ['choice:' . implode(',', array_keys(Department::TYPES))],
        ]);
        if ($validator->fails()) {
            http_response_code(422);
            return new View('department.create', ['message' => $validator->message()]);
        }

        Department::create($data);
        app()->route->redirect('/departments');
        return null;
    }

    public function destroy(Request $request): void
    {
        $id = filter_var($request->get('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $department = Department::find($id ?: null);
        if (!$department) {
            throw new HttpException('Подразделение не найдено', 404);
        }
        Manager::connection()->transaction(static function () use ($department): void {
            foreach ($department->employees()->lockForUpdate()->lazyById(100) as $employee) {
                $employee->update(['department_id' => null]);
                PersonnelHistory::record($employee);
            }
            $department->delete();
        });
        app()->route->redirect('/departments');
    }
}
