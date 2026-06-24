@php
    $application = $leaveApplication ?? null;
    $approval = $application?->approval;
    $detailRows = old('details', $application?->details?->map(fn ($detail) => [
        'leave_start_date' => $detail->leave_start_date?->format('Y-m-d'),
        'leave_end_date' => $detail->leave_end_date?->format('Y-m-d'),
        'number_of_days_taken' => $detail->number_of_days_taken,
        'reason_for_application' => $detail->reason_for_application,
    ])->values()->all() ?? [[
        'leave_start_date' => '',
        'leave_end_date' => '',
        'number_of_days_taken' => '1.00',
        'reason_for_application' => '',
    ]]);
@endphp

<section class="content-panel">
    <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
        @csrf
        @isset($method)
            @method($method)
        @endisset

        <div class="form-section">
            <div class="form-section__title">Maklumat Pemohon</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label required" for="employee_id">Pekerja</label>
                    <select class="form-select @error('employee_id') is-invalid @enderror" id="employee_id" name="employee_id" required>
                        <option value="">Pilih pekerja</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((string) old('employee_id', $application?->employee_id) === (string) $employee->id)>
                                {{ $employee->staff_no }} - {{ $employee->full_name }} ({{ $employee->designation->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('employee_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label required" for="leave_type_id">Jenis Cuti</label>
                    <select class="form-select @error('leave_type_id') is-invalid @enderror" id="leave_type_id" name="leave_type_id" required>
                        <option value="">Pilih jenis cuti</option>
                        @foreach ($leaveTypes as $leaveType)
                            <option value="{{ $leaveType->id }}" @selected((string) old('leave_type_id', $application?->leave_type_id) === (string) $leaveType->id)>
                                {{ $leaveType->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('leave_type_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label required" for="application_date">Tarikh Permohonan</label>
                    <input class="form-control @error('application_date') is-invalid @enderror" type="date" id="application_date" name="application_date" value="{{ old('application_date', $application?->application_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
                    @error('application_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="other_leave_description">Other</label>
                    <input class="form-control @error('other_leave_description') is-invalid @enderror" type="text" id="other_leave_description" name="other_leave_description" value="{{ old('other_leave_description', $application?->other_leave_description) }}">
                    @error('other_leave_description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="employee_signed_at">Employee Signature Date</label>
                    <input class="form-control @error('employee_signed_at') is-invalid @enderror" type="datetime-local" id="employee_signed_at" name="employee_signed_at" value="{{ old('employee_signed_at', $application?->employee_signed_at?->format('Y-m-d\TH:i')) }}">
                    @error('employee_signed_at')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="supporting_document">Documentary Proof</label>
                    <input class="form-control @error('supporting_document') is-invalid @enderror" type="file" id="supporting_document" name="supporting_document" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                    @error('supporting_document')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                @if ($application?->supportingDocuments?->isNotEmpty())
                    <div class="col-12">
                        <div class="small text-muted mb-1">Dokumen sedia ada</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($application->supportingDocuments as $document)
                                <a class="btn btn-outline-secondary btn-sm" href="{{ asset('storage/'.$document->file_path) }}" target="_blank" rel="noopener">
                                    <i class="bi bi-paperclip"></i>
                                    <span>{{ $document->document_name }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="form-section">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <div class="form-section__title mb-0">Leave Date Rows</div>
                <button class="btn btn-outline-secondary btn-sm" type="button" data-add-detail-row>
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah Baris</span>
                </button>
            </div>

            <div class="d-grid gap-3" data-detail-rows>
                @foreach ($detailRows as $index => $detail)
                    <div class="detail-row" data-detail-row>
                        <div class="row g-3 align-items-end">
                            <div class="col-md-1">
                                <label class="form-label">No</label>
                                <div class="form-control bg-white" data-row-number>{{ $index + 1 }}</div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label required">Leave Commence From</label>
                                <input class="form-control @error("details.$index.leave_start_date") is-invalid @enderror" type="date" name="details[{{ $index }}][leave_start_date]" value="{{ $detail['leave_start_date'] ?? '' }}" required>
                                @error("details.$index.leave_start_date")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label required">And / To</label>
                                <input class="form-control @error("details.$index.leave_end_date") is-invalid @enderror" type="date" name="details[{{ $index }}][leave_end_date]" value="{{ $detail['leave_end_date'] ?? '' }}" required>
                                @error("details.$index.leave_end_date")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label required">Days Taken</label>
                                <input class="form-control @error("details.$index.number_of_days_taken") is-invalid @enderror" type="number" min="0.5" max="365" step="0.5" name="details[{{ $index }}][number_of_days_taken]" value="{{ $detail['number_of_days_taken'] ?? '1.00' }}" required>
                                @error("details.$index.number_of_days_taken")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-2">
                                <label class="form-label required">Reason</label>
                                <input class="form-control @error("details.$index.reason_for_application") is-invalid @enderror" type="text" name="details[{{ $index }}][reason_for_application]" value="{{ $detail['reason_for_application'] ?? '' }}" required>
                                @error("details.$index.reason_for_application")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-1">
                                <button class="btn btn-outline-danger w-100" type="button" data-remove-detail-row title="Hapus Baris">
                                    <i class="bi bi-trash3"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="form-section">
            <div class="form-section__title">Approval / Leave Record</div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="approver_employee_id">Approved By</label>
                    <select class="form-select @error('approver_employee_id') is-invalid @enderror" id="approver_employee_id" name="approver_employee_id">
                        <option value="">Belum ditentukan</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((string) old('approver_employee_id', $approval?->approver_employee_id) === (string) $employee->id)>
                                {{ $employee->full_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('approver_employee_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label required" for="approval_decision">Keputusan</label>
                    <select class="form-select @error('approval_decision') is-invalid @enderror" id="approval_decision" name="approval_decision" required>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(old('approval_decision', $approval?->decision ?? $application?->status ?? 'pending') === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('approval_decision')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="decision_date">Decision Date</label>
                    <input class="form-control @error('decision_date') is-invalid @enderror" type="date" id="decision_date" name="decision_date" value="{{ old('decision_date', $approval?->decision_date?->format('Y-m-d')) }}">
                    @error('decision_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label" for="approval_comments">Remarks / Comments</label>
                    <textarea class="form-control @error('approval_comments') is-invalid @enderror" id="approval_comments" name="approval_comments" rows="3">{{ old('approval_comments', $approval?->approval_comments) }}</textarea>
                    @error('approval_comments')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label class="form-label" for="remarks_comments">Leave Record Remarks</label>
                    <textarea class="form-control @error('remarks_comments') is-invalid @enderror" id="remarks_comments" name="remarks_comments" rows="3">{{ old('remarks_comments', $application?->remarks_comments) }}</textarea>
                    @error('remarks_comments')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('leave-applications.index') }}">
                <i class="bi bi-arrow-left"></i>
                <span>Kembali</span>
            </a>
            <button class="btn btn-success" type="submit">
                <i class="bi {{ $submitIcon }}"></i>
                <span>{{ $submitLabel }}</span>
            </button>
        </div>
    </form>
</section>

<template id="detailRowTemplate">
    <div class="detail-row" data-detail-row>
        <div class="row g-3 align-items-end">
            <div class="col-md-1">
                <label class="form-label">No</label>
                <div class="form-control bg-white" data-row-number></div>
            </div>
            <div class="col-md-3">
                <label class="form-label required">Leave Commence From</label>
                <input class="form-control" type="date" name="details[__INDEX__][leave_start_date]" required>
            </div>
            <div class="col-md-3">
                <label class="form-label required">And / To</label>
                <input class="form-control" type="date" name="details[__INDEX__][leave_end_date]" required>
            </div>
            <div class="col-md-2">
                <label class="form-label required">Days Taken</label>
                <input class="form-control" type="number" min="0.5" max="365" step="0.5" name="details[__INDEX__][number_of_days_taken]" value="1.00" required>
            </div>
            <div class="col-md-2">
                <label class="form-label required">Reason</label>
                <input class="form-control" type="text" name="details[__INDEX__][reason_for_application]" required>
            </div>
            <div class="col-md-1">
                <button class="btn btn-outline-danger w-100" type="button" data-remove-detail-row title="Hapus Baris">
                    <i class="bi bi-trash3"></i>
                </button>
            </div>
        </div>
    </div>
</template>
