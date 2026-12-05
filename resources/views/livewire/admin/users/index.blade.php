<div class="esp flex flex-col gap-6">

    <div>
        <h1 class="font-display text-3xl font-bold text-navy-900 dark:text-white">Kullanıcılar</h1>
        <p class="mt-1 max-w-lg text-sm text-zinc-600 dark:text-zinc-400">
            Merkezi çalıştıran ekip ve kayıtlı öğrenciler. Rol değişiklikleri
            işlem kaydına yazılır.
        </p>
    </div>

    <div class="stats">
        <div class="stat">
            <div class="stat__k">Ekip</div>
            <div class="stat__v">{{ $staffCount }}</div>
        </div>
        <div class="stat">
            <div class="stat__k">Öğrenci</div>
            <div class="stat__v">{{ $studentCount }}</div>
        </div>
        <div @class(['stat', 'stat--accent' => $suspendedCount > 0])>
            <div class="stat__k">Askıda</div>
            <div class="stat__v">{{ $suspendedCount }}</div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-3">
        <div class="chips" role="group" aria-label="Kullanıcıları filtrele">
            @foreach ([['staff', 'Ekip', $staffCount], ['student', 'Öğrenciler', $studentCount]] as [$value, $label, $count])
                <button
                    type="button"
                    class="chip"
                    wire:click="$set('scope', '{{ $value }}')"
                    aria-pressed="{{ $scope === $value ? 'true' : 'false' }}"
                >
                    {{ $label }} <b>{{ $count }}</b>
                </button>
            @endforeach
        </div>

        {{-- Arama canli degil, 400 ms bekliyor: her harfte sorgu atmak
             ogrenci sayisi buyudugunde gereksiz yuk. --}}
        <flux:input
            wire:model.live.debounce.400ms="search"
            type="search"
            icon="magnifying-glass"
            placeholder="Ad, e-posta veya öğrenci numarası"
            class="max-w-xs"
            aria-label="Kullanıcı ara"
        />
    </div>

    @if ($users->isNotEmpty())
        <div class="panel">
            @foreach ($users as $user)
                @php
                    $isSelf = $user->id === auth()->id();
                    $canAssign = ! $isSelf && in_array($user->role, $assignableRoles, true);
                @endphp

                <div class="lrow" wire:key="user-{{ $user->id }}">
                    <span class="lrow__icon">
                        <flux:icon :name="$user->role->isStaff() ? 'shield-check' : 'user'" />
                    </span>

                    <div class="lrow__b">
                        <div class="lrow__t">
                            {{ $user->name }}
                            <span class="tag">{{ $user->role->label() }}</span>

                            @if (! $user->is_active)
                                <span class="status status--no"><i></i> Askıda</span>
                            @endif

                            @if ($isSelf)
                                <span class="tag">siz</span>
                            @endif
                        </div>

                        <div class="lrow__s">
                            {{ $user->email }}
                            @if ($user->student_no)
                                · {{ $user->student_no }}
                            @endif
                            @if ($user->department)
                                · {{ $user->department }}
                            @endif
                        </div>
                    </div>

                    <div class="lrow__act flex items-center gap-2">
                        @if ($canAssign)
                            <flux:select
                                wire:change="changeRole({{ $user->id }}, $event.target.value)"
                                class="w-40"
                                :aria-label="$user->name.' rolü'"
                            >
                                @foreach ($assignableRoles as $role)
                                    <flux:select.option
                                        value="{{ $role->value }}"
                                        :selected="$user->role === $role"
                                    >
                                        {{ $role->label() }}
                                    </flux:select.option>
                                @endforeach
                            </flux:select>

                            @if ($canSuspend)
                                <button
                                    type="button"
                                    class="{{ $user->is_active ? 'btn-no' : 'btn-ok' }}"
                                    wire:click="toggleSuspend({{ $user->id }})"
                                >
                                    {{ $user->is_active ? 'Askıya al' : 'Geri aç' }}
                                </button>
                            @endif
                        @else
                            {{-- Yetki yoksa dusuk tonda sebebi yaziyor:
                                 tiklanamayan bir dugme gostermekten
                                 "neden olmuyor" sorusunu bastan kesmek
                                 daha iyi. --}}
                            <span class="lrow__s">
                                {{ $isSelf ? 'kendi hesabınız' : 'yetkiniz dışında' }}
                            </span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if ($users->hasPages())
            <div>{{ $users->links() }}</div>
        @endif
    @else
        <div class="panel">
            <div class="panel__body">
                <div class="lrow__t">Kayıt bulunamadı</div>
                <p class="panel__text mt-1.5">
                    @if ($search !== '')
                        “{{ $search }}” aramasına uyan kullanıcı yok.
                    @else
                        Bu listede henüz kimse yok.
                    @endif
                </p>
            </div>
        </div>
    @endif
</div>
