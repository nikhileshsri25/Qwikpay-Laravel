@extends('admin.layouts.master')

@push('css')
@endpush

@section('page-title')
    @include('admin.components.page-title', ['title' => __($page_title)])
@endsection

@section('breadcrumb')
    @include('admin.components.breadcrumb', [
        'breadcrumbs' => [
            [
                'name' => __('Dashboard'),
                'url' => setRoute('admin.dashboard'),
            ],
        ],
        'active' => __($page_title),
    ])
@endsection

@section('content')
    <div class="custom-card">
        <div class="card-header">
            <h6 class="title">{{ __($page_title) }}</h6>
        </div>
        <div class="card-body">
            <form class="card-form" action="{{ setRoute('admin.referral.settings.update') }}" method="POST"
                enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="row mb-10-none">
                    <div class="col-xl-12 col-lg-12 form-group configForm">
                        <div class="row">
                            <div class="col-xxl-6 col-xl-6 col-lg-6 form-group">
                                <div class="form-group">
                                    @include('admin.components.form.input-amount', [
                                        'label' => __('Load Amount') . '*',
                                        'name' => 'load_amount',
                                        'value' => old('load_amount', $referral_settings->load_amount ?? ''),
                                        'currency' => get_default_currency_code(),
                                    ])
                                </div>
                            </div>
                            <div class="col-xxl-6 col-xl-6 col-lg-6 form-group">
                                <div class="form-group">
                                    @include('admin.components.form.input-amount', [
                                        'label' => __('Refer Bonus') . '*',
                                        'name' => 'refer_bonus',
                                        'value' => old('refer_bonus', $referral_settings->refer_bonus ?? ''),
                                        'currency' => get_default_currency_code(),
                                    ])
                                </div>
                            </div>
                            <div class="col-xxl-6 col-xl-6 col-lg-6 form-group">
                                <div class="form-group">
                                    <label>{{ __('Per Trx Min Amount') }}*</label>
                                    <div class="input-group">
                                        <input type="text" class="form--control"
                                            value="{{ old('per_trx_min_amount', $referral_settings->per_trx_min_amount ?? '') }}"
                                            name="per_trx_min_amount">
                                        <span class="input-group-text">{{ get_default_currency_code() }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xxl-6 col-xl-6 col-lg-6 form-group">
                                <div class="form-group">
                                    <label for="">{{ __('Require Transactions') }}*</label>
                                    <input type="text" class="form--control" name="require_transactions"
                                        value="{{ old('require_transactions', $referral_settings->require_transactions ?? '') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-12 col-lg-12 form-group">
                        @include('admin.components.button.form-btn', [
                            'class' => 'w-100 btn-loading',
                            'text' => __('update'),
                            'permission' => 'admin.referral.settings.update',
                        ])
                    </div>
                </div>
            </form>
        </div>
    </div>
@endsection
@push('script')
@endpush
