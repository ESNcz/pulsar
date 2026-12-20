@php($changes = $getState() ?? [])
<table class="w-full text-left text-sm">
    <thead>
        <tr class="text-gray-500 dark:text-gray-400">
            <th class="py-1.5 pe-4 font-medium">Field</th>
            <th class="py-1.5 pe-4 font-medium">Before</th>
            <th class="py-1.5 font-medium">After</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
        @foreach ($changes as $field => $change)
            <tr class="align-top">
                <td class="py-1.5 pe-4 font-medium text-gray-950 dark:text-white">{{ $field }}</td>
                <td class="py-1.5 pe-4 break-all text-gray-500 dark:text-gray-400">{{ $change['old'] }}</td>
                <td class="py-1.5 break-all text-gray-950 dark:text-white">{{ $change['new'] }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
