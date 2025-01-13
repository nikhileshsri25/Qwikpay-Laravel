<div id="bank-info-add" class="mfp-hide large">
    <div class="modal-data">
        <div class="modal-header px-0">
            <h5 class="modal-title">{{ __("Add Bank Info") }}</h5>
        </div>
        <div class="modal-form-data">
            <form class="modal-form" method="POST" action="{{ setRoute('merchant.bank.info.store') }}">
                @csrf
                <div class="row mb-10-none mt-3">
                    <div class="form-group">
                        @include('admin.components.form.input',[
                            'label'     =>  __("Bank Name").'*',
                            'name'      => "bank_name",
                            'value'     => old("bank_name")
                        ])
                    </div>
                    <div class="form-group">
                        @include('admin.components.form.input',[
                            'label'     =>  __("Account Name").'*',
                            'name'      => "account_name",
                            'value'     => old("account_name")
                        ])
                    </div>
                    <div class="form-group">
                        @include('admin.components.form.input',[
                            'label'     =>  __("BSB Number").'*',
                            'name'      => "bsb_number",
                            'value'     => old("bsb_number")
                        ])
                    </div>
                    <div class="form-group">
                        @include('admin.components.form.input',[
                            'label'     =>  __("Account Number").'*',
                            'name'      => "account_number",
                            'value'     => old("account_number")
                        ])
                    </div>
                    <div class="form-group">
                        @include('admin.components.form.input',[
                            'label'     =>  __("PayID"),
                            'name'      => "payid",
                            'value'     => old("payid")
                        ])
                    </div>
                    <div class="col-xl-12 col-lg-12 form-group d-flex align-items-center justify-content-between mt-4">
                        <button type="button" class="btn--base bg-danger modal-close">{{ __("Cancel") }}</button>
                        <button type="submit" class="btn--base">{{ __("Add") }}</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
