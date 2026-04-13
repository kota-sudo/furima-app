<x-app-layout>
    @section('title', '通報管理')
    <div class="max-w-5xl mx-auto">
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900">通報管理</h1>
            <a href="{{ route('admin.dashboard') }}" class="furima-btn-outline text-sm">← ダッシュボード</a>
        </div>

        <div class="flex gap-2 mb-4">
            @foreach(['pending'=>'未処理', 'resolved'=>'解決済み'] as $s => $label)
                <a href="{{ route('admin.reports', ['status'=>$s]) }}"
                   class="px-4 py-2 rounded-lg text-sm font-medium transition {{ request('status','pending') === $s ? 'bg-red-500 text-white' : 'bg-white text-gray-600 border border-gray-200 hover:bg-gray-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if($reports->isEmpty())
            <div class="bg-white rounded-xl p-12 text-center text-gray-400 shadow-sm">通報はありません</div>
        @else
        <div class="space-y-3">
            @foreach($reports as $report)
            <div class="bg-white rounded-xl p-5 shadow-sm">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $report->status === 'pending' ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700' }}">
                                {{ $report->status === 'pending' ? '未処理' : '解決済み' }}
                            </span>
                            <span class="text-xs text-gray-400">{{ $report->reason }}</span>
                            <span class="text-xs text-gray-400">{{ $report->created_at->format('Y/m/d H:i') }}</span>
                        </div>
                        <p class="text-sm text-gray-700 font-medium">通報者: {{ $report->reporter?->name }}</p>
                        @if($report->body)
                            <p class="text-sm text-gray-500 mt-1">{{ $report->body }}</p>
                        @endif
                        <p class="text-xs text-gray-400 mt-1">
                            対象: {{ class_basename($report->reportable_type) }}
                            @if($report->reportable)
                                @if($report->reportable_type === 'App\Models\Item')
                                    - <a href="{{ route('items.show', $report->reportable) }}" class="text-blue-500 hover:underline">{{ $report->reportable->name }}</a>
                                @elseif($report->reportable_type === 'App\Models\User')
                                    - {{ $report->reportable->name }}
                                @endif
                            @endif
                        </p>
                    </div>
                    @if($report->status === 'pending')
                    <form action="{{ route('admin.reports.resolve', $report) }}" method="POST">
                        @csrf
                        <button class="text-sm bg-green-500 text-white px-4 py-2 rounded-lg hover:bg-green-600 transition">解決済みにする</button>
                    </form>
                    @endif
                </div>
            </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $reports->links() }}</div>
        @endif
    </div>
</x-app-layout>
