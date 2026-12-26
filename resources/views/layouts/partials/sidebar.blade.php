@php
    $settingsLinks = [
        ['can' => 'areas.manage', 'route' => 'settings.areas.index', 'label' => __('settings.areas'), 'match' => 'settings.areas.*', 'icon' => 'bi-geo-alt'],
        ['can' => 'facilities.manage', 'route' => 'settings.facilities.index', 'label' => __('settings.clinics'), 'match' => 'settings.facilities.*', 'icon' => 'bi-hospital'],
        ['can' => 'partners.manage', 'route' => 'settings.partners.index', 'label' => __('settings.partners'), 'match' => 'settings.partners.*', 'icon' => 'bi-building'],
        ['can' => 'organisations.manage', 'route' => 'settings.organisations.index', 'label' => __('settings.organisations'), 'match' => 'settings.organisations.*', 'icon' => 'bi-buildings'],
        ['can' => 'organisations.manage', 'route' => 'settings.pricing.edit', 'label' => __('settings.pricing'), 'match' => 'settings.pricing.*', 'icon' => 'bi-cash-coin'],
        ['can' => 'organisations.manage', 'route' => 'settings.usage.index', 'label' => __('settings.usage_report'), 'match' => 'settings.usage.*', 'icon' => 'bi-clipboard-data'],
        ['can' => 'roles.manage', 'route' => 'settings.roles.index', 'label' => __('settings.roles'), 'match' => 'settings.roles.*', 'icon' => 'bi-shield-lock'],
        ['can' => 'languages.manage', 'route' => 'settings.languages.index', 'label' => __('settings.languages'), 'match' => 'settings.languages.*', 'icon' => 'bi-translate'],
        ['can' => 'settings.manage', 'route' => 'settings.consent.index', 'label' => __('settings.consent'), 'match' => 'settings.consent.*', 'icon' => 'bi-file-earmark-check'],
        ['can' => 'settings.manage', 'route' => 'settings.website.edit', 'label' => __('settings.website'), 'match' => 'settings.website.*', 'icon' => 'bi-globe'],
        ['can' => 'settings.manage', 'route' => 'settings.mail.edit', 'label' => __('settings.mail'), 'match' => 'settings.mail.*', 'icon' => 'bi-envelope-at'],
        ['can' => 'settings.manage', 'route' => 'settings.members.index', 'label' => __('settings.members'), 'match' => 'settings.members.*', 'icon' => 'bi-person-badge'],
        ['can' => 'settings.manage', 'route' => 'settings.posts.index', 'label' => __('settings.posts'), 'match' => 'settings.posts.*', 'icon' => 'bi-newspaper'],
        ['can' => 'settings.manage', 'route' => 'settings.jobs.index', 'label' => __('settings.jobs'), 'match' => 'settings.jobs.*', 'icon' => 'bi-briefcase'],
        ['can' => 'settings.manage', 'route' => 'settings.system.index', 'label' => __('settings.system'), 'match' => 'settings.system.*', 'icon' => 'bi-sliders'],
        ['can' => 'lookups.manage', 'route' => 'settings.lookups.index', 'label' => __('settings.lookups'), 'match' => 'settings.lookups.*', 'icon' => 'bi-list-ul'],
        ['can' => 'schedule_templates.manage', 'route' => 'settings.schedules.index', 'label' => __('settings.schedules'), 'match' => 'settings.schedules.*', 'icon' => 'bi-calendar2-week'],
        ['can' => 'message_templates.manage', 'route' => 'settings.messages.index', 'label' => __('settings.messages'), 'match' => 'settings.messages.*', 'icon' => 'bi-chat-dots'],
        ['can' => 'message_templates.manage', 'route' => 'settings.tips.index', 'label' => __('settings.tips'), 'match' => 'settings.tips.*', 'icon' => 'bi-lightbulb'],
    ];
    $showSettings = collect($settingsLinks)->contains(fn ($link) => auth()->user()?->can($link['can']) || auth()->user()?->can('lookups.approve_clinical') && str_contains($link['route'], 'lookups') || auth()->user()?->can('schedule_templates.approve') && str_contains($link['route'], 'schedules') || auth()->user()?->can('message_templates.approve') && (str_contains($link['route'], 'messages') || str_contains($link['route'], 'tips')) || auth()->user()?->can('lookups.approve_clinical') && str_contains($link['route'], 'consent'));
@endphp
<aside class="app-sidebar shadow" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="brand-link">
            @if (! empty($branding['logo_path']))
                <img src="{{ asset('storage/'.$branding['logo_path']) }}" alt="{{ $branding['app_name'] ?? config('app.name') }}" class="brand-image opacity-75 shadow" style="max-height: 33px;">
            @endif
            <span class="brand-text">{{ $branding['app_name'] ?? config('app.name') }}</span>
        </a>
    </div>
    <div class="sidebar-wrapper">
        <nav class="mt-2" aria-label="{{ __('layout.dashboard') }}">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false">
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-speedometer"></i>
                        <p>{{ __('layout.dashboard') }}</p>
                    </a>
                </li>
                @can('mothers.view')
                    <li class="nav-item">
                        <a href="{{ route('mothers.index') }}" class="nav-link {{ request()->routeIs('mothers.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-heart-pulse"></i>
                            <p>{{ auth()->user()?->hasRoleName(\App\Enums\RoleName::Midwife) ? __('mothers.my_mothers') : __('mothers.mothers') }}</p>
                        </a>
                    </li>
                @endcan
                @can('visits.view')
                    <li class="nav-item">
                        <a href="{{ route('schedules.worklist') }}" class="nav-link {{ request()->routeIs('schedules.worklist') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-calendar-check"></i>
                            <p>{{ __('schedule.worklist') }}</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('visits.index') }}" class="nav-link {{ request()->routeIs('visits.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-clipboard2-pulse"></i>
                            <p>{{ __('visits.visits') }}</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('referrals.index') }}" class="nav-link {{ request()->routeIs('referrals.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-hospital"></i>
                            <p>{{ __('visits.referrals') }}</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('followups.index') }}" class="nav-link {{ request()->routeIs('followups.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-telephone"></i>
                            <p>{{ __('visits.followups') }}</p>
                        </a>
                    </li>
                @endcan
                @can('schedule_templates.manage')
                    <li class="nav-item">
                        <a href="{{ route('schedules.pending') }}" class="nav-link {{ request()->routeIs('schedules.pending') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-hourglass"></i>
                            <p>{{ __('schedule.pending') }}</p>
                        </a>
                    </li>
                @endcan
                @can('messages.view_log')
                    <li class="nav-item">
                        <a href="{{ route('sms.index') }}" class="nav-link {{ request()->routeIs('sms.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-chat-dots"></i>
                            <p>{{ __('sms.log') }}</p>
                        </a>
                    </li>
                @endcan
                @can('babies.view')
                    <li class="nav-item">
                        <a href="{{ route('babies.index') }}" class="nav-link {{ request()->routeIs('babies.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-emoji-smile"></i>
                            <p>{{ __('babies.babies') }}</p>
                        </a>
                    </li>
                @endcan
                @can('users.view')
                    <li class="nav-item">
                        <a href="{{ route('staff.index') }}" class="nav-link {{ request()->routeIs('staff.index') || request()->routeIs('staff.show') || request()->routeIs('staff.create') || request()->routeIs('staff.edit') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-people"></i>
                            <p>{{ __('layout.staff') }}</p>
                        </a>
                    </li>
                @endcan
                @if (auth()->user()?->can('reports.view_identifiable') || auth()->user()?->can('reports.view_aggregate'))
                    <li class="nav-item">
                        <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-bar-chart"></i>
                            <p>{{ __('reports.reports') }}</p>
                        </a>
                    </li>
                @endif
                @can('sync_conflicts.resolve')
                    <li class="nav-item">
                        <a href="{{ route('sync-conflicts.index') }}" class="nav-link {{ request()->routeIs('sync-conflicts.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-arrow-left-right"></i>
                            <p>{{ __('layout.sync_conflicts') }}</p>
                        </a>
                    </li>
                @endcan
                @can('audit.view')
                    <li class="nav-item">
                        <a href="{{ route('audit.index') }}" class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-journal-text"></i>
                            <p>{{ __('reports.audit') }}</p>
                        </a>
                    </li>
                @endcan
                @can('viewAny', \App\Models\ContactMessage::class)
                    <li class="nav-item {{ request()->routeIs('contact-messages.*') ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ request()->routeIs('contact-messages.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-envelope"></i>
                            <p>
                                {{ __('landing.admin_mailbox') }}
                                @if (($unreadContactMessages ?? 0) > 0)
                                    <span class="badge text-bg-primary ms-1">{{ $unreadContactMessages }}</span>
                                @endif
                                <i class="nav-arrow bi bi-chevron-right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="{{ route('contact-messages.index') }}" class="nav-link {{ request()->routeIs('contact-messages.index') || request()->routeIs('contact-messages.show') || request()->routeIs('contact-messages.compose') || request()->routeIs('contact-messages.sent.show') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-inbox"></i>
                                    <p>
                                        {{ __('landing.admin_inbox') }}
                                        @if (($unreadContactMessages ?? 0) > 0)
                                            <span class="badge text-bg-primary ms-1">{{ $unreadContactMessages }}</span>
                                        @endif
                                    </p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('contact-messages.create') }}" class="nav-link {{ request()->routeIs('contact-messages.create') ? 'active' : '' }}">
                                    <i class="nav-icon bi bi-pencil-square"></i>
                                    <p>{{ __('landing.admin_compose') }}</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                @endcan
                @can('staff_documents.verify')
                    <li class="nav-item">
                        <a href="{{ route('staff.expiring') }}" class="nav-link {{ request()->routeIs('staff.expiring') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-file-earmark-text"></i>
                            <p>{{ __('layout.expiring_documents') }}</p>
                        </a>
                    </li>
                @endcan
                <li class="nav-item">
                    <a href="{{ route('profile.show') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                        <i class="nav-icon bi bi-person"></i>
                        <p>{{ __('layout.my_profile') }}</p>
                    </a>
                </li>
                @if ($showSettings)
                    <li class="nav-item {{ request()->routeIs('settings.*') ? 'menu-open' : '' }}" data-sidebar-link="settings">
                        <a href="#" class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}">
                            <i class="nav-icon bi bi-gear"></i>
                            <p>
                                {{ __('layout.settings') }}
                                <i class="nav-arrow bi bi-chevron-right"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            @foreach ($settingsLinks as $link)
                                @php
                                    $allowed = auth()->user()?->can($link['can'])
                                        || ($link['route'] === 'settings.lookups.index' && auth()->user()?->can('lookups.approve_clinical'))
                                        || ($link['route'] === 'settings.schedules.index' && auth()->user()?->can('schedule_templates.approve'))
                                        || (in_array($link['route'], ['settings.messages.index', 'settings.tips.index'], true) && auth()->user()?->can('message_templates.approve'))
                                        || ($link['route'] === 'settings.consent.index' && auth()->user()?->can('lookups.approve_clinical'));
                                @endphp
                                @if ($allowed)
                                    <li class="nav-item">
                                        <a href="{{ route($link['route']) }}" class="nav-link {{ request()->routeIs($link['match']) ? 'active' : '' }}">
                                            <i class="nav-icon bi {{ $link['icon'] }}"></i>
                                            <p>{{ $link['label'] }}</p>
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </li>
                @endif
            </ul>
        </nav>
    </div>
</aside>
