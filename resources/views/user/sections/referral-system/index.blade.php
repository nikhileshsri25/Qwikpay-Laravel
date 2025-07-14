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
        <div class="row mb-30-none">
            <div class="row justify-content-center">
                <div class="col-lg-5 col-md-12 mb-30">
                    <div class="my-status-card">
                        <div class="thumb-area-wrapper">
                            <div class="thumb-area">
                                <img src="{{ auth()->user()->userImage ?? '' }}" alt="image">
                            </div>
                        </div>
                        <ul class="my-status-list">
                            <li>{{ __('Total Refers') }}: <span>{{ $auth_user->referUsers->count() }}</span></li>
                            <li>{{ __('Total Refers Bonus') }}: <span>{{ getAmount($auth_user->wallet->promotional_balance ?? 0, 2) }}
                                    {{ get_default_currency_code() }}</span></li>
                            <input type="hidden" value="{{ $auth_user->refer_code }}" id="copy-share-link">
                            <li>{{ __('Refer code') }}: <span>{{ $auth_user->refer_code }} <button class="copy-text-btn"><i
                                            class="las la-copy"></i></button></span></li>
                        </ul>
                        <div class="refer-link-wrapper">
                            <h4 class="title">{{ __('Refer Link') }}:</h4>
                            <input type="hidden" value="{{ setRoute('user.register', $auth_user->refer_code) }}"
                                id="copy-share-link2">
                            <span class="refer-link">{{ setRoute('user.register', $auth_user->refer_code) }}</span>
                            <ul class="refer-btn-list">
                                <li><button class="refer-btn copy-text-btn2"><i class="las la-link"></i></button></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-area ptb-30">
            <div class="table-wrapper">
                <div class="dashboard-header-wrapper">
                    <h4 class="title">{{ __('Referred Users') }}</h4>
                    <div class="level-search-area">
                        <input type="search" name="user_search" class="form--control"
                            placeholder="{{ __('Search') }}...">
                        <button type="button"><i class="las la-search"></i></button>
                    </div>
                </div>
                <div class="table-responsive">
                    @include('user.components.data-table.user-table', compact('refer_users'))
                </div>
                {{ get_paginate($refer_users) }}
            </div>
        </div>
    </div>
@endsection
@push('script')
    <script>
        itemSearch($("input[name=user_search]"), $(".user-search-table"), "{{ setRoute('user.referral.system.search') }}");
        $(document).ready(function() {
            $(document).on('click', '.copy-text-btn', function() {
                copyToClipBoard('copy-share-link');
            })
            $(document).on('click', '.copy-text-btn2', function() {
                copyToClipBoard('copy-share-link2');
            })
        });
    </script>
@endpush
