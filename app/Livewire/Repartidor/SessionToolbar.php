<?php

namespace App\Livewire\Repartidor;

use App\Support\RepartidorSessionService;
use Livewire\Component;

class SessionToolbar extends Component
{
    public const LIVEWIRE_MEMO_NAME = 'repartidor.session-toolbar';

    public function open(): void
    {
        if (RepartidorSessionService::openSession(auth()->user())) {
            $this->redirect(route('filament.repartidor.resources.pedidos.index'));
        }
    }

    public function close(): void
    {
        if (RepartidorSessionService::closeSession(auth()->user())) {
            $this->redirect(route('filament.repartidor.pages.sesion-turno'));
        }
    }

    public function render()
    {
        return view('livewire.repartidor.session-toolbar');
    }
}
