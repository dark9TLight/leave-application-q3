@extends('layouts.app')

@section('title', 'Tambah Permohonan Cuti')

@section('content')
    <div class="page-title">
        <div>
            <span class="title-badge">Tambah Permohonan Cuti</span>
        </div>
        <div class="breadcrumb-mini">
            <i class="bi bi-house-fill"></i>
            <span>Selenggara</span>
            <span>/</span>
            <span>Tambah Permohonan Cuti</span>
        </div>
    </div>

    @include('leave-applications._form', [
        'action' => route('leave-applications.store'),
        'submitLabel' => 'Simpan',
        'submitIcon' => 'bi-save',
    ])
@endsection
