<x-layouts.guest title="Become a Rider">

    {{-- SM badge + branding --}}
    <div class="flex items-center gap-3 mb-6">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 shadow-sm"
             style="background:linear-gradient(135deg,#9a3412,#ea580c)">
            <span class="text-white font-black text-sm tracking-tight">SM</span>
        </div>
        <div>
            <p class="text-sm font-bold text-stone-900 leading-none">Smart Market</p>
            <p class="text-[11px] text-stone-400 mt-0.5">{{ __('auth.join_marketplace') }}</p>
        </div>
    </div>

    {{-- Heading --}}
    <h1 class="text-[1.45rem] font-bold text-stone-900 tracking-tight mb-0.5">{{ __('auth.become_a_rider') }}</h1>
    <p class="text-stone-500 text-[0.8125rem] mb-6">{{ __('auth.rider_subtitle') }}</p>

    {{-- Errors --}}
    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 mb-5 text-sm">
            <p class="font-semibold mb-1 text-xs uppercase tracking-wide">{{ __('auth.fix_following') }}</p>
            <ul class="space-y-0.5 pl-4 list-disc text-[0.8125rem]">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Buyer / Seller / Rider tabs --}}
    <div class="flex bg-stone-100 rounded-xl p-1 mb-6 gap-1">
        <a href="{{ route('register') }}"
           class="flex-1 py-2 rounded-[10px] text-sm font-medium text-center text-stone-500 hover:text-stone-700 transition-colors">
            {{ __('auth.tab_buyer') }}
        </a>
        <a href="{{ route('register.seller') }}"
           class="flex-1 py-2 rounded-[10px] text-sm font-medium text-center text-stone-500 hover:text-stone-700 transition-colors">
            {{ __('auth.tab_seller') }}
        </a>
        <a href="{{ route('register.rider') }}"
           class="flex-1 py-2 rounded-[10px] text-sm font-semibold text-center bg-stone-900 text-white shadow-sm transition-all">
            {{ __('auth.tab_rider') }}
        </a>
    </div>

    <form method="POST" action="{{ route('register.rider.post') }}"
          enctype="multipart/form-data"
          x-data="{
            password: '',
            confirm: '',
            showPass: false,
            showConfirm: false,
            get passwordsMatch() { return this.confirm.length > 0 && this.password === this.confirm }
          }"
          class="space-y-4">
        @csrf

        {{-- Full name --}}
        <div>
            <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">
                {{ __('auth.full_name') }} <span class="text-orange-500">*</span>
            </label>
            <input name="name" type="text" value="{{ old('name') }}" required autofocus
                   placeholder="e.g. Juan dela Cruz"
                   class="w-full border {{ $errors->has('name') ? 'border-red-400 bg-red-50' : 'border-stone-200' }} rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
            @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- Phone + Email side-by-side --}}
        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">
                    {{ __('auth.phone') }} <span class="text-orange-500">*</span>
                </label>
                <input name="phone" type="tel" placeholder="09xxxxxxxxx" value="{{ old('phone') }}" required
                       class="w-full border {{ $errors->has('phone') ? 'border-red-400 bg-red-50' : 'border-stone-200' }} rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                @error('phone') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">
                    {{ __('auth.email_optional') }} <span class="text-stone-400 font-normal text-[10px]">{{ __('auth.optional') }}</span>
                </label>
                <input name="email" type="email" value="{{ old('email') }}"
                       placeholder="your@email.com"
                       class="w-full border {{ $errors->has('email') ? 'border-red-400 bg-red-50' : 'border-stone-200' }} rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                @error('email') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Coverage & vehicle --}}
        <div class="bg-stone-50 border border-stone-200 rounded-xl p-3.5">
            <p class="text-[0.8125rem] font-semibold text-stone-700 mb-0.5">
                {{ __('auth.coverage_vehicle_title') }} <span class="text-orange-500">*</span>
            </p>
            <p class="text-[11px] text-stone-400 mb-3 leading-relaxed">
                {{ __('auth.coverage_vehicle_sub') }}
            </p>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.municipality_label') }}</label>
                    <select name="municipality" required
                            class="w-full border {{ $errors->has('municipality') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                        <option value="">{{ __('auth.select_municipality') }}</option>
                        @foreach(\App\Models\Seller::MUNICIPALITIES as $m)
                            <option value="{{ $m }}" {{ old('municipality') === $m ? 'selected' : '' }}>{{ $m }}</option>
                        @endforeach
                    </select>
                    @error('municipality') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.vehicle_type_label') }}</label>
                    <select name="vehicle_type" required
                            class="w-full border {{ $errors->has('vehicle_type') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                        <option value="">{{ __('auth.select_municipality') }}</option>
                        @foreach(\App\Models\User::VEHICLE_TYPES as $v)
                            <option value="{{ $v }}" {{ old('vehicle_type') === $v ? 'selected' : '' }}>{{ ucfirst($v) }}</option>
                        @endforeach
                    </select>
                    @error('vehicle_type') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- ID Verification --}}
        <div class="bg-stone-50 border border-stone-200 rounded-xl p-3.5">
            <p class="text-[0.8125rem] font-semibold text-stone-700 mb-0.5">
                Identity verification <span class="text-orange-500">*</span>
            </p>
            <p class="text-[11px] text-stone-400 mb-3 leading-relaxed">
                {{ __('auth.rider_id_verification_sub') }}
            </p>

            <div class="grid grid-cols-2 gap-3 mb-3">
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">ID type</label>
                    <select name="id_type" required
                            class="w-full border {{ $errors->has('id_type') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                        <option value="">Select ID…</option>
                        @foreach(\App\Models\User::ID_TYPES as $value => $label)
                            <option value="{{ $value }}" {{ old('id_type') === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('id_type') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">ID number</label>
                    <input name="id_number" type="text" value="{{ old('id_number') }}" required
                           placeholder="e.g. 1234-5678-9012"
                           class="w-full border {{ $errors->has('id_number') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                    @error('id_number') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">Photo of your ID</label>
            <input name="id_document" type="file" accept="image/*,application/pdf" data-compress required
                   class="w-full text-xs text-stone-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-100 file:text-orange-700 hover:file:bg-orange-200 border {{ $errors->has('id_document') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg py-1.5">
            <p class="text-[10px] text-stone-400 mt-1">JPG, PNG, or PDF — max 5MB. Kept private, visible only to admin.</p>
            @error('id_document') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- Rider documents --}}
        <div class="bg-stone-50 border border-stone-200 rounded-xl p-3.5">
            <p class="text-[0.8125rem] font-semibold text-stone-700 mb-0.5">
                {{ __('auth.rider_documents_title') }} <span class="text-orange-500">*</span>
            </p>
            <p class="text-[11px] text-stone-400 mb-3 leading-relaxed">
                {{ __('auth.rider_documents_sub') }}
            </p>

            <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.drivers_license_label') }}</label>
            <input name="drivers_license" type="file" accept="image/*,application/pdf" data-compress required
                   class="w-full text-xs text-stone-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-100 file:text-orange-700 hover:file:bg-orange-200 border {{ $errors->has('drivers_license') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg py-1.5 mb-1">
            @error('drivers_license') <p class="text-[10px] text-red-600 mb-2">{{ $message }}</p> @enderror

            <label class="block text-[0.75rem] font-medium text-stone-600 mb-1 mt-2">{{ __('auth.vehicle_or_cr_label') }}</label>
            <input name="vehicle_or_cr" type="file" accept="image/*,application/pdf" data-compress required
                   class="w-full text-xs text-stone-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-100 file:text-orange-700 hover:file:bg-orange-200 border {{ $errors->has('vehicle_or_cr') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg py-1.5">
            <p class="text-[10px] text-stone-400 mt-1">JPG, PNG, or PDF — max 5MB each. Kept private, visible only to admin.</p>
            @error('vehicle_or_cr') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- Password --}}
        <div>
            <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">
                {{ __('auth.password') }} <span class="text-orange-500">*</span>
            </label>
            <div class="relative">
                <input name="password" :type="showPass ? 'text' : 'password'" required x-model="password"
                       class="w-full border border-stone-200 rounded-xl px-3.5 pr-10 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                <button type="button" @click="showPass = !showPass"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600 transition-colors">
                    <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Confirm password --}}
        <div>
            <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">
                {{ __('auth.confirm_password') }} <span class="text-orange-500">*</span>
            </label>
            <div class="relative">
                <input name="password_confirmation" :type="showConfirm ? 'text' : 'password'" required x-model="confirm"
                       class="w-full border border-stone-200 rounded-xl px-3.5 pr-10 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                <button type="button" @click="showConfirm = !showConfirm"
                        class="absolute right-3 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600 transition-colors">
                    <svg x-show="!showConfirm && !passwordsMatch" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg x-show="showConfirm && !passwordsMatch" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                    </svg>
                    <svg x-show="passwordsMatch" x-cloak class="w-4 h-4 text-green-500" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Submit --}}
        <button type="submit"
                class="w-full text-white font-semibold py-3 rounded-xl text-sm transition-all hover:opacity-90 active:scale-[0.98] mt-1"
                style="background:linear-gradient(135deg,#9a3412 0%,#ea580c 100%)">
            {{ __('auth.submit_application_btn') }}
        </button>
    </form>

    {{-- Sign-in link --}}
    <p class="text-center text-stone-500 text-sm mt-5">
        {{ __('auth.already_have_account') }}
        <a href="{{ route('login') }}" class="text-orange-600 font-semibold hover:text-orange-700">{{ __('auth.sign_in') }}</a>
    </p>

</x-layouts.guest>
