<x-layouts.guest title="Create Account">

    <div class="text-center mb-7">
        <div class="w-14 h-14 bg-orange-100 rounded-2xl flex items-center justify-center mx-auto mb-4">
            <svg class="w-7 h-7 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
            </svg>
        </div>
        <h2 class="text-2xl font-bold text-stone-800 mb-1">Create your account</h2>
        <p class="text-stone-400 text-sm">Join Smart Market as a buyer</p>
    </div>

    @if($errors->any())
        <div class="bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 mb-5 text-sm">
            <p class="font-semibold mb-1 flex items-center gap-1.5">
                <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                Please fix the following:
            </p>
            <ul class="space-y-0.5 pl-6 list-disc">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('register.post') }}"
          enctype="multipart/form-data"
          x-data="{
            password: '',
            confirm: '',
            showPass: false,
            showConfirm: false,
            get strength() {
                let s = 0;
                if (this.password.length >= 8) s++;
                if (/[A-Z]/.test(this.password)) s++;
                if (/[0-9]/.test(this.password)) s++;
                if (/[^A-Za-z0-9]/.test(this.password)) s++;
                return s;
            },
            get strengthLabel() { return ['','Weak','Fair','Good','Strong'][this.strength] },
            get strengthColor() { return ['','bg-red-400','bg-amber-400','bg-blue-400','bg-green-500'][this.strength] },
            get passwordsMatch() { return this.confirm.length > 0 && this.password === this.confirm }
          }"
          class="space-y-5">
        @csrf
        <input type="hidden" name="role" value="buyer">

        {{-- Profile Picture --}}
        <div class="flex flex-col items-center gap-3">
            <div style="position:relative;width:112px;height:112px;margin:0 auto;">
                <label style="display:block;width:112px;height:112px;cursor:pointer;">
                    {{-- Circle --}}
                    <div id="bav-circle"
                         style="width:112px;height:112px;border-radius:50%;overflow:hidden;position:relative;border:2px dashed #d6d3d1;background:#fafaf9;transition:border 0.2s,box-shadow 0.2s;">
                        <img id="bav-img" alt=""
                             style="display:none;position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
                        <div id="bav-placeholder"
                             style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                            <svg style="width:44px;height:44px;color:#d6d3d1;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <div id="bav-overlay"
                             style="display:none;position:absolute;inset:0;background:rgba(0,0,0,0.45);align-items:center;justify-content:center;flex-direction:column;gap:3px;">
                            <svg style="width:18px;height:18px;color:white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            <span style="color:white;font-size:10px;font-weight:700;letter-spacing:0.06em;">CHANGE</span>
                        </div>
                    </div>
                    <input type="file" name="avatar" accept="image/*" class="sr-only"
                           onchange="bavPreview(this)">
                </label>
                {{-- Camera badge --}}
                <div style="position:absolute;bottom:2px;right:2px;width:30px;height:30px;background:#ea580c;border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(234,88,12,0.4);border:2px solid white;pointer-events:none;z-index:1;">
                    <svg style="width:14px;height:14px;color:white;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
            </div>
            <div style="text-align:center;">
                <p id="bav-hint" style="font-size:12px;color:#a8a29e;">Profile photo <span style="color:#c4b5a4;">(optional)</span></p>
                <p id="bav-name" style="display:none;font-size:12px;color:#ea580c;font-weight:600;margin-top:2px;"></p>
            </div>
            @error('avatar') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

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

        <div>
            <label class="block text-sm font-semibold text-stone-700 mb-1.5">Full Name <span class="text-orange-500">*</span></label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </span>
                <input name="name" type="text" value="{{ old('name') }}" required autofocus
                       placeholder="e.g. Juan dela Cruz"
                       class="w-full border {{ $errors->has('name') ? 'border-red-400 bg-red-50' : 'border-stone-300' }} rounded-xl pl-10 pr-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-stone-700 mb-1.5">Phone Number <span class="text-orange-500">*</span></label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                </span>
                <input name="phone" type="tel" placeholder="09xxxxxxxxx" value="{{ old('phone') }}" required
                       class="w-full border {{ $errors->has('phone') ? 'border-red-400 bg-red-50' : 'border-stone-300' }} rounded-xl pl-10 pr-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-stone-700 mb-1.5">
                Email
                <span class="text-stone-400 font-normal text-xs">(optional)</span>
            </label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </span>
                <input name="email" type="email" value="{{ old('email') }}"
                       placeholder="your@email.com"
                       class="w-full border {{ $errors->has('email') ? 'border-red-400 bg-red-50' : 'border-stone-300' }} rounded-xl pl-10 pr-4 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-stone-700 mb-1.5">Password <span class="text-orange-500">*</span></label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </span>
                <input name="password" :type="showPass ? 'text' : 'password'" required x-model="password"
                       class="w-full border border-stone-300 rounded-xl pl-10 pr-11 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
                <button type="button" @click="showPass = !showPass"
                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600 transition-colors p-1">
                    <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                </button>
            </div>
            {{-- Strength bar --}}
            <div x-show="password.length > 0" class="mt-2 space-y-1">
                <div class="flex gap-1 h-1">
                    <div class="flex-1 rounded-full transition-colors duration-200" :class="strength >= 1 ? strengthColor : 'bg-stone-200'"></div>
                    <div class="flex-1 rounded-full transition-colors duration-200" :class="strength >= 2 ? strengthColor : 'bg-stone-200'"></div>
                    <div class="flex-1 rounded-full transition-colors duration-200" :class="strength >= 3 ? strengthColor : 'bg-stone-200'"></div>
                    <div class="flex-1 rounded-full transition-colors duration-200" :class="strength >= 4 ? strengthColor : 'bg-stone-200'"></div>
                </div>
                <p class="text-xs" :class="{'text-red-500':strength<=1,'text-amber-500':strength===2,'text-blue-500':strength===3,'text-green-600':strength===4}"
                   x-text="strengthLabel + ' password'"></p>
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-stone-700 mb-1.5">Confirm Password <span class="text-orange-500">*</span></label>
            <div class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-stone-400 pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </span>
                <input name="password_confirmation" :type="showConfirm ? 'text' : 'password'" required x-model="confirm"
                       class="w-full border border-stone-300 rounded-xl pl-10 pr-11 py-3 text-base focus:outline-none focus:ring-2 focus:ring-orange-400 focus:border-transparent transition-all">
                <button type="button" @click="showConfirm = !showConfirm"
                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-stone-400 hover:text-stone-600 transition-colors p-1">
                    <svg x-show="!showConfirm && !passwordsMatch" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <svg x-show="showConfirm && !passwordsMatch" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                    <svg x-show="passwordsMatch" x-cloak class="w-4 h-4 text-green-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                </button>
            </div>
        </div>

        <button type="submit"
                class="w-full bg-orange-600 text-white font-semibold py-3 rounded-xl hover:bg-orange-700 active:scale-[0.98] transition-all shadow-sm shadow-orange-200">
            Create Account
        </button>
    </form>

    <div class="mt-7 pt-5 border-t border-stone-100 text-center space-y-2 text-sm text-stone-500">
        <p>Already have an account? <a href="{{ route('login') }}" class="text-orange-600 font-semibold hover:underline">Sign in</a></p>
        <p>Selling products? <a href="{{ route('register.seller') }}" class="text-orange-600 font-semibold hover:underline">Register as Seller</a></p>
    </div>

</x-layouts.guest>
