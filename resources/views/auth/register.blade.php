<x-layouts.guest :title="__('auth.page_title_create_account')">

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
    <h1 class="text-[1.45rem] font-bold text-stone-900 tracking-tight mb-0.5">{{ __('auth.create_account_heading') }}</h1>
    <p class="text-stone-500 text-[0.8125rem] mb-6">{{ __('auth.create_account_subtitle') }}</p>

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

    {{-- Buyer / Seller role tabs --}}
    <div class="flex bg-stone-100 rounded-xl p-1 mb-6 gap-1">
        <a href="{{ route('register') }}"
           class="flex-1 py-2 rounded-[10px] text-sm font-semibold text-center bg-stone-900 text-white shadow-sm transition-all">
            {{ __('auth.tab_buyer') }}
        </a>
        <a href="{{ route('register.seller') }}"
           class="flex-1 py-2 rounded-[10px] text-sm font-medium text-center text-stone-500 hover:text-stone-700 transition-colors">
            {{ __('auth.tab_seller') }}
        </a>
    </div>

    <form method="POST" action="{{ route('register.post') }}"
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
        <input type="hidden" name="role" value="buyer">

        {{-- Profile Photo --}}
        <div class="flex flex-col items-center gap-2 pb-4 border-b border-stone-100">
            <div style="position:relative;width:88px;height:88px;margin:0 auto;">
                <label style="display:block;width:88px;height:88px;cursor:pointer;">
                    <div id="bav-circle"
                         style="width:88px;height:88px;border-radius:50%;overflow:hidden;position:relative;border:2px dashed #d6d3d1;background:#fafaf9;transition:border 0.2s,box-shadow 0.2s;">
                        <img id="bav-img" alt=""
                             style="display:none;position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                        <div id="bav-placeholder"
                             style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                            <svg style="width:34px;height:34px;color:#d6d3d1;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <div id="bav-overlay"
                             style="display:none;position:absolute;inset:0;background:rgba(0,0,0,0.45);align-items:center;justify-content:center;flex-direction:column;gap:2px;">
                            <svg style="width:15px;height:15px;color:white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span style="color:white;font-size:9px;font-weight:700;letter-spacing:0.06em;">{{ __('auth.photo_change') }}</span>
                        </div>
                    </div>
                    <input type="file" name="avatar" accept="image/*" class="sr-only" onchange="bavPreview(this)">
                </label>
                <div style="position:absolute;bottom:0;right:0;width:26px;height:26px;background:#ea580c;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(234,88,12,0.4);border:2px solid white;pointer-events:none;z-index:1;">
                    <svg style="width:12px;height:12px;color:white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <div style="text-align:center;">
                <p id="bav-hint" style="font-size:11px;color:#a8a29e;">{{ __('auth.profile_photo_label') }} <span style="color:#c4b5a4;">{{ __('auth.profile_photo_optional_buyer') }}</span></p>
                <p id="bav-name" style="display:none;font-size:11px;color:#ea580c;font-weight:600;margin-top:2px;"></p>
            </div>
            @error('avatar') <p class="text-xs text-red-600 text-center">{{ $message }}</p> @enderror
        </div>

        {{-- Full name --}}
        <div>
            <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">
                {{ __('auth.full_name') }} <span class="text-orange-500">*</span>
            </label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </span>
                <input name="name" type="text" value="{{ old('name') }}" required autofocus
                       placeholder="{{ __('auth.buyer_name_placeholder') }}"
                       class="w-full border {{ $errors->has('name') ? 'border-red-400 bg-red-50' : 'border-stone-200' }} rounded-xl pl-9 pr-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
            </div>
            @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- Phone + Email side-by-side --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">
                    {{ __('auth.phone') }} <span class="text-orange-500">*</span>
                </label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                    </span>
                    <input name="phone" type="tel" placeholder="09xxxxxxxxx" value="{{ old('phone') }}" required
                           class="w-full border {{ $errors->has('phone') ? 'border-red-400 bg-red-50' : 'border-stone-200' }} rounded-xl pl-8 pr-2 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                </div>
                @error('phone') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">
                    {{ __('auth.email_optional') }} <span class="text-stone-400 font-normal text-[10px]">{{ __('auth.optional') }}</span>
                </label>
                <div class="relative">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <input name="email" type="email" value="{{ old('email') }}"
                           placeholder="your@email.com"
                           class="w-full border {{ $errors->has('email') ? 'border-red-400 bg-red-50' : 'border-stone-200' }} rounded-xl pl-8 pr-2 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                </div>
                @error('email') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- ID Verification --}}
        <div class="bg-stone-50 border border-stone-200 rounded-xl p-3.5">
            <p class="text-[0.8125rem] font-semibold text-stone-700 mb-0.5">
                {{ __('auth.id_section_title') }} <span class="text-orange-500">*</span>
            </p>
            <p class="text-[11px] text-stone-400 mb-3 leading-relaxed">
                {{ __('auth.id_section_hint_buyer') }}
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.id_type_label') }}</label>
                    <select name="id_type" required
                            class="w-full border {{ $errors->has('id_type') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                        <option value="">{{ __('auth.id_type_select') }}</option>
                        @foreach(array_keys(\App\Models\User::ID_TYPES) as $value)
                            <option value="{{ $value }}" {{ old('id_type') === $value ? 'selected' : '' }}>{{ __('auth.id_type_' . $value) }}</option>
                        @endforeach
                    </select>
                    @error('id_type') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.id_number_label') }}</label>
                    <input name="id_number" type="text" value="{{ old('id_number') }}" required
                           placeholder="{{ __('auth.id_number_placeholder') }}"
                           class="w-full border {{ $errors->has('id_number') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                    @error('id_number') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.id_front_label') }}</label>
                    <input name="id_document" type="file" accept="image/*,application/pdf" data-compress required
                           class="w-full text-xs text-stone-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-100 file:text-orange-700 hover:file:bg-orange-200 border {{ $errors->has('id_document') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg py-1.5">
                    @error('id_document') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.id_back_label') }}</label>
                    <input name="id_document_back" type="file" accept="image/*,application/pdf" data-compress required
                           class="w-full text-xs text-stone-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-100 file:text-orange-700 hover:file:bg-orange-200 border {{ $errors->has('id_document_back') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg py-1.5">
                    @error('id_document_back') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <p class="text-[10px] text-stone-400 mb-3">{{ __('auth.id_files_hint') }}</p>

            <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.selfie_label') }}</label>
            <input name="selfie" type="file" accept="image/*" capture="user" data-compress required
                   class="w-full text-xs text-stone-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-orange-100 file:text-orange-700 hover:file:bg-orange-200 border {{ $errors->has('selfie') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg py-1.5">
            <p class="text-[10px] text-stone-400 mt-1">{{ __('auth.selfie_hint') }}</p>
            @error('selfie') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- Delivery Address --}}
        <div class="bg-stone-50 border border-stone-200 rounded-xl p-3.5">
            <p class="text-[0.8125rem] font-semibold text-stone-700 mb-0.5">
                {{ __('auth.delivery_address_title') }} <span class="text-orange-500">*</span>
            </p>
            <p class="text-[11px] text-stone-400 mb-3 leading-relaxed">
                {{ __('auth.delivery_address_hint') }}
            </p>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-3">
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.purok_label') }}</label>
                    <input name="purok" type="text" value="{{ old('purok') }}" required
                           placeholder="{{ __('auth.purok_placeholder') }}"
                           class="w-full border {{ $errors->has('purok') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                    @error('purok') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.street_label') }} <span class="text-stone-400">{{ __('auth.optional') }}</span></label>
                    <input name="street" type="text" value="{{ old('street') }}"
                           placeholder="{{ __('auth.street_placeholder') }}"
                           class="w-full border {{ $errors->has('street') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                    @error('street') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.barangay_label') }}</label>
                    <input name="barangay" type="text" value="{{ old('barangay') }}" required
                           placeholder="{{ __('auth.barangay_placeholder') }}"
                           class="w-full border {{ $errors->has('barangay') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
                    @error('barangay') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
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
            </div>

            <label class="block text-[0.75rem] font-medium text-stone-600 mb-1">{{ __('auth.landmark_label') }} <span class="text-stone-400">{{ __('auth.optional') }}</span></label>
            <input name="landmark" type="text" value="{{ old('landmark') }}"
                   placeholder="{{ __('auth.landmark_placeholder') }}"
                   class="w-full border {{ $errors->has('landmark') ? 'border-red-400 bg-red-50' : 'border-stone-200 bg-white' }} rounded-lg px-2.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
            @error('landmark') <p class="text-[10px] text-red-600 mt-1">{{ $message }}</p> @enderror
            <p class="text-[10px] text-stone-400 mt-1.5">{{ __('auth.province_label') }}: Surigao del Sur</p>
        </div>

        {{-- Password --}}
        <div>
            <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">
                {{ __('auth.password') }} <span class="text-orange-500">*</span>
            </label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
                <input name="password" :type="showPass ? 'text' : 'password'" required x-model="password"
                       class="w-full border border-stone-200 rounded-xl pl-9 pr-10 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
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
            <p class="text-[11px] text-stone-400 mt-1.5">{{ __('auth.password_requirements_hint') }}</p>
            @error('password')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>

        {{-- Confirm password --}}
        <div>
            <label class="block text-[0.8125rem] font-semibold text-stone-700 mb-1.5">
                {{ __('auth.confirm_password') }} <span class="text-orange-500">*</span>
            </label>
            <div class="relative">
                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
                <input name="password_confirmation" :type="showConfirm ? 'text' : 'password'" required x-model="confirm"
                       class="w-full border border-stone-200 rounded-xl pl-9 pr-10 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/20 focus:border-orange-400 transition-all">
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
            {{ __('auth.create_account_btn') }}
        </button>
    </form>

    {{-- Sign-in link --}}
    <p class="text-center text-stone-500 text-sm mt-5">
        {{ __('auth.already_have_account') }}
        <a href="{{ route('login') }}" class="text-orange-600 font-semibold hover:text-orange-700">{{ __('auth.sign_in') }}</a>
    </p>

    <script>
    function bavPreview(input) {
        if (!input.files || !input.files[0]) return;
        var file = input.files[0];
        var reader = new FileReader();
        reader.onload = function(e) {
            var circle      = document.getElementById('bav-circle');
            var img         = document.getElementById('bav-img');
            var placeholder = document.getElementById('bav-placeholder');
            var overlay     = document.getElementById('bav-overlay');
            var hint        = document.getElementById('bav-hint');
            var name        = document.getElementById('bav-name');

            img.src = e.target.result;
            img.style.display = 'block';
            placeholder.style.display = 'none';
            circle.style.border = '2px solid #f97316';
            circle.style.boxShadow = '0 0 0 4px rgba(249,115,22,0.15)';

            circle.onmouseenter = function() { overlay.style.display = 'flex'; };
            circle.onmouseleave = function() { overlay.style.display = 'none'; };

            var n = file.name;
            name.textContent = '✓ ' + (n.length > 24 ? n.substring(0, 21) + '…' : n);
            name.style.display = 'block';
            hint.style.display = 'none';
        };
        reader.readAsDataURL(file);
    }
    </script>

</x-layouts.guest>
