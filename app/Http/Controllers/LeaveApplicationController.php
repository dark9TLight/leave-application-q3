<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLeaveApplicationRequest;
use App\Http\Requests\UpdateLeaveApplicationRequest;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\LeaveType;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class LeaveApplicationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        return view('leave-applications.index', [
            'leaveTypes' => LeaveType::query()->orderBy('name')->get(),
            'statusOptions' => LeaveApplication::STATUSES,
            'totalApplications' => $this->totalApplicationsCount(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $baseQuery = $this->datatableBaseQuery();
        $recordsTotal = $this->totalApplicationsCount();

        $filteredQuery = clone $baseQuery;
        $hasFilters = $this->applyDatatableFilters($filteredQuery, $request);

        $recordsFiltered = $hasFilters ? (clone $filteredQuery)->count() : $recordsTotal;

        $orderColumn = $this->datatableOrderColumn((int) $request->input('order.0.column', 0));
        $orderDirection = $request->input('order.0.dir') === 'asc' ? 'asc' : 'desc';
        $start = max((int) $request->input('start', 0), 0);
        $length = (int) $request->input('length', 10);
        $length = $length > 0 ? min($length, 100) : 10;

        $rows = $filteredQuery
            ->orderBy($orderColumn, $orderDirection)
            ->orderBy('leave_applications.id', 'desc')
            ->offset($start)
            ->limit($length)
            ->get()
            ->map(fn ($row) => $this->datatableRow($row));

        return response()->json([
            'draw' => (int) $request->input('draw', 0),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('leave-applications.create', $this->formData());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreLeaveApplicationRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $validated = $request->validated();
            $application = LeaveApplication::create($this->applicationAttributes($validated));

            $this->syncDetails($application, $validated['details']);
            $this->syncApproval($application, $validated);
            $this->storeSupportingDocument($request, $application);
        });
        $this->forgetListingCountCache();

        return redirect()
            ->route('leave-applications.index')
            ->with('success', 'Permohonan cuti berjaya disimpan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(LeaveApplication $leaveApplication): RedirectResponse
    {
        return redirect()->route('leave-applications.edit', $leaveApplication);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(LeaveApplication $leaveApplication): View
    {
        $leaveApplication->load(['details', 'approval', 'supportingDocuments']);

        return view('leave-applications.edit', [
            ...$this->formData(),
            'leaveApplication' => $leaveApplication,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateLeaveApplicationRequest $request, LeaveApplication $leaveApplication): RedirectResponse
    {
        DB::transaction(function () use ($request, $leaveApplication) {
            $validated = $request->validated();

            $leaveApplication->update($this->applicationAttributes($validated));
            $this->syncDetails($leaveApplication, $validated['details']);
            $this->syncApproval($leaveApplication, $validated);
            $this->storeSupportingDocument($request, $leaveApplication);
        });
        $this->forgetListingCountCache();

        return redirect()
            ->route('leave-applications.index')
            ->with('success', 'Permohonan cuti berjaya dikemaskini.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(LeaveApplication $leaveApplication): RedirectResponse
    {
        DB::transaction(function () use ($leaveApplication) {
            $leaveApplication->supportingDocuments->each(function ($document) {
                Storage::disk('public')->delete($document->file_path);
            });

            $leaveApplication->delete();
        });
        $this->forgetListingCountCache();

        return redirect()
            ->route('leave-applications.index')
            ->with('success', 'Permohonan cuti berjaya dihapus.');
    }

    private function formData(): array
    {
        return [
            'employees' => Employee::query()
                ->with('designation')
                ->orderBy('full_name')
                ->get(),
            'leaveTypes' => LeaveType::query()
                ->orderBy('name')
                ->get(),
            'statusOptions' => LeaveApplication::STATUSES,
        ];
    }

    private function datatableBaseQuery(): Builder
    {
        return DB::table('leave_applications')
            ->join('employees', 'employees.id', '=', 'leave_applications.employee_id')
            ->join('designations', 'designations.id', '=', 'employees.designation_id')
            ->join('leave_types', 'leave_types.id', '=', 'leave_applications.leave_type_id')
            ->leftJoin('approvals', 'approvals.leave_application_id', '=', 'leave_applications.id')
            ->leftJoin('employees as approvers', 'approvers.id', '=', 'approvals.approver_employee_id')
            ->select([
                'leave_applications.id',
                'leave_applications.application_date',
                'leave_applications.status',
                'leave_applications.total_days',
                'employees.staff_no',
                'employees.full_name',
                'designations.name as designation_name',
                'leave_types.code as leave_type_code',
                'leave_types.name as leave_type_name',
                'approvers.full_name as approver_name',
            ]);
    }

    private function applyDatatableFilters(Builder $query, Request $request): bool
    {
        $search = trim((string) $request->input('search.value', ''));
        $hasFilters = false;

        if ($search !== '') {
            $hasFilters = true;
            $query->where(function (Builder $query) use ($search) {
                $query
                    ->where('leave_applications.id', is_numeric($search) ? (int) $search : -1)
                    ->orWhere('employees.staff_no', 'like', "%{$search}%")
                    ->orWhere('employees.full_name', 'like', "%{$search}%")
                    ->orWhere('designations.name', 'like', "%{$search}%")
                    ->orWhere('leave_types.name', 'like', "%{$search}%")
                    ->orWhere('leave_types.code', 'like', "%{$search}%")
                    ->orWhere('leave_applications.status', 'like', "%{$search}%")
                    ->orWhere('approvers.full_name', 'like', "%{$search}%");
            });
        }

        $filters = $request->input('filters', []);

        if (filled($filters['no'] ?? null)) {
            $hasFilters = true;
            $query->where('leave_applications.id', (int) $filters['no']);
        }

        if (filled($filters['staff_no'] ?? null)) {
            $hasFilters = true;
            $query->where('employees.staff_no', 'like', trim((string) $filters['staff_no']).'%');
        }

        if (filled($filters['nama'] ?? null)) {
            $hasFilters = true;
            $query->where(function (Builder $query) use ($filters) {
                $name = trim((string) $filters['nama']);

                $query
                    ->where('employees.full_name', 'like', "%{$name}%")
                    ->orWhere('designations.name', 'like', "%{$name}%");
            });
        }

        if (filled($filters['jenis_cuti'] ?? null)) {
            $hasFilters = true;
            $query->where('leave_applications.leave_type_id', (int) $filters['jenis_cuti']);
        }

        if (filled($filters['status'] ?? null)) {
            $hasFilters = true;
            $query->where('leave_applications.status', (string) $filters['status']);
        }

        if (filled($filters['approved_by'] ?? null)) {
            $hasFilters = true;
            $query->where('approvers.full_name', 'like', '%'.trim((string) $filters['approved_by']).'%');
        }

        if (filled($filters['date_from'] ?? null)) {
            $hasFilters = true;
            $query->where('leave_applications.application_date', '>=', (string) $filters['date_from']);
        }

        if (filled($filters['date_to'] ?? null)) {
            $hasFilters = true;
            $query->where('leave_applications.application_date', '<=', (string) $filters['date_to']);
        }

        if (filled($filters['hari_min'] ?? null)) {
            $hasFilters = true;
            $query->where('leave_applications.total_days', '>=', (float) $filters['hari_min']);
        }

        if (filled($filters['hari_max'] ?? null)) {
            $hasFilters = true;
            $query->where('leave_applications.total_days', '<=', (float) $filters['hari_max']);
        }

        return $hasFilters;
    }

    private function totalApplicationsCount(): int
    {
        return Cache::remember(
            'leave_applications.records_total',
            now()->addMinutes(10),
            fn () => LeaveApplication::query()->count(),
        );
    }

    private function forgetListingCountCache(): void
    {
        Cache::forget('leave_applications.records_total');
    }

    private function datatableOrderColumn(int $column): string
    {
        return [
            0 => 'leave_applications.id',
            1 => 'employees.staff_no',
            2 => 'employees.full_name',
            3 => 'leave_types.name',
            4 => 'leave_applications.application_date',
            5 => 'leave_applications.total_days',
            6 => 'leave_applications.status',
            7 => 'approvers.full_name',
        ][$column] ?? 'leave_applications.id';
    }

    private function datatableRow(object $row): array
    {
        $statusLabel = LeaveApplication::STATUSES[$row->status] ?? ucfirst($row->status);
        $statusBadgeClass = match ($row->status) {
            'approved' => 'text-bg-success',
            'rejected' => 'text-bg-danger',
            default => 'text-bg-warning',
        };
        $deleteUrl = route('leave-applications.destroy', $row->id);
        $editUrl = route('leave-applications.edit', $row->id);
        $applicantName = e($row->full_name);

        return [
            'id' => $row->id,
            'staff_no' => e($row->staff_no),
            'nama' => '<div class="fw-semibold">'.$applicantName.'</div><div class="text-muted small">'.e($row->designation_name).'</div>',
            'jenis_cuti' => '<div>'.e($row->leave_type_name).'</div><div class="text-muted small">'.e($row->leave_type_code).'</div>',
            'tarikh_mohon' => date('d/m/Y', strtotime($row->application_date)),
            'hari' => number_format((float) $row->total_days, 2),
            'status' => '<span class="badge '.$statusBadgeClass.'">'.e($statusLabel).'</span>',
            'approved_by' => e($row->approver_name ?? '-'),
            'tindakan' => <<<HTML
                <div class="action-group">
                    <a class="btn btn-outline-secondary btn-sm" href="{$editUrl}" title="Kemaskini">
                        <i class="bi bi-pencil-square"></i>
                        <span class="d-none d-xl-inline">Kemaskini</span>
                    </a>
                    <button
                        type="button"
                        class="btn btn-outline-danger btn-sm"
                        title="Hapus"
                        data-bs-toggle="modal"
                        data-bs-target="#deleteModal"
                        data-delete-url="{$deleteUrl}"
                        data-delete-applicant="{$applicantName}"
                    >
                        <i class="bi bi-trash3"></i>
                        <span class="d-none d-xl-inline">Hapus</span>
                    </button>
                </div>
            HTML,
        ];
    }

    private function applicationAttributes(array $validated): array
    {
        return [
            ...Arr::only($validated, [
                'employee_id',
                'leave_type_id',
                'application_date',
                'other_leave_description',
                'employee_signed_at',
                'remarks_comments',
            ]),
            'status' => $validated['approval_decision'],
            'total_days' => collect($validated['details'])->sum('number_of_days_taken'),
        ];
    }

    private function syncDetails(LeaveApplication $application, array $details): void
    {
        $application->details()->delete();

        $application->details()->createMany(
            collect($details)->map(fn (array $detail) => Arr::only($detail, [
                'leave_start_date',
                'leave_end_date',
                'number_of_days_taken',
                'reason_for_application',
            ]))->all()
        );
    }

    private function syncApproval(LeaveApplication $application, array $validated): void
    {
        $application->approval()->updateOrCreate(
            ['leave_application_id' => $application->id],
            [
                'approver_employee_id' => $validated['approver_employee_id'] ?? null,
                'decision' => $validated['approval_decision'],
                'decision_date' => $validated['decision_date'] ?? null,
                'approval_comments' => $validated['approval_comments'] ?? null,
            ]
        );
    }

    private function storeSupportingDocument(StoreLeaveApplicationRequest|UpdateLeaveApplicationRequest $request, LeaveApplication $application): void
    {
        if (! $request->hasFile('supporting_document')) {
            return;
        }

        $file = $request->file('supporting_document');
        $path = $file->store('supporting-documents', 'public');

        $application->supportingDocuments()->create([
            'document_name' => $file->getClientOriginalName(),
            'document_type' => $file->getClientMimeType(),
            'file_path' => $path,
            'uploaded_at' => now(),
        ]);
    }
}
