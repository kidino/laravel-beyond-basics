<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            <a href="{{ route('dashboard') }}">{{ __('Admin') }}</a> ⟫ <a href="{{ route('admin.users.index') }}">{{ __('Users') }}</a> ⟫ {{ __('Add User') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.users.store') }}">
                        @csrf
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="name">{{ __('Name') }}</label>
                            <input type="text" name="name" id="name" class="input input-bordered w-full" value="{{ old('name') }}" required>
                            @error('name')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="email">{{ __('Email') }}</label>
                            <input type="email" name="email" id="email" class="input input-bordered w-full" value="{{ old('email') }}" required>
                            @error('email')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="password">{{ __('Password') }}</label>
                            <input type="password" name="password" id="password" class="input input-bordered w-full" required>
                            @error('password')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1" for="password_confirmation">{{ __('Confirm Password') }}</label>
                            <input type="password" name="password_confirmation" id="password_confirmation" class="input input-bordered w-full" required>
                        </div>
                        <div class="mb-4">
                            <label class="block font-medium mb-1">{{ __('Assign Roles') }}</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($roles as $role)
                                    <label class="inline-flex items-center">
                                        <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="checkbox checkbox-sm mr-2">
                                        <span>{{ $role->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('roles')
                                <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="flex justify-end">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary mr-2">{{ __('Cancel') }}</a>
                            <button type="submit" class="btn btn-primary">{{ __('Add User') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
