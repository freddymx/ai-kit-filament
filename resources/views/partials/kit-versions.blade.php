@php
    /** @var list<array{name: string, package: string|null, version: string}> $versions */
@endphp

<div class="overflow-x-auto text-sm">
    <table class="w-full text-left">
        <thead>
            <tr class="border-b border-gray-200 dark:border-white/10">
                <th class="px-2 py-1">Component</th>
                <th class="px-2 py-1">Version</th>
                <th class="px-2 py-1">Package</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($versions as $row)
                <tr>
                    <td class="px-2 py-1">{{ $row['name'] }}</td>
                    <td class="px-2 py-1 font-mono text-xs">{{ $row['version'] }}</td>
                    <td class="px-2 py-1 text-xs text-gray-500">{{ $row['package'] ?? 'environment' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
