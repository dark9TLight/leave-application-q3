@extends('layouts.app')

@section('title', 'Senarai Permohonan Cuti')

@section('content')
    <div class="page-title">
        <div>
            <span class="title-badge">Senarai Permohonan Cuti</span>
        </div>
        <div class="breadcrumb-mini">
            <i class="bi bi-house-fill"></i>
            <span>Selenggara</span>
            <span>/</span>
            <span>Permohonan Cuti</span>
        </div>
    </div>

    <section class="content-panel">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
            <div class="text-muted small">{{ number_format($totalApplications) }} rekod permohonan cuti</div>
            <a class="btn btn-danger btn-sm" href="{{ route('leave-applications.create') }}">
                <i class="bi bi-plus-lg"></i>
                <span>Tambah</span>
            </a>
        </div>

        <div class="filter-band mb-3" data-table-filters>
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="filter_no">No</label>
                    <input class="form-control form-control-sm" type="number" min="1" id="filter_no" data-filter="no">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="filter_staff_no">Staff No</label>
                    <input class="form-control form-control-sm" type="text" id="filter_staff_no" data-filter="staff_no">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="filter_nama">Nama / Designation</label>
                    <input class="form-control form-control-sm" type="text" id="filter_nama" data-filter="nama">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="filter_jenis_cuti">Jenis Cuti</label>
                    <select class="form-select form-select-sm" id="filter_jenis_cuti" data-filter="jenis_cuti">
                        <option value="">Semua</option>
                        @foreach ($leaveTypes as $leaveType)
                            <option value="{{ $leaveType->id }}">{{ $leaveType->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="filter_status">Status</label>
                    <select class="form-select form-select-sm" id="filter_status" data-filter="status">
                        <option value="">Semua</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="filter_date_from">Tarikh Dari</label>
                    <input class="form-control form-control-sm" type="date" id="filter_date_from" data-filter="date_from">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="filter_date_to">Tarikh Hingga</label>
                    <input class="form-control form-control-sm" type="date" id="filter_date_to" data-filter="date_to">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="filter_hari_min">Hari Min</label>
                    <input class="form-control form-control-sm" type="number" min="0.5" step="0.5" id="filter_hari_min" data-filter="hari_min">
                </div>
                <div class="col-sm-6 col-lg-2">
                    <label class="form-label" for="filter_hari_max">Hari Max</label>
                    <input class="form-control form-control-sm" type="number" min="0.5" step="0.5" id="filter_hari_max" data-filter="hari_max">
                </div>
                <div class="col-sm-6 col-lg-3">
                    <label class="form-label" for="filter_approved_by">Approved By</label>
                    <input class="form-control form-control-sm" type="text" id="filter_approved_by" data-filter="approved_by">
                </div>
                <div class="col-sm-6 col-lg-1">
                    <button class="btn btn-outline-secondary btn-sm w-100" type="button" data-reset-filters>
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table
                id="leaveApplicationsTable"
                class="table table-striped table-hover nowrap w-100"
                data-datatable-url="{{ route('leave-applications.datatable') }}"
            >
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Staff No</th>
                        <th>Nama</th>
                        <th>Jenis Cuti</th>
                        <th>Tarikh Mohon</th>
                        <th>Hari</th>
                        <th>Status</th>
                        <th>Approved By</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </section>
@endsection

@push('modals')
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-6" id="deleteModalLabel">Hapus Permohonan Cuti</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Permohonan <strong data-delete-applicant></strong> akan dihapus.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <form method="POST" data-delete-form>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash3"></i>
                            <span>Hapus</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endpush
