@php
    $isEdit = $account->exists;
@endphp

<div class="grid gap-6 md:grid-cols-2">
    <div>
        <x-input-label for="code" :value="__('Account Code')" />
        <x-text-input id="code" name="code" type="text" class="mt-2 block w-full" :value="old('code', $account->code)" required />
        <x-input-error :messages="$errors->get('code')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="name" :value="__('Account Name')" />
        <x-text-input id="name" name="name" type="text" class="mt-2 block w-full" :value="old('name', $account->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="type" :value="__('Account Type')" />
        <select id="type" name="type" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
            <option value="">{{ __('Select type') }}</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected(old('type', $account->type) === $type)>{{ $type }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('type')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="parent_id" :value="__('Parent Account (Optional)')" />
        <select id="parent_id" name="parent_id" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">{{ __('No parent') }}</option>
            @foreach ($parents as $parent)
                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $account->parent_id) === (string) $parent->id)>
                    {{ $parent->code }} - {{ $parent->name }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('parent_id')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-input-label for="description" :value="__('Description (Optional)')" />
        <textarea id="description" name="description" rows="3" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('description', $account->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked(old('is_active', $account->is_active))>
            <span class="text-sm text-gray-700">{{ __('Active') }}</span>
        </label>
        <p class="mt-1 text-xs text-gray-500">{{ __('Inactive accounts are archived and kept for history.') }}</p>
        <x-input-error :messages="$errors->get('is_active')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex items-center justify-end gap-3">
    <a href="{{ route('chart-of-accounts.index') }}" class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 hover:bg-gray-50">{{ __('Cancel') }}</a>
    <x-primary-button>{{ $isEdit ? __('Update Account') : __('Create Account') }}</x-primary-button>
</div>
