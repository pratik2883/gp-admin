<x-filament::page>
    {{--
        The panel ships a compiled stylesheet, so the Tailwind utilities used in
        this view are not part of it. All layout lives in the scoped block below
        instead, which keeps the page intact without a custom theme build.
    --}}
    <style>
        .od-stack { display: flex; flex-direction: column; gap: 1.5rem; }
        .od-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); gap: 1rem; align-items: end; }
        .od-field { display: flex; flex-direction: column; gap: .35rem; }
        .od-label { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: color-mix(in srgb, currentColor 62%, transparent); }

        .od-chips { display: flex; flex-wrap: wrap; gap: .5rem; }
        .od-chip {
            display: inline-flex; align-items: center; gap: .35rem;
            padding: .15rem .6rem; border-radius: 9999px;
            font-size: .75rem; font-weight: 600; white-space: nowrap;
            background: color-mix(in srgb, currentColor 8%, transparent);
        }
        .od-chip-count { font-variant-numeric: tabular-nums; color: color-mix(in srgb, currentColor 62%, transparent); }

        /* Filament badges clip their label inside a narrow column, so the type
           uses a pill that always shows in full. */
        .od-pill {
            display: inline-flex; align-items: center; gap: .35rem; white-space: nowrap;
            padding: .1rem .55rem; border-radius: 9999px;
            font-size: .7rem; font-weight: 600;
            background: color-mix(in srgb, currentColor 9%, transparent);
        }
        .od-pill::before { content: ''; width: .4rem; height: .4rem; border-radius: 9999px; background: #94a3b8; }
        .od-pill-gp::before { background: #22c55e; }
        .od-pill-specialist::before { background: #3b82f6; }
        .od-pill-diagnostic::before { background: #f59e0b; }
        .od-pill-hospital::before { background: #a855f7; }

        .od-scroll { overflow-x: auto; }
        .od-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .od-table th {
            text-align: left; white-space: nowrap; padding: .55rem .85rem;
            font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em;
            color: color-mix(in srgb, currentColor 62%, transparent);
            border-bottom: 1px solid color-mix(in srgb, currentColor 14%, transparent);
        }
        .od-table td {
            padding: .65rem .85rem; vertical-align: middle;
            border-bottom: 1px solid color-mix(in srgb, currentColor 9%, transparent);
        }
        .od-table tbody tr:last-child td { border-bottom: 0; }
        .od-table tbody tr:hover td { background: color-mix(in srgb, currentColor 4%, transparent); }
        .od-nowrap { white-space: nowrap; }
        .od-strong { font-weight: 600; }
        .od-sub { display: block; font-size: .7rem; color: color-mix(in srgb, currentColor 55%, transparent); }
        .od-empty { font-size: .875rem; padding: .35rem 0; color: color-mix(in srgb, currentColor 62%, transparent); }
        .od-reassign { display: flex; align-items: center; gap: .4rem; min-width: 11.5rem; }
        .od-reassign > .fi-input-wrp, .od-reassign > div:first-child { flex: 1 1 auto; min-width: 8.5rem; }
    </style>

    @php
        $rows = $this->rows();
        $mrs = $this->mrOptions();
        $types = [
            '' => 'All types',
            'gp' => 'GP',
            'specialist' => 'Specialist',
            'diagnostic_center' => 'Diagnostic Center',
            'hospital' => 'Hospital',
        ];

        $typeColors = [
            'GP' => 'success',
            'Specialist' => 'info',
            'Diagnostic' => 'warning',
            'Hospital' => 'primary',
        ];

        $counts = $rows->countBy('type');
    @endphp

    <div class="od-stack">
        <div class="od-filters">
            <div class="od-field">
                <label class="od-label" for="od-mr">MR</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="od-mr" wire:model.live="mrFilter">
                        <option value="">All MRs</option>
                        @foreach ($mrs as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div class="od-field">
                <label class="od-label" for="od-type">Type</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="od-type" wire:model.live="typeFilter">
                        @foreach ($types as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
            <div class="od-field">
                <label class="od-label" for="od-search">Search name or mobile</label>
                <x-filament::input.wrapper>
                    <x-filament::input
                        id="od-search"
                        type="text"
                        wire:model.live.debounce.400ms="search"
                        placeholder="e.g. Patil / 98..." />
                </x-filament::input.wrapper>
            </div>
        </div>

        <div class="od-chips">
            <span class="od-chip">Total <span class="od-chip-count">{{ $rows->count() }}</span></span>
            @foreach (['GP', 'Specialist', 'Diagnostic', 'Hospital'] as $type)
                <span class="od-chip">
                    {{ $type }}
                    <span class="od-chip-count">{{ $counts[$type] ?? 0 }}</span>
                </span>
            @endforeach
        </div>

        <x-filament::section
            heading="Field registrations"
            description="Pick another MR on a row and save to re-attribute that onboarding.">
            @if ($rows->isEmpty())
                <p class="od-empty">No doctor onboarded by an MR matches these filters.</p>
            @else
                <div class="od-scroll">
                    <table class="od-table">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Name</th>
                                <th>Details</th>
                                <th>Area</th>
                                <th>Onboarded by</th>
                                <th>Date</th>
                                <th>Re-assign</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr wire:key="od-{{ $row['key'] }}">
                                    <td>
                                        <span @class([
                                            'od-pill',
                                            'od-pill-gp' => $row['type'] === 'GP',
                                            'od-pill-specialist' => $row['type'] === 'Specialist',
                                            'od-pill-diagnostic' => $row['type'] === 'Diagnostic',
                                            'od-pill-hospital' => $row['type'] === 'Hospital',
                                        ])>{{ $row['type'] }}</span>
                                    </td>
                                    <td>
                                        <span class="od-strong">{{ $row['name'] ?? '—' }}</span>
                                        @if ($row['mobile'])
                                            <span class="od-sub">{{ $row['mobile'] }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $row['detail'] ?? '—' }}</td>
                                    <td>{{ $row['city'] ?? '—' }}</td>
                                    <td class="od-nowrap">{{ $row['mr_name'] ?? '—' }}</td>
                                    <td class="od-nowrap">{{ $row['created_at']?->format('d M Y') ?? '—' }}</td>
                                    <td>
                                        <div class="od-reassign">
                                            <x-filament::input.wrapper>
                                                <x-filament::input.select wire:model="reassign.{{ $row['key'] }}">
                                                    <option value="">Select MR</option>
                                                    @foreach ($mrs as $id => $name)
                                                        <option value="{{ $id }}">{{ $name }}</option>
                                                    @endforeach
                                                </x-filament::input.select>
                                            </x-filament::input.wrapper>
                                            <x-filament::icon-button
                                                size="sm"
                                                color="primary"
                                                icon="heroicon-m-check"
                                                label="Save"
                                                tooltip="Save re-assignment"
                                                wire:click="saveReassign('{{ $row['key'] }}')" />
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament::page>
