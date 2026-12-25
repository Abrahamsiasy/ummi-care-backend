<li class="list-group-item">
    <strong>{{ $node->name }}</strong>
    <span class="text-body-secondary">({{ $node->level->value }})</span>
    · {{ __('settings.clinics_count') }}: {{ $areaService->clinicCount($node) }}
    · {{ __('settings.mothers_count') }}: {{ $areaService->motherCount($node) }}
    @if ($node->children->isNotEmpty())
        <ul class="list-group mt-2">
            @foreach ($node->children as $child)
                @include('settings.areas.node', ['node' => $child->load('children.children.children'), 'areaService' => $areaService])
            @endforeach
        </ul>
    @endif
</li>
