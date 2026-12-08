<x-filament::page>
    {{--
        Filament panels ship a compiled stylesheet, so Tailwind utilities written
        in this view are not part of it. Every layout rule below lives in the
        scoped block instead, so the page keeps its shape without a custom theme
        build step.
    --}}
    <style>
        .mra-stack { display: flex; flex-direction: column; gap: 1.5rem; }
        .mra-head { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 1rem; }
        .mra-title { font-size: 1.25rem; font-weight: 700; line-height: 1.3; margin: 0; }
        .mra-meta { font-size: .8125rem; margin: .2rem 0 0; color: color-mix(in srgb, currentColor 62%, transparent); }

        .mra-filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .9rem; }
        .mra-field { display: flex; flex-direction: column; gap: .35rem; width: 11rem; }
        .mra-label { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: color-mix(in srgb, currentColor 62%, transparent); }
        .mra-hint { font-size: .75rem; padding-bottom: .55rem; color: color-mix(in srgb, currentColor 62%, transparent); }

        .mra-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr)); gap: 1rem; }
        .mra-stat-label { font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: color-mix(in srgb, currentColor 62%, transparent); }
        .mra-stat-value { font-size: 1.5rem; font-weight: 700; line-height: 1.25; margin-top: .25rem; }
        .mra-stat-sub { font-size: .7rem; margin-top: .2rem; color: color-mix(in srgb, currentColor 55%, transparent); }

        .mra-scroll { overflow-x: auto; }
        .mra-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .mra-table th {
            text-align: left; white-space: nowrap; padding: .55rem .85rem;
            font-size: .7rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em;
            color: color-mix(in srgb, currentColor 62%, transparent);
            border-bottom: 1px solid color-mix(in srgb, currentColor 14%, transparent);
        }
        .mra-table td {
            padding: .7rem .85rem; vertical-align: top;
            border-bottom: 1px solid color-mix(in srgb, currentColor 9%, transparent);
        }
        .mra-table tbody tr:last-child td { border-bottom: 0; }
        .mra-table tbody tr:hover td { background: color-mix(in srgb, currentColor 4%, transparent); }
        .mra-table .mra-num { text-align: right; font-variant-numeric: tabular-nums; }
        .mra-strong { font-weight: 600; }
        .mra-sub { display: block; font-size: .7rem; color: color-mix(in srgb, currentColor 55%, transparent); }
        .mra-nowrap { white-space: nowrap; }
        /* Filament badges clip their label inside a narrow column, so the
           attendance state uses a plain pill that always shows in full. */
        .mra-pill {
            display: inline-flex; align-items: center; gap: .35rem; white-space: nowrap;
            padding: .1rem .55rem; border-radius: 9999px;
            font-size: .7rem; font-weight: 600;
            background: color-mix(in srgb, currentColor 9%, transparent);
        }
        .mra-pill::before { content: ''; width: .4rem; height: .4rem; border-radius: 9999px; background: #94a3b8; }
        .mra-pill-success::before { background: #22c55e; }
        .mra-pill-warning::before { background: #f59e0b; }
        .mra-pill-gray::before { background: #94a3b8; }
        .mra-empty { font-size: .875rem; padding: .35rem 0; color: color-mix(in srgb, currentColor 62%, transparent); }
    </style>

    @php
        $detail = $this->detail();

        $purposeLabels = [
            'pitching' => 'Pitching & onboarding',
            'training' => 'App training',
            'renewal' => 'Renewal',
            'feedback' => 'Feedback',
            'complaint' => 'Complaint',
            'other' => 'Other',
        ];

        $assignmentStatusLabels = [
            'pending' => 'Pending',
            'in_progress' => 'In progress',
            'done' => 'Done',
            'cancelled' => 'Cancelled',
        ];

        $leaveStatusLabels = [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ];

        $typeLabels = [
            'gp' => 'GP',
            'specialist' => 'Specialist',
            'diagnostic_center' => 'Diagnostic',
            'hospital' => 'Hospital',
        ];

        $typeColors = [
            'gp' => 'success',
            'specialist' => 'info',
            'diagnostic_center' => 'warning',
            'hospital' => 'primary',
        ];
    @endphp

    @if ($detail)
        @php
            $record = $detail['record'];
            $user = $detail['user'];
            $today = $detail['today_attendance'];
            $openAssignments = $detail['assignments']->whereIn('status', ['pending', 'in_progress'])->count();
        @endphp

        <div class="mra-stack">
            <div class="mra-head">
                <div>
                    <h2 class="mra-title">{{ $user?->name ?? 'MR' }}</h2>
                    <p class="mra-meta">
                        {{ $record->employee_code ?? '—' }}
                        &middot; {{ $record->territory_zone ?? '—' }}
                        &middot; HQ {{ $record->headquarters_city ?? '—' }}
                        &middot; {{ $record->user?->mobile ?? '—' }}
                    </p>
                </div>
                <x-filament::button color="gray" size="sm" wire:click="$set('mr', null)" icon="heroicon-m-arrow-left">
                    All MRs
                </x-filament::button>
            </div>

            <div class="mra-stats">
                <x-filament::card>
                    <div class="mra-stat-label">Today</div>
                    <div class="mra-stat-value">{{ $today?->check_in_at ? 'Checked in' : 'Not marked' }}</div>
                    <div class="mra-stat-sub">
                        @if ($today?->check_in_at)
                            {{ $today->check_in_at->format('h:i A') }}
                            {{ $today->check_out_at ? '→ '.$today->check_out_at->format('h:i A') : '→ still on duty' }}
                        @else
                            No check-in recorded
                        @endif
                    </div>
                </x-filament::card>
                <x-filament::card>
                    <div class="mra-stat-label">Visits in range</div>
                    <div class="mra-stat-value">{{ $detail['visits_count'] }}</div>
                    <div class="mra-stat-sub">Daily target {{ $record->daily_visit_target }}</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="mra-stat-label">Days attended</div>
                    <div class="mra-stat-value">{{ $detail['attendance_count'] }}</div>
                    <div class="mra-stat-sub">In selected range</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="mra-stat-label">Open assignments</div>
                    <div class="mra-stat-value">{{ $openAssignments }}</div>
                    <div class="mra-stat-sub">Assigned by admin</div>
                </x-filament::card>
            </div>

            <x-filament::section heading="Recent visits" description="Last 15 visits logged by this MR.">
                @if ($detail['visits']->isEmpty())
                    <p class="mra-empty">No visits logged yet.</p>
                @else
                    <div class="mra-scroll">
                        <table class="mra-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Doctor / Hospital</th>
                                    <th>Purpose</th>
                                    <th>Follow-up</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($detail['visits'] as $visit)
                                    <tr>
                                        <td class="mra-nowrap">{{ $visit->visit_date?->format('d M Y') }}</td>
                                        <td>
                                            <x-filament::badge :color="$typeColors[$visit->doctor_type] ?? 'gray'">
                                                {{ $typeLabels[$visit->doctor_type] ?? $visit->doctor_type }}
                                            </x-filament::badge>
                                        </td>
                                        <td>{{ $visit->targetName() }}</td>
                                        <td>{{ $purposeLabels[$visit->visit_purpose] ?? \Illuminate\Support\Str::headline((string) $visit->visit_purpose) }}</td>
                                        <td class="mra-nowrap">{{ $visit->follow_up_date?->format('d M Y') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>

            <x-filament::section heading="Assignments" description="Work assigned to this MR by the admin team.">
                @if ($detail['assignments']->isEmpty())
                    <p class="mra-empty">Nothing assigned to this MR.</p>
                @else
                    <div class="mra-scroll">
                        <table class="mra-table">
                            <thead>
                                <tr>
                                    <th>Assignment</th>
                                    <th>Target</th>
                                    <th>Status</th>
                                    <th>Due</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($detail['assignments'] as $assignment)
                                    <tr>
                                        <td>
                                            <span class="mra-strong">{{ $assignment->title }}</span>
                                            <span class="mra-sub">{{ $purposeLabels[$assignment->purpose] ?? \Illuminate\Support\Str::headline((string) $assignment->purpose) }}</span>
                                        </td>
                                        <td>{{ $assignment->targetName() }}</td>
                                        <td>
                                            <x-filament::badge :color="match ($assignment->status) {
                                                'done' => 'success',
                                                'in_progress' => 'info',
                                                'cancelled' => 'gray',
                                                default => 'warning',
                                            }">
                                                {{ $assignmentStatusLabels[$assignment->status] ?? $assignment->status }}
                                            </x-filament::badge>
                                        </td>
                                        <td class="mra-nowrap">{{ $assignment->due_date?->format('d M Y') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>

            <x-filament::section heading="Doctors onboarded" description="GP, specialists, diagnostic centres and hospitals added by this MR.">
                @if ($detail['onboarded']->isEmpty())
                    <p class="mra-empty">No doctor onboarded by this MR.</p>
                @else
                    <div class="mra-scroll">
                        <table class="mra-table">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Name</th>
                                    <th>Details</th>
                                    <th>Mobile</th>
                                    <th>Onboarded</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($detail['onboarded'] as $item)
                                    <tr>
                                        <td><x-filament::badge>{{ $item['type'] }}</x-filament::badge></td>
                                        <td class="mra-strong">{{ $item['name'] ?? '—' }}</td>
                                        <td>{{ $item['detail'] ?? '—' }}</td>
                                        <td class="mra-nowrap">{{ $item['mobile'] ?? '—' }}</td>
                                        <td class="mra-nowrap">{{ $item['created_at']?->format('d M Y') ?? '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>

            <x-filament::section heading="Leave history" description="Last 10 leave requests.">
                @if ($detail['leaves']->isEmpty())
                    <p class="mra-empty">No leave applied.</p>
                @else
                    <div class="mra-scroll">
                        <table class="mra-table">
                            <thead>
                                <tr>
                                    <th>From</th>
                                    <th>To</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($detail['leaves'] as $leave)
                                    <tr>
                                        <td class="mra-nowrap">{{ $leave->start_date?->format('d M Y') }}</td>
                                        <td class="mra-nowrap">{{ $leave->end_date?->format('d M Y') }}</td>
                                        <td>{{ \Illuminate\Support\Str::limit((string) $leave->reason, 70) }}</td>
                                        <td>
                                            <x-filament::badge :color="match ($leave->status) {
                                                'approved' => 'success',
                                                'rejected' => 'danger',
                                                default => 'warning',
                                            }">
                                                {{ $leaveStatusLabels[$leave->status] ?? $leave->status }}
                                            </x-filament::badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        </div>
    @else
        @php
            $summary = $this->summary();
            $rows = $this->rows();
        @endphp

        <div class="mra-stack">
            <div class="mra-filters">
                <div class="mra-field">
                    <label class="mra-label" for="mr-activity-from">From</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="mr-activity-from" type="date" wire:model.live="from" />
                    </x-filament::input.wrapper>
                </div>
                <div class="mra-field">
                    <label class="mra-label" for="mr-activity-to">Until</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="mr-activity-to" type="date" wire:model.live="to" />
                    </x-filament::input.wrapper>
                </div>
                <div class="mra-hint">
                    {{ number_format($summary['expected_visits']) }} visits expected from the team in this range.
                </div>
            </div>

            <div class="mra-stats">
                <x-filament::card>
                    <div class="mra-stat-label">Active MRs</div>
                    <div class="mra-stat-value">{{ $summary['active_mrs'] }}</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="mra-stat-label">Checked in today</div>
                    <div class="mra-stat-value">{{ $summary['checked_in_today'] }} / {{ $summary['active_mrs'] }}</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="mra-stat-label">Visits today</div>
                    <div class="mra-stat-value">{{ $summary['visits_today'] }}</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="mra-stat-label">Target achievement</div>
                    <div class="mra-stat-value">{{ $summary['achievement'] }}%</div>
                    <div class="mra-stat-sub">{{ number_format($summary['visits_range']) }} visits in range</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="mra-stat-label">Doctors onboarded</div>
                    <div class="mra-stat-value">{{ $summary['onboarded_range'] }}</div>
                    <div class="mra-stat-sub">In selected range</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="mra-stat-label">Open assignments</div>
                    <div class="mra-stat-value">{{ $summary['open_assignments'] }}</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="mra-stat-label">Pending leaves</div>
                    <div class="mra-stat-value">{{ $summary['pending_leaves'] }}</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="mra-stat-label">Visits in range</div>
                    <div class="mra-stat-value">{{ number_format($summary['visits_range']) }}</div>
                </x-filament::card>
            </div>

            <x-filament::section heading="Field team" description="Open an MR for the day-by-day drill-down.">
                @if ($rows->isEmpty())
                    <p class="mra-empty">No active MR representative yet.</p>
                @else
                    <div class="mra-scroll">
                        <table class="mra-table">
                            <thead>
                                <tr>
                                    <th>MR</th>
                                    <th>Territory</th>
                                    <th>Today</th>
                                    <th class="mra-num">Visits today</th>
                                    <th class="mra-num">Visits in range</th>
                                    <th class="mra-num">Onboarded</th>
                                    <th class="mra-num">Open</th>
                                    <th>Last visit</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($rows as $row)
                                    <tr>
                                        <td>
                                            <span class="mra-strong">{{ $row['name'] }}</span>
                                            <span class="mra-sub">{{ $row['employee_code'] ?? '—' }}</span>
                                        </td>
                                        <td>{{ $row['territory'] ?? '—' }}</td>
                                        <td class="mra-nowrap">
                                            <span @class([
                                                'mra-pill',
                                                'mra-pill-success' => $row['status'] === 'Checked in',
                                                'mra-pill-gray' => $row['status'] === 'Checked out',
                                                'mra-pill-warning' => ! in_array($row['status'], ['Checked in', 'Checked out'], true),
                                            ])>{{ $row['status'] }}</span>
                                            @if ($row['check_in'])
                                                <span class="mra-sub">{{ $row['check_in'] }}</span>
                                            @endif
                                        </td>
                                        <td class="mra-num">{{ $row['visits_today'] }} / {{ $row['daily_target'] }}</td>
                                        <td class="mra-num">{{ number_format($row['visits_range']) }}</td>
                                        <td class="mra-num">{{ number_format($row['onboarded']) }}</td>
                                        <td class="mra-num">
                                            {{ $row['open_assignments'] }}
                                            @if ($row['pending_leaves'])
                                                <span class="mra-sub">{{ $row['pending_leaves'] }} leave pending</span>
                                            @endif
                                        </td>
                                        <td class="mra-nowrap">
                                            {{ $row['last_visit'] ? \Illuminate\Support\Carbon::parse($row['last_visit'])->format('d M Y') : '—' }}
                                        </td>
                                        <td class="mra-nowrap">
                                            <x-filament::link tag="a" :href="$this->getUrl().'?mr='.$row['user_id']">
                                                Open
                                            </x-filament::link>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::section>
        </div>
    @endif
</x-filament::page>
