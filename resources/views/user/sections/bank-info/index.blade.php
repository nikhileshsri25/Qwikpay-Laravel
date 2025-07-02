@extends('user.layouts.master')

@push('css')
@endpush

@section('breadcrumb')
    @include('user.components.breadcrumb', [
        'breadcrumbs' => [
            [
                'name' => __('Dashboard'),
                'url' => setRoute('user.dashboard'),
            ],
        ],
        'active' => __(@$page_title),
    ])
@endsection

@section('content')
    <div class="body-wrapper">
        <div class="table-area">
            <div class="table-wrapper">
                <div class="table-responsive">
                    <table class="custom-table bank-info-search-table">
                        <thead>
                            <tr>
                                <th>{{ __('Account Name') }}</th>
                                <th>{{ __('BSB Number') }}</th>
                                <th>{{ __('Account Number') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bank_info ?? [] as $key => $item)
                                <tr>
                                    <td>{{ $item['account_name'] ?? 'N/A' }} </td>
                                    <td>{{ $item['bsb_number'] ?? 'N/A' }}</td>
                                    <td>{{ $item['account_number'] ?? 'N/A' }}</td>
                                </tr>
                            @empty
                                @include('admin.components.alerts.empty', ['colspan' => 6])
                            @endforelse
                        </tbody>
                </div>
                {{ get_paginate($bank_info) }}
            </div>
        </div>
    </div>
@endsection

@push('script')
    <script>

    </script>
@endpush
