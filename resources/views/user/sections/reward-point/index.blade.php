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
        <div class="dashboard-area mt-10">
            <div class="dashboard-header-wrapper">
                <h3 class="title">{{ __(@$page_title) }}</h3>
            </div>
        </div>
        <div class="row mb-30-none">
            <div class="col-xl-12 mb-30">
                <div class="dash-payment-item-wrapper">
                    <div class="dash-payment-item active">
                        <div class="dash-payment-title-area">
                            <span class="dash-payment-badge">!</span>
                            <h5 class="title">{{ __(@$page_title) }}</h5>
                        </div>
                        <div class="dash-payment-body">
                            <div class="row">
                                <div class="col-xl-12 col-lg-12 form-group text-center">
                                    <h4>{{ __('Total Reward Points: ') }} {{ $user->reward_point ?? 0 }}</h4>
                                </div>
                                <div class="col-xl-12 col-lg-12">
                                    <a target="_blank" href="{{ $reward_system->redeem_link ?? 'javascript:void(0)' }}"
                                        class="btn--base w-100 btn-loading transfer">{{ __('Click here to redeem') }} <i
                                            class="fas fa-paper-plane ms-1"></i></a>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="dashboard-list-area mt-20">
            <div class="dashboard-header-wrapper">
                <h4 class="title ">{{ __('Reward Point Log') }}</h4>
                <div class="dashboard-btn-wrapper">
                    <div class="dashboard-btn mb-2">
                        <a href="{{ setRoute('user.transactions.index', 'make-payment') }}"
                            class="btn--base">{{ __('View More') }}</a>
                    </div>
                </div>
            </div>
            <div class="dashboard-list-wrapper">
                @include('user.components.transaction-log', compact('transactions'))
            </div>
        </div>
    </div>
@endsection

@push('script')
@endpush
