<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveApplicationCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_listing_renders_leave_applications_table(): void
    {
        $data = $this->lookupData();
        $application = LeaveApplication::query()->create([
            'employee_id' => $data['employee']->id,
            'leave_type_id' => $data['leaveType']->id,
            'application_date' => '2026-05-18',
            'status' => 'pending',
            'employee_signed_at' => '2026-05-18 09:00:00',
            'total_days' => 1,
        ]);
        $application->details()->create([
            'leave_start_date' => '2026-06-01',
            'leave_end_date' => '2026-06-01',
            'number_of_days_taken' => 1,
            'reason_for_application' => 'Family matter',
        ]);
        Approval::query()->create([
            'leave_application_id' => $application->id,
            'approver_employee_id' => $data['approver']->id,
            'decision' => 'pending',
        ]);

        $this->get(route('leave-applications.index'))
            ->assertOk()
            ->assertSee('leaveApplicationsTable')
            ->assertSee(route('leave-applications.datatable'))
            ->assertSee('Nama / Designation')
            ->assertSee('Tarikh Dari');

        $this->getJson(route('leave-applications.datatable', [
            'draw' => 1,
            'start' => 0,
            'length' => 10,
            'search' => ['value' => 'Irfan'],
            'order' => [
                ['column' => 0, 'dir' => 'desc'],
            ],
            'filters' => [
                'staff_no' => 'DEV',
                'status' => 'pending',
            ],
        ]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('data.0.staff_no', 'DEV103')
            ->assertSee('Irfan Hakimi')
            ->assertSee('Annual Leave');
    }

    public function test_leave_application_can_be_created_updated_and_deleted(): void
    {
        $data = $this->lookupData();

        $this->post(route('leave-applications.store'), [
            'employee_id' => $data['employee']->id,
            'leave_type_id' => $data['leaveType']->id,
            'application_date' => '2026-05-18',
            'employee_signed_at' => '2026-05-18 09:00',
            'details' => [
                [
                    'leave_start_date' => '2026-06-01',
                    'leave_end_date' => '2026-06-02',
                    'number_of_days_taken' => 2,
                    'reason_for_application' => 'Family matter',
                ],
            ],
            'approver_employee_id' => $data['approver']->id,
            'approval_decision' => 'pending',
            'remarks_comments' => 'Submitted by employee.',
        ])->assertRedirect(route('leave-applications.index'));

        $application = LeaveApplication::query()->firstOrFail();

        $this->assertDatabaseHas('leave_applications', [
            'id' => $application->id,
            'status' => 'pending',
            'total_days' => 2,
        ]);
        $this->assertDatabaseHas('leave_application_details', [
            'leave_application_id' => $application->id,
            'number_of_days_taken' => 2,
        ]);
        $this->assertDatabaseHas('approvals', [
            'leave_application_id' => $application->id,
            'decision' => 'pending',
        ]);

        $this->put(route('leave-applications.update', $application), [
            'employee_id' => $data['employee']->id,
            'leave_type_id' => $data['leaveType']->id,
            'application_date' => '2026-05-18',
            'employee_signed_at' => '2026-05-18 09:00',
            'details' => [
                [
                    'leave_start_date' => '2026-06-01',
                    'leave_end_date' => '2026-06-03',
                    'number_of_days_taken' => 3,
                    'reason_for_application' => 'Family matter',
                ],
            ],
            'approver_employee_id' => $data['approver']->id,
            'approval_decision' => 'approved',
            'decision_date' => '2026-05-19',
            'approval_comments' => 'Approved.',
            'remarks_comments' => 'Updated after approval.',
        ])->assertRedirect(route('leave-applications.index'));

        $this->assertDatabaseHas('leave_applications', [
            'id' => $application->id,
            'status' => 'approved',
            'total_days' => 3,
        ]);
        $this->assertDatabaseHas('approvals', [
            'leave_application_id' => $application->id,
            'decision' => 'approved',
            'decision_date' => '2026-05-19',
        ]);

        $this->delete(route('leave-applications.destroy', $application))
            ->assertRedirect(route('leave-applications.index'));

        $this->assertDatabaseMissing('leave_applications', [
            'id' => $application->id,
        ]);
        $this->assertDatabaseMissing('leave_application_details', [
            'leave_application_id' => $application->id,
        ]);
    }

    private function lookupData(): array
    {
        $ceoDesignation = Designation::query()->create(['name' => 'Chief Executive Officer']);
        $developerDesignation = Designation::query()->create(['name' => 'Software Developer']);

        $approver = Employee::query()->create([
            'staff_no' => 'CEO001',
            'full_name' => 'Ariana Lee',
            'phone_no' => '012-555 0101',
            'designation_id' => $ceoDesignation->id,
        ]);

        $employee = Employee::query()->create([
            'staff_no' => 'DEV103',
            'full_name' => 'Irfan Hakimi',
            'phone_no' => '012-555 0103',
            'designation_id' => $developerDesignation->id,
        ]);

        $leaveType = LeaveType::query()->create([
            'code' => 'AL',
            'name' => 'Annual Leave',
            'requires_document' => false,
        ]);

        return compact('approver', 'employee', 'leaveType');
    }
}
