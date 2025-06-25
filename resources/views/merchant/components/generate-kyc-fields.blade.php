@if(isset($fields) && count($fields) > 0)
    @foreach ($kyc_fields as $item)
        @if ($item->type == "select")
            <div class="col-lg-12 form-group">
                <label for="{{ $item->name }}">{{ $item->label }}</label>
                <select name="{{ $item->name }}" id="{{ $item->name }}" class="form--control nice-select">
                    <option selected disabled>Choose One</option>
                    @foreach ($item->validation->options as $innerItem)
                        <option value="{{ $innerItem }}">{{ $innerItem }}</option>
                    @endforeach
                </select>
                @error($item->name)
                    <span class="invalid-feedback d-block" role="alert">
                        <strong>{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        @elseif ($item->type == "file")
            <div class="col-lg-12 form-group">
                @include('admin.components.form.input',[
                    'label'     => $item->label,
                    'name'      => $item->name,
                    'type'      => $item->type,
                    // 'class'      => 'file-holder',
                    'value'     => old($item->name),
                ])
            </div>
        @elseif ($item->type == "text")
            <div class="col-lg-12 form-group">
                @include('admin.components.form.input',[
                    'label'     => $item->label,
                    'name'      => $item->name,
                    'type'      => $item->type,
                    'value'     => old($item->name),
                    'placeholder' => 'Enter ' . $item->label
                ])
            </div>
        @elseif ($item->type == 'number')
            <div class="col-lg-12 form-group">
                @include('admin.components.form.input', [
                    'label' => __($item->label),
                    'name' => $item->name,
                    'type' => 'text',
                    'value' => old($item->name),
                    'class' => 'number-input',
                    'placeholder' => 'Enter ' . $item->label,
                    'maxlength' => $item->validation->max ?? "11",
                    'minlength' => $item->validation->min ?? "9",
                ])
            </div>
        @elseif ($item->type == "textarea")
            <div class="col-lg-12 form-group">
                @include('admin.components.form.textarea',[
                    'label'     => $item->label,
                    'name'      => $item->name,
                    'value'     => old($item->name),
                    'placeholder' => 'Enter ' . $item->label
                ])
            </div>-
        @endif
    @endforeach
@endisset

