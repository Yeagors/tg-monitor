<div class="py-8">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

        <h1 class="text-2xl font-semibold text-gray-800">История совпадений</h1>

        <div class="bg-white shadow sm:rounded-lg divide-y">
            @forelse ($matches as $match)
                <div class="p-4 space-y-1">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-xs px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800">
                                {{ $match->filter->name }}
                            </span>
                            <span class="text-xs text-gray-400 truncate">
                                {{ $match->post->channel->title }}
                            </span>
                        </div>
                        <span class="text-xs text-gray-400 shrink-0">{{ $match->created_at->diffForHumans() }}</span>
                    </div>

                    <p class="text-sm text-emerald-700">💡 {{ $match->reason }}</p>
                    <p class="text-sm text-gray-700">{{ \Illuminate\Support\Str::limit($match->post->text, 300) }}</p>

                    @if ($match->post->link)
                        <a href="{{ $match->post->link }}" target="_blank"
                           class="text-xs text-indigo-600 hover:text-indigo-800">Открыть оригинал →</a>
                    @endif
                </div>
            @empty
                <div class="p-6 text-center text-gray-400">
                    Совпадений пока нет. Как только объявление подойдёт под фильтр — оно появится здесь и придёт в Telegram.
                </div>
            @endforelse
        </div>

        {{ $matches->links() }}
    </div>
</div>
