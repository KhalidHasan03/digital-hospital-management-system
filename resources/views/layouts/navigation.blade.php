<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    @can('patients.view')
                    <x-nav-link :href="route('patients.index')" :active="request()->routeIs('patients.*')">
                        {{ __('Patients') }}
                    </x-nav-link>
                    @endcan
                    @can('appointments.view')
                    <x-nav-link :href="route('appointments.index')" :active="request()->routeIs('appointments.*')">
                        {{ __('Appointments') }}
                    </x-nav-link>
                    @endcan
                    @can('opd.view')
                    <x-nav-link :href="route('opd.visits.index')" :active="request()->routeIs('opd.*')">
                        {{ __('OPD') }}
                    </x-nav-link>
                    @endcan
                    @can('ipd.view')
                    <x-nav-link :href="route('ipd.admissions.index')" :active="request()->routeIs('ipd.*')">
                        {{ __('IPD') }}
                    </x-nav-link>
                    @endcan
                    @can('beds.view')
                    <x-nav-link :href="route('beds.status')" :active="request()->routeIs('beds.*')">
                        {{ __('Beds') }}
                    </x-nav-link>
                    @endcan
                    @can('pharmacy.view')
                    <x-nav-link :href="route('pharmacy.medicines.index')" :active="request()->routeIs('pharmacy.*')">
                        {{ __('Pharmacy') }}
                    </x-nav-link>
                    @endcan
                    @can('pathology.view')
                    <x-nav-link :href="route('pathology.bills.index')" :active="request()->routeIs('pathology.*')">
                        {{ __('Pathology') }}
                    </x-nav-link>
                    @endcan
                    @can('radiology.view')
                    <x-nav-link :href="route('radiology.bills.index')" :active="request()->routeIs('radiology.*')">
                        {{ __('Radiology') }}
                    </x-nav-link>
                    @endcan

                    @can('blood-bank.view')
                    <x-nav-link :href="route('blood-bank.index')" :active="request()->routeIs('blood-bank.*')">
                        {{ __('Blood Bank') }}
                    </x-nav-link>
                    @endcan

                    @can('reports.view')
                    <x-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')">
                        {{ __('Reports') }}
                    </x-nav-link>
                    @endcan
                    @can('front-office.view')
                    <x-nav-link :href="route('front-office.visitors.index')" :active="request()->routeIs('front-office.*')">
                        {{ __('Front Office') }}
                    </x-nav-link>
                    @endcan

                    @can('hr.view')
                    <x-nav-link :href="route('hr.attendance.index')" :active="request()->routeIs('hr.*')">
                        {{ __('HR') }}
                    </x-nav-link>
                    @endcan

                    @can('finance.view')
                    <x-nav-link :href="route('finance.income.index')" :active="request()->routeIs('finance.*')">
                        {{ __('Finance') }}
                    </x-nav-link>
                    @endcan

                    @can('ambulance.view')
                    <x-nav-link :href="route('ambulance.index')" :active="request()->routeIs('ambulance.*')">
                        {{ __('Ambulance') }}
                    </x-nav-link>
                    @endcan

                    @can('vital.view')
                    <x-nav-link :href="route('vital.index')" :active="request()->routeIs('vital.*')">
                        {{ __('Birth / Death') }}
                    </x-nav-link>
                    @endcan

                    @can('referral.view')
                    <x-nav-link :href="route('referrals.index')" :active="request()->routeIs('referrals.*')">
                        {{ __('Referrals') }}
                    </x-nav-link>
                    @endcan
                    @can('billing.view')
                    <x-nav-link :href="route('billing.invoices.index')" :active="request()->routeIs('billing.*')">
                        {{ __('Billing') }}
                    </x-nav-link>
                    @endcan
                    @can('staff.view')
                    <x-nav-link :href="route('staff.index')" :active="request()->routeIs('staff.*')">
                        {{ __('Staff') }}
                    </x-nav-link>
                    @endcan
                    @can('settings.view')
                    <x-nav-link :href="route('masters.index')" :active="request()->routeIs('masters.*')">
                        {{ __('Masters') }}
                    </x-nav-link>
                    @endcan
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                @php($activeBranch = app(\App\Support\BranchContext::class)->current())
                @if($activeBranch)
                    <a href="{{ route('branches.select') }}" class="me-4 inline-flex items-center rounded-md border border-gray-200 bg-gray-50 px-3 py-2 text-xs font-medium text-gray-700 hover:bg-gray-100">
                        {{ $activeBranch->code }}
                    </a>
                @endif
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('branches.select')">
                            {{ __('Switch Branch') }}
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            @can('patients.view')
            <x-responsive-nav-link :href="route('patients.index')" :active="request()->routeIs('patients.*')">
                {{ __('Patients') }}
            </x-responsive-nav-link>
            @endcan
            @can('appointments.view')
            <x-responsive-nav-link :href="route('appointments.index')" :active="request()->routeIs('appointments.*')">
                {{ __('Appointments') }}
            </x-responsive-nav-link>
            @endcan
            @can('opd.view')
            <x-responsive-nav-link :href="route('opd.visits.index')" :active="request()->routeIs('opd.*')">
                {{ __('OPD') }}
            </x-responsive-nav-link>
            @endcan
            @can('ipd.view')
            <x-responsive-nav-link :href="route('ipd.admissions.index')" :active="request()->routeIs('ipd.*')">
                {{ __('IPD') }}
            </x-responsive-nav-link>
            @endcan
            @can('beds.view')
            <x-responsive-nav-link :href="route('beds.status')" :active="request()->routeIs('beds.*')">
                {{ __('Beds') }}
            </x-responsive-nav-link>
            @endcan
            @can('pharmacy.view')
            <x-responsive-nav-link :href="route('pharmacy.medicines.index')" :active="request()->routeIs('pharmacy.*')">
                {{ __('Pharmacy') }}
            </x-responsive-nav-link>
            @endcan
            @can('pathology.view')
            <x-responsive-nav-link :href="route('pathology.bills.index')" :active="request()->routeIs('pathology.*')">
                {{ __('Pathology') }}
            </x-responsive-nav-link>
            @endcan
            @can('radiology.view')
            <x-responsive-nav-link :href="route('radiology.bills.index')" :active="request()->routeIs('radiology.*')">
                {{ __('Radiology') }}
            </x-responsive-nav-link>
            @endcan

            @can('blood-bank.view')
            <x-responsive-nav-link :href="route('blood-bank.index')" :active="request()->routeIs('blood-bank.*')">
                {{ __('Blood Bank') }}
            </x-responsive-nav-link>
            @endcan

            @can('reports.view')
            <x-responsive-nav-link :href="route('reports.index')" :active="request()->routeIs('reports.*')">
                {{ __('Reports') }}
            </x-responsive-nav-link>
            @endcan
            @can('front-office.view')
            <x-responsive-nav-link :href="route('front-office.visitors.index')" :active="request()->routeIs('front-office.*')">
                {{ __('Front Office') }}
            </x-responsive-nav-link>
            @endcan

            @can('hr.view')
            <x-responsive-nav-link :href="route('hr.attendance.index')" :active="request()->routeIs('hr.*')">
                {{ __('HR') }}
            </x-responsive-nav-link>
            @endcan

            @can('finance.view')
            <x-responsive-nav-link :href="route('finance.income.index')" :active="request()->routeIs('finance.*')">
                {{ __('Finance') }}
            </x-responsive-nav-link>
            @endcan

            @can('ambulance.view')
            <x-responsive-nav-link :href="route('ambulance.index')" :active="request()->routeIs('ambulance.*')">
                {{ __('Ambulance') }}
            </x-responsive-nav-link>
            @endcan

            @can('vital.view')
            <x-responsive-nav-link :href="route('vital.index')" :active="request()->routeIs('vital.*')">
                {{ __('Birth / Death') }}
            </x-responsive-nav-link>
            @endcan

            @can('referral.view')
            <x-responsive-nav-link :href="route('referrals.index')" :active="request()->routeIs('referrals.*')">
                {{ __('Referrals') }}
            </x-responsive-nav-link>
            @endcan
            @can('billing.view')
            <x-responsive-nav-link :href="route('billing.invoices.index')" :active="request()->routeIs('billing.*')">
                {{ __('Billing') }}
            </x-responsive-nav-link>
            @endcan
            @can('staff.view')
            <x-responsive-nav-link :href="route('staff.index')" :active="request()->routeIs('staff.*')">
                {{ __('Staff') }}
            </x-responsive-nav-link>
            @endcan
            @can('settings.view')
            <x-responsive-nav-link :href="route('masters.index')" :active="request()->routeIs('masters.*')">
                {{ __('Masters') }}
            </x-responsive-nav-link>
            @endcan
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                @php($activeBranch = app(\App\Support\BranchContext::class)->current())
                @if($activeBranch)
                    <div class="mt-1 text-xs text-gray-500">Branch: {{ $activeBranch->name }} ({{ $activeBranch->code }})</div>
                @endif
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('branches.select')">
                    {{ __('Switch Branch') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>






