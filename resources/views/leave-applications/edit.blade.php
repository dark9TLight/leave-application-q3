@extends('layouts.app')

@section('title', 'Kemaskini Permohonan Cuti')

@section('content')
    <div class="page-title">
        <div>
            <span class="title-badge">Kemaskini Permohonan Cuti</span>
        </div>
        <div class="breadcrumb-mini">
            <i class="bi bi-house-fill"></i>
            <span>Selenggara</span>
            <span>/</span>
            <span>Kemaskini Permohonan Cuti</span>
        </div>
    </div>

    @include('leave-applications._form', [
        'action' => route('leave-applications.update', $leaveApplication),
        'method' => 'PUT',
        'submitLabel' => 'Kemaskini',
        'submitIcon' => 'bi-check2-square',
    ])
@endsection
