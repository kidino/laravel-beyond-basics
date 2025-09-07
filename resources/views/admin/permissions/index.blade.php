<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ {{ __('Permissions') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <div class="mb-4 flex justify-end">
                        <a href="{{ route('admin.permissions.create') }}" class="btn btn-primary">
                            {{ __('Add Permission') }}
                        </a>
                    </div>

                    @foreach($groupedPermissions as $group => $permissions)
                        <div class="mb-6">
                            <h3 class="text-lg font-semibold mb-3 capitalize">{{ $group }} Permissions</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                                @foreach($permissions as $permission)
                                    <div class="card card-compact bg-base-100 shadow">
                                        <div class="card-body">
                                            <h4 class="card-title text-sm">{{ $permission->name }}</h4>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    @if($groupedPermissions->isEmpty())
                        <div class="text-center py-8">
                            <p class="text-gray-500">No permissions found.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
