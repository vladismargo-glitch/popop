<?php
namespace Controller;

use Model\Department;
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

    public function store(Request $request): View|string
    {
        $validator = new Validator($request->all(), [
            'name' => ['required', 'length:1,120'],
            'type' => ['choice:' . implode(',', array_keys(Department::TYPES))],
        ]);
        if ($validator->fails()) {
            http_response_code(422);
            return new View('department.create', ['message' => $validator->message()]);
        }

        Department::create(['name' => $request->get('name'), 'type' => $request->get('type')]);
        app()->route->redirect('/departments');
        return '';
    }

    public function destroy(Request $request): void
    {
        $department = Department::find($request->get('id'));
        if ($department) {
            \Illuminate\Database\Capsule\Manager::connection()->transaction(static function () use ($department): void {
                $department->employees()->lockForUpdate()->chunkById(100, static function ($employees): void {
                    foreach ($employees as $employee) {
                        $employee->update(['department_id' => null]);
                        \Service\PersonnelHistory::record($employee);
                    }
                });
                $department->delete();
            });
        }
        app()->route->redirect('/departments');
    }
}
