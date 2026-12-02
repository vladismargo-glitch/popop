<?php
declare(strict_types=1);

use Illuminate\Database\Capsule\Manager;
use Model\Employee;
use PHPUnit\Framework\TestCase;
use Service\EmployeeDirectory;
use Src\HttpException;
use Src\Request;

final class EmployeeDirectoryTest extends TestCase
{
    protected function setUp(): void
    {
        Manager::connection()->disconnect();
        (require dirname(__DIR__) . '/database/schema.php')(Manager::schema());
        (require dirname(__DIR__) . '/database/demo.php')();
    }

    public function testSearchAndPersonnelFilterCompose(): void
    {
        $directory = new EmployeeDirectory();
        $query = $directory->query(new Request(['q' => 'соКОЛова МАРИЯ', 'type' => 'teaching']));
        self::assertSame(['Соколова'], $query->get()->pluck('last_name')->all());
        self::assertSame(0, $directory->query(new Request(['q' => 'Соколова', 'type' => 'support']))->count());
    }

    public function testDepartmentFilterSelectsOnlyAssignedEmployees(): void
    {
        $employee = Employee::where('last_name', 'Соколова')->firstOrFail();
        $results = (new EmployeeDirectory())->query(new Request(['department_id' => (string) $employee->department_id]));
        self::assertSame([$employee->id], $results->pluck('id')->all());
    }

    public function testInvalidDepartmentParameterIsRejected(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(400);
        (new EmployeeDirectory())->query(new Request(['department_id' => 'broken']));
    }
}
