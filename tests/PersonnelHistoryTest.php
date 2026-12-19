<?php
declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use Controller\EmployeeController;
use Model\Department;
use Model\Employee;
use Model\EmployeeStatus;
use PHPUnit\Framework\TestCase;
use Service\PersonnelHistory;
use Src\HttpException;
use Src\Request;

final class PersonnelHistoryTest extends TestCase
{
    protected function setUp(): void
    {
        Manager::connection()->disconnect();
        (require dirname(__DIR__) . '/database/schema.php')(Manager::schema());
        (require dirname(__DIR__) . '/database/demo.php')();
    }

    public function testTransfersAndStatusChangesAreRecordedWithoutDuplicates(): void
    {
        $employee = Employee::firstOrFail();
        $newStatus = (int) EmployeeStatus::where('status_name', 'В отпуске')->value('id');

        $employee->update(['position' => 'Старший преподаватель', 'department_id' => 2]);
        PersonnelHistory::record($employee, $newStatus);
        PersonnelHistory::record($employee, $newStatus);

        ['positions' => $positions, 'statuses' => $statuses] = PersonnelHistory::forEmployee($employee);
        self::assertCount(2, $positions);
        self::assertSame('Старший преподаватель', $positions[0]->position);
        self::assertSame('Учебная часть', $positions[0]->department_name);
        self::assertNull($positions[0]->end_date);
        self::assertSame($positions[0]->start_date, $positions[1]->end_date);
        self::assertSame(['В отпуске', 'Работает'], $statuses->pluck('status_name')->all());
    }

    public function testDismissedEmployeeCannotBeTransferred(): void
    {
        $employee = Employee::firstOrFail();
        $department = Department::where('id', '!=', $employee->department_id)->firstOrFail();
        $dismissed = (int) EmployeeStatus::where('status_name', 'Уволен')->value('id');
        PersonnelHistory::record($employee, $dismissed);

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);
        (new EmployeeController())->transfer(new Request([
            'id' => $employee->id, 'department_id' => (string) $department->id,
        ], 'POST'));
    }
}
