@extends('admin.layouts.master')

@push('css')

@endpush

@section('page-title')
    @include('admin.components.page-title',['title' => __($page_title)])
@endsection

@section('breadcrumb')
    @include('admin.components.breadcrumb',['breadcrumbs' => [
        [
            'name'  => __("Dashboard"),
            'url'   => setRoute("admin.dashboard"),
        ]
    ], 'active' => __("Bank Information")])
@endsection

@section('content')
<div class="table-area">
    <div class="table-wrapper">
        <div class="table-header">
            <h5 class="title">{{ $page_title }}</h5>
        </div>
        <div class="table-responsive">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>{{ __("Bank Name") }}</th>
                        <th>{{ __("Account Name") }}</th>
                        <th>{{ __("BSB Number") }}</th>
                        <th>{{ __("Account Number") }}</th>
                        <th>{{ __("PayID") }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bank_info ?? []  as $key => $item)
                        <tr>
                            <td>{{ $item->bank_name ?? 'N/A' }}</td>
                            <td>{{ $item->account_name ?? 'N/A' }}</td>
                            <td>{{ $item->bsb_number ?? 'N/A' }}</td>
                            <td>{{ $item->account_number ?? 'N/A' }}</td>
                            <td>{{ $item->payid ?? 'N/A' }}</td>
                        </tr>
                    @empty
                         @include('admin.components.alerts.empty',['colspan' => 5])
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ get_paginate($bank_info) }}
    </div>
</div>
@endsection

@push('script')

@endpush
