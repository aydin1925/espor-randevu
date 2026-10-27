@props(['announcements'])

@if ($announcements->isNotEmpty())
    <div class="flex flex-col gap-3">
        @foreach ($announcements as $announcement)
            <div class="rounded-xl border-l-4 border-amber-500 bg-amber-50 p-4 dark:bg-amber-950/30">
                <div class="flex items-start gap-3">
                    <flux:icon name="megaphone" class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400" />

                    <div>
                        <div class="font-medium text-amber-900 dark:text-amber-100">
                            {{ $announcement->title }}
                        </div>

                        <p class="mt-1 text-sm whitespace-pre-line text-amber-800 dark:text-amber-200">
                            {{ $announcement->body }}
                        </p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
