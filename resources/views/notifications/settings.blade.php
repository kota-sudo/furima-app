<x-app-layout>
    @section('title', '通知設定')
    <div class="max-w-2xl mx-auto">
        <h1 class="text-2xl font-bold text-gray-900 mb-6">通知設定</h1>

        <form action="{{ route('notification-settings.update') }}" method="POST" class="bg-white rounded-xl shadow-sm overflow-hidden">
            @csrf

            <div class="p-4 bg-gray-50 grid grid-cols-3 text-xs font-medium text-gray-500 border-b border-gray-200">
                <span>通知の種類</span>
                <span class="text-center">アプリ内</span>
                <span class="text-center">メール</span>
            </div>

            @foreach($types as $type => $label)
            <div class="grid grid-cols-3 items-center px-6 py-4 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                <span class="text-sm text-gray-700 font-medium">{{ $label }}</span>
                <div class="flex justify-center">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="in_app_{{ $type }}" value="1"
                            {{ ($settings[$type]->in_app ?? true) ? 'checked' : '' }}
                            class="sr-only peer">
                        <div class="w-10 h-6 bg-gray-200 peer-focus:ring-2 peer-focus:ring-red-300 rounded-full peer peer-checked:bg-red-500 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-4"></div>
                    </label>
                </div>
                <div class="flex justify-center">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="email_{{ $type }}" value="1"
                            {{ ($settings[$type]->email ?? false) ? 'checked' : '' }}
                            class="sr-only peer">
                        <div class="w-10 h-6 bg-gray-200 peer-focus:ring-2 peer-focus:ring-red-300 rounded-full peer peer-checked:bg-red-500 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:translate-x-4"></div>
                    </label>
                </div>
            </div>
            @endforeach

            <div class="p-6 border-t border-gray-100">
                <button type="submit" class="furima-btn-red">設定を保存</button>
            </div>
        </form>
    </div>
</x-app-layout>
