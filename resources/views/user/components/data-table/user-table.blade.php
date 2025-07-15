<table class="custom-table user-search-table">
    <thead>
        <tr>
            <th>{{ __('User Name') }}</th>
            <th>{{ __('Refer Code') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($refer_users ?? [] as $item)
            <tr>
                <td>{{ $item->user->fullname }}</td>
                <td>{{ $item->user->refer_code }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="2">
                    <div class="alert alert-primary text-center w-100" style="margin-top: 37.5px">{{ __('No data found!') }}
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
