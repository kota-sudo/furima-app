<x-app-layout>
    <div class="max-w-2xl mx-auto space-y-6">
        <h1 class="text-2xl font-bold text-gray-900">プロフィール編集</h1>

        <!-- プロフィール更新 -->
        <div class="bg-white rounded-xl p-6 shadow-sm">
            <h2 class="furima-section-title">基本情報</h2>

            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PATCH')

                <!-- アバター -->
                <div class="furima-form-group" x-data="{ preview: '{{ $user->profile_image ? asset('storage/' . $user->profile_image) : '' }}' }">
                    <label class="furima-label">プロフィール画像</label>
                    <div class="flex items-center gap-4">
                        <template x-if="preview">
                            <img :src="preview" class="w-20 h-20 rounded-full object-cover">
                        </template>
                        <template x-if="!preview">
                            <div class="furima-profile-avatar-default">{{ mb_substr($user->name, 0, 1) }}</div>
                        </template>
                        <div>
                            <button type="button" @click="$refs.avatarInput.click()" class="text-sm text-red-500 border border-red-300 px-4 py-2 rounded-full hover:bg-red-50 transition">
                                画像を変更
                            </button>
                            <p class="text-xs text-gray-400 mt-1">JPEG・PNG・WEBP / 最大2MB</p>
                        </div>
                    </div>
                    <input type="file" name="profile_image" x-ref="avatarInput" @change="preview = URL.createObjectURL($event.target.files[0])" class="hidden" accept="image/*">
                    @error('profile_image')<p class="furima-error">{{ $message }}</p>@enderror
                </div>

                <!-- 名前 -->
                <div class="furima-form-group">
                    <label class="furima-label" for="name">名前 <span class="text-red-500">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" class="furima-input" required maxlength="255">
                    @error('name')<p class="furima-error">{{ $message }}</p>@enderror
                </div>

                <!-- メール -->
                <div class="furima-form-group">
                    <label class="furima-label" for="email">メールアドレス <span class="text-red-500">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="furima-input" required>
                    @error('email')<p class="furima-error">{{ $message }}</p>@enderror
                </div>

                <!-- 自己紹介 -->
                <div class="furima-form-group">
                    <label class="furima-label" for="profile_text">自己紹介</label>
                    <textarea id="profile_text" name="profile_text" class="furima-textarea min-h-[80px]" maxlength="500" placeholder="自己紹介を入力してください（500文字まで）">{{ old('profile_text', $user->profile_text) }}</textarea>
                    @error('profile_text')<p class="furima-error">{{ $message }}</p>@enderror
                </div>

                @if(session('status') === 'profile-updated')
                    <div class="text-green-600 text-sm">プロフィールを更新しました。</div>
                @endif

                <button type="submit" class="furima-btn-red">変更を保存</button>
            </form>
        </div>

        <!-- パスワード変更 -->
        <div class="bg-white rounded-xl p-6 shadow-sm">
            <h2 class="furima-section-title">パスワード変更</h2>
            @include('profile.partials.update-password-form')
        </div>

        <!-- アカウント削除 -->
        <div class="bg-white rounded-xl p-6 shadow-sm border border-red-100">
            <h2 class="text-lg font-bold text-red-600 mb-4 pb-2 border-b border-red-100">アカウント削除</h2>
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
