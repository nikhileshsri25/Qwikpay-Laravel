<table class="custom-table user-search-table">
    <thead>
        <tr>
            <th>{{ __("User Name") }}</th>
            <th>{{ __("Refer Code") }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($refer_users ?? [] as $item)
            <tr>
                <td>{{ $item->user->fullname }}</td>
                <td>{{ $item->user->refer_code }}</td>
            </tr>
        @empty
            <td colspan="100%" class="text-center">{{ __("No data found!") }}</td>
        @endforelse
    </tbody>
</table>
