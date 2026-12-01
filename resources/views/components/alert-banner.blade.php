@props(['type' => 'warning', 'title', 'message'])

<div {{ $attributes->merge(['class' => 'rounded-lg p-4 flex gap-4 border ' . ($type === 'error' ? 'bg-red-100 border-red-200 dark:border-none dark:bg-red-900/50' : 'bg-orange-50 border-orange-200 dark:border-none dark:bg-orange-900/50')]) }}>
    <div class="shrink-0">
        @if($type === 'error')
            <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
            </svg>
        @else
            <svg class="h-5 w-5 text-orange-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
        @endif
    </div>
    <div class="flex-1">
        <h3 class="text-sm font-semibold mb-2 {{ $type === 'error' ? 'text-red-800 dark:text-red-100' : 'text-orange-800 dark:text-orange-50' }}">
            {{ $title }}
        </h3>
        <p class="text-sm {{ $type === 'error' ? 'text-red-800 dark:text-red-100' : 'text-orange-800 dark:text-orange-50' }}">
            {!! $message !!}
        </p>
    </div>
</div>
