<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

return static function (Builder $schema): void {
    if (!$schema->hasTable('users')) {
        $schema->create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('login', 160)->unique();
            $table->string('password');
            $table->string('role', 16)->default('guest');
        });
    }
    if ($schema->getConnection()->getDriverName() === 'mysql') {
        foreach ($schema->getColumns('users') as $column) {
            if ($column['name'] === 'password' && strtolower($column['type']) !== 'varchar(255)') {
                $schema->table('users', static function (Blueprint $table): void {
                    $table->string('password', 255)->change();
                });
            }
        }
        foreach ($schema->getIndexes('users') as $index) {
            if ($index['unique'] && $index['columns'] === ['login']) {
                $loginIsUnique = true;
                break;
            }
        }
        if (!isset($loginIsUnique)) {
            $schema->table('users', static function (Blueprint $table): void {
                $table->unique('login');
            });
        }
    }

    if (!$schema->hasTable('departments')) {
        $schema->create('departments', static function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 32);
        });
    }

    if (!$schema->hasTable('employees')) {
        $schema->create('employees', static function (Blueprint $table): void {
            $table->id();
            $table->string('last_name', 80);
            $table->string('first_name', 80);
            $table->string('patronymic', 80)->nullable();
            $table->string('gender', 12);
            $table->date('birth_date');
            $table->string('address', 255);
            $table->string('position', 120);
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    $reference = static function (Blueprint $table, string $tableName, string $column, bool $nullable = false) use ($schema) {
        // Legacy MySQL tables may use a signed INT. Match the referenced column exactly.
        $type = 'bigint unsigned';
        if ($schema->getConnection()->getDriverName() === 'mysql') {
            foreach ($schema->getColumns($tableName) as $metadata) {
                if ($metadata['name'] === 'id') {
                    $type = strtolower($metadata['type']);
                    break;
                }
            }
        }
        $definition = str_starts_with($type, 'bigint') ? $table->bigInteger($column) : $table->integer($column);
        if (str_contains($type, 'unsigned')) {
            $definition->unsigned();
        }
        $definition->nullable($nullable);
        return $table->foreign($column)->references('id')->on($tableName);
    };

    if (!$schema->hasColumn('users', 'employee_id')) {
        $schema->table('users', static function (Blueprint $table) use ($reference): void {
            $reference($table, 'employees', 'employee_id', true)->nullOnDelete();
            $table->unique('employee_id');
        });
    }

    if (!$schema->hasTable('position_histories')) {
        $schema->create('position_histories', static function (Blueprint $table) use ($reference): void {
            $table->id();
            $reference($table, 'employees', 'employee_id')->cascadeOnDelete();
            $reference($table, 'departments', 'department_id', true)->nullOnDelete();
            $table->string('department_name', 120)->nullable();
            $table->string('position', 120);
            $table->dateTime('start_date');
            $table->dateTime('end_date')->nullable();
            $table->index(['employee_id', 'end_date']);
        });
    }

    if (!$schema->hasTable('employee_statuses')) {
        $schema->create('employee_statuses', static function (Blueprint $table): void {
            $table->id();
            $table->string('status_name', 80)->unique();
        });
    }

    if (!$schema->hasTable('employee_status_links')) {
        $schema->create('employee_status_links', static function (Blueprint $table) use ($reference): void {
            $table->id();
            $reference($table, 'employees', 'employee_id')->cascadeOnDelete();
            $table->foreignId('status_id')->constrained('employee_statuses')->restrictOnDelete();
            $table->dateTime('set_date');
            $table->index(['employee_id', 'id']);
        });
    }

    $schema->getConnection()->transaction(static function (): void {
        foreach (\Model\EmployeeStatus::OPTIONS as $name) {
            \Model\EmployeeStatus::firstOrCreate(['status_name' => $name]);
        }
        \Model\Employee::query()
            ->where(static function ($query): void {
                $query->whereNotExists(static function ($history): void {
                    $history->selectRaw('1')->from('position_histories')
                        ->whereColumn('position_histories.employee_id', 'employees.id')->whereNull('end_date');
                })->orWhereNotExists(static function ($statuses): void {
                    $statuses->selectRaw('1')->from('employee_status_links')
                        ->whereColumn('employee_status_links.employee_id', 'employees.id');
                });
            })
            ->chunkById(100, static function ($employees): void {
                foreach ($employees as $employee) {
                    \Service\PersonnelHistory::record($employee);
                }
            });
    });

    if (!$schema->hasTable('employee_photos')) {
        $schema->create('employee_photos', static function (Blueprint $table) use ($reference): void {
            $table->id();
            $reference($table, 'employees', 'employee_id')->cascadeOnDelete();
            $table->unique('employee_id');
            $table->string('mime', 16);
            $table->mediumText('content');
        });
    }

    if (!$schema->hasTable('settings')) {
        $schema->create('settings', static function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value');
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    if (!$schema->hasTable('user_logs')) {
        $schema->create('user_logs', static function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('user_name', 120);
            $table->string('action', 16);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    if (!$schema->hasTable('api_tokens')) {
        $schema->create('api_tokens', static function (Blueprint $table) use ($reference): void {
            $table->id();
            $reference($table, 'users', 'user_id')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at')->index();
        });
    }
};
