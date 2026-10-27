<?php

namespace App\Livewire;

use App\Models\Photo;
use Illuminate\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Galeri')]
class Gallery extends Component
{
    public function render(): View
    {
        return view('livewire.gallery', [
            'photos' => Photo::visible()->get(),
        ]);
    }
}
