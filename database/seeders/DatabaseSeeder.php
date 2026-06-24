<?php

namespace Database\Seeders;

use App\Models\Approval;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\SupportingDocument;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->firstOrCreate([
            'email' => 'test@example.com',
        ], [
            'name' => 'Test User',
            'password' => bcrypt('password'),
        ]);

        $designations = collect([
            'Chief Executive Officer',
            'Human Resource Executive',
            'Software Developer',
            'Finance Officer',
        ])->mapWithKeys(fn (string $name) => [
            $name => Designation::query()->updateOrCreate(['name' => $name]),
        ]);

        $employees = collect([
            ['staff_no' => 'CEO001', 'full_name' => 'Ariana Lee', 'phone_no' => '012-555 0101', 'designation' => 'Chief Executive Officer'],
            ['staff_no' => 'HR002', 'full_name' => 'Nur Aina Rahman', 'phone_no' => '012-555 0102', 'designation' => 'Human Resource Executive'],
            ['staff_no' => 'DEV103', 'full_name' => 'Irfan Hakimi', 'phone_no' => '012-555 0103', 'designation' => 'Software Developer'],
            ['staff_no' => 'FIN204', 'full_name' => 'Daniel Tan', 'phone_no' => '012-555 0104', 'designation' => 'Finance Officer'],
        ])->mapWithKeys(fn (array $employee) => [
            $employee['staff_no'] => Employee::query()->updateOrCreate(
                ['staff_no' => $employee['staff_no']],
                [
                    'full_name' => $employee['full_name'],
                    'phone_no' => $employee['phone_no'],
                    'designation_id' => $designations[$employee['designation']]->id,
                ]
            ),
        ]);

        $leaveTypes = collect([
            ['code' => 'AL', 'name' => 'Annual Leave', 'requires_document' => false],
            ['code' => 'MC', 'name' => 'Medical Leave', 'requires_document' => true],
            ['code' => 'OTHER', 'name' => 'Other Leave', 'requires_document' => true],
        ])->mapWithKeys(fn (array $leaveType) => [
            $leaveType['code'] => LeaveType::query()->updateOrCreate(
                ['code' => $leaveType['code']],
                [
                    'name' => $leaveType['name'],
                    'requires_document' => $leaveType['requires_document'],
                ]
            ),
        ]);

        foreach ($employees as $employee) {
            foreach ($leaveTypes as $leaveType) {
                LeaveBalance::query()->updateOrCreate(
                    [
                        'employee_id' => $employee->id,
                        'leave_type_id' => $leaveType->id,
                        'leave_year' => 2026,
                    ],
                    [
                        'entitlement_days' => $leaveType->code === 'AL' ? 14 : 10,
                        'days_taken_to_date' => 0,
                        'balance_days' => $leaveType->code === 'AL' ? 14 : 10,
                    ]
                );
            }
        }

        $this->seedApplication(
            employee: $employees['DEV103'],
            leaveType: $leaveTypes['AL'],
            approver: $employees['CEO001'],
            applicationDate: '2026-05-18',
            status: 'approved',
            decisionDate: '2026-05-19',
            details: [
                ['leave_start_date' => '2026-06-01', 'leave_end_date' => '2026-06-03', 'number_of_days_taken' => 3, 'reason_for_application' => 'Family trip'],
            ],
            remarks: 'Approved within policy balance.'
        );

        $medicalApplication = $this->seedApplication(
            employee: $employees['FIN204'],
            leaveType: $leaveTypes['MC'],
            approver: $employees['CEO001'],
            applicationDate: '2026-05-20',
            status: 'pending',
            decisionDate: null,
            details: [
                ['leave_start_date' => '2026-05-21', 'leave_end_date' => '2026-05-21', 'number_of_days_taken' => 1, 'reason_for_application' => 'Clinic appointment'],
            ],
            remarks: 'Awaiting CEO decision.'
        );

        $path = 'supporting-documents/sample-medical-certificate.txt';
        Storage::disk('public')->put($path, 'Sample supporting document for seeded medical leave.');
        SupportingDocument::query()->updateOrCreate(
            ['leave_application_id' => $medicalApplication->id, 'file_path' => $path],
            [
                'document_name' => 'sample-medical-certificate.txt',
                'document_type' => 'text/plain',
                'uploaded_at' => now(),
            ]
        );

        $this->seedQuestionThreeVolume($designations, $leaveTypes, $employees['CEO001']);
    }

    private function seedApplication(
        Employee $employee,
        LeaveType $leaveType,
        Employee $approver,
        string $applicationDate,
        string $status,
        ?string $decisionDate,
        array $details,
        string $remarks,
    ): LeaveApplication {
        $application = LeaveApplication::query()->updateOrCreate(
            [
                'employee_id' => $employee->id,
                'leave_type_id' => $leaveType->id,
                'application_date' => $applicationDate,
            ],
            [
                'other_leave_description' => null,
                'status' => $status,
                'employee_signed_at' => "{$applicationDate} 09:00:00",
                'total_days' => collect($details)->sum('number_of_days_taken'),
                'remarks_comments' => $remarks,
            ]
        );

        $application->details()->delete();
        $application->details()->createMany($details);

        Approval::query()->updateOrCreate(
            ['leave_application_id' => $application->id],
            [
                'approver_employee_id' => $approver->id,
                'decision' => $status,
                'decision_date' => $decisionDate,
                'approval_comments' => $remarks,
            ]
        );

        return $application;
    }

    private function seedQuestionThreeVolume($designations, $leaveTypes, Employee $defaultApprover): void
    {
        $targetRecords = 10000;
        $existingRecords = LeaveApplication::query()->count();

        if ($existingRecords >= $targetRecords) {
            return;
        }

        $employeePool = $this->seedEmployeePool($designations);
        $this->seedLeaveBalances($employeePool, $leaveTypes);

        $leaveTypeIds = $leaveTypes->values()->pluck('id')->all();
        $employeeIds = $employeePool->pluck('id')->all();
        $statuses = ['pending', 'approved', 'rejected'];
        $applicationBaseDate = CarbonImmutable::create(2026, 1, 1);
        $leaveBaseDate = CarbonImmutable::create(2026, 6, 1);
        $remaining = $targetRecords - $existingRecords;
        $sequence = 1;

        while ($remaining > 0) {
            $chunkSize = min($remaining, 1000);
            $now = now();
            $applicationRows = [];
            $metaRows = [];
            $lastIdBeforeInsert = (int) (DB::table('leave_applications')->max('id') ?? 0);

            for ($i = 0; $i < $chunkSize; $i++, $sequence++) {
                $daysTaken = ($sequence % 5) + 1;
                $status = $statuses[$sequence % count($statuses)];
                $applicationDate = $applicationBaseDate->addDays($sequence % 180);
                $employeeId = $employeeIds[$sequence % count($employeeIds)];
                $leaveTypeId = $leaveTypeIds[$sequence % count($leaveTypeIds)];

                $applicationRows[] = [
                    'employee_id' => $employeeId,
                    'leave_type_id' => $leaveTypeId,
                    'application_date' => $applicationDate->format('Y-m-d'),
                    'other_leave_description' => $leaveTypes->firstWhere('id', $leaveTypeId)?->code === 'OTHER' ? 'Personal matter' : null,
                    'status' => $status,
                    'employee_signed_at' => $applicationDate->setTime(9, 0)->format('Y-m-d H:i:s'),
                    'total_days' => $daysTaken,
                    'remarks_comments' => 'Dummy Q3 data #'.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $metaRows[] = [
                    'sequence' => $sequence,
                    'status' => $status,
                    'days_taken' => $daysTaken,
                    'leave_start_date' => $leaveBaseDate->addDays($sequence % 210)->format('Y-m-d'),
                ];
            }

            DB::table('leave_applications')->insert($applicationRows);

            $insertedIds = DB::table('leave_applications')
                ->where('id', '>', $lastIdBeforeInsert)
                ->orderBy('id')
                ->limit($chunkSize)
                ->pluck('id')
                ->values();

            $detailRows = [];
            $approvalRows = [];

            foreach ($insertedIds as $index => $applicationId) {
                $meta = $metaRows[$index];
                $leaveStart = CarbonImmutable::parse($meta['leave_start_date']);

                $detailRows[] = [
                    'leave_application_id' => $applicationId,
                    'leave_start_date' => $leaveStart->format('Y-m-d'),
                    'leave_end_date' => $leaveStart->addDays($meta['days_taken'] - 1)->format('Y-m-d'),
                    'number_of_days_taken' => $meta['days_taken'],
                    'reason_for_application' => 'Generated leave reason '.$meta['sequence'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $approvalRows[] = [
                    'leave_application_id' => $applicationId,
                    'approver_employee_id' => $defaultApprover->id,
                    'decision' => $meta['status'],
                    'decision_date' => $meta['status'] === 'pending' ? null : CarbonImmutable::parse($applicationRows[$index]['application_date'])->addDay()->format('Y-m-d'),
                    'approval_comments' => 'Generated approval workflow '.$meta['sequence'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('leave_application_details')->insert($detailRows);
            DB::table('approvals')->insert($approvalRows);

            $remaining -= $chunkSize;
        }
    }

    private function seedEmployeePool($designations)
    {
        $existingEmployees = Employee::query()
            ->where('staff_no', 'like', 'EMP%')
            ->count();

        if ($existingEmployees < 250) {
            $designationIds = $designations->values()->pluck('id')->all();
            $now = now();
            $rows = [];

            for ($i = $existingEmployees + 1; $i <= 250; $i++) {
                $rows[] = [
                    'staff_no' => 'EMP'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    'full_name' => 'Dummy Employee '.$i,
                    'phone_no' => '012-700 '.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    'designation_id' => $designationIds[$i % count($designationIds)],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            DB::table('employees')->insertOrIgnore($rows);
        }

        return Employee::query()
            ->orderBy('id')
            ->get(['id']);
    }

    private function seedLeaveBalances($employeePool, $leaveTypes): void
    {
        $leaveTypeIds = $leaveTypes->values()->pluck('id')->all();
        $now = now();
        $rows = [];

        foreach ($employeePool as $employee) {
            foreach ($leaveTypeIds as $leaveTypeId) {
                $rows[] = [
                    'employee_id' => $employee->id,
                    'leave_type_id' => $leaveTypeId,
                    'leave_year' => 2026,
                    'entitlement_days' => 14,
                    'days_taken_to_date' => 0,
                    'balance_days' => 14,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        collect($rows)
            ->chunk(1000)
            ->each(fn ($chunk) => DB::table('leave_balances')->insertOrIgnore($chunk->all()));
    }
}
