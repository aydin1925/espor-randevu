<?php

namespace App\Livewire\Profile;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Randevu alabilmek icin gereken profil bilgilerinin toplandigi ekran.
 *
 * Bu alanlar kayit formunda DEGIL burada isteniyor, cunku Google ile giren
 * kullanici kayit formundan hic gecmiyor. Tek bir yerde toplamak, iki ayri
 * yolun ayni sonuca varmasini sagliyor.
 */
#[Title('Profilini tamamla')]
class Complete extends Component
{
    public string $name = '';

    public string $studentNo = '';

    public string $faculty = '';

    public string $department = '';

    public string $phone = '';

    public string $savedMessage = '';

    public function mount(): void
    {
        $user = Auth::user();

        $this->name = $user->name ?? '';
        $this->studentNo = $user->student_no ?? '';
        $this->faculty = $user->faculty ?? '';
        $this->department = $user->department ?? '';
        $this->phone = $user->phone ?? '';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'studentNo' => ['required', 'string', 'max:20'],
            // Liste disi bir deger gonderilemesin: tarayicidan gelen veriye
            // guvenmiyoruz, acilir listeyi degistirmek saniyelik bir is.
            'faculty' => ['required', 'string', Rule::in($this->allFaculties())],
            'department' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
        ], attributes: [
            'name' => 'ad soyad',
            'studentNo' => 'öğrenci numarası',
            'faculty' => 'fakülte',
            'department' => 'bölüm',
            'phone' => 'telefon',
        ]);

        Auth::user()->update([
            'name' => $validated['name'],
            'student_no' => $validated['studentNo'],
            'faculty' => $validated['faculty'],
            'department' => $validated['department'],
            'phone' => $validated['phone'],
        ]);

        $this->savedMessage = 'Profilin kaydedildi. Artık randevu alabilirsin.';
    }

    /** @return array<int, string> */
    private function allFaculties(): array
    {
        $all = [];

        foreach ((array) config('espor.faculties', []) as $group) {
            foreach ($group as $faculty) {
                $all[] = $faculty;
            }
        }

        return $all;
    }

    public function render(): View
    {
        return view('livewire.profile.complete', [
            'facultyGroups' => (array) config('espor.faculties', []),
            'isComplete' => Auth::user()->hasCompleteProfile(),
        ]);
    }
}
