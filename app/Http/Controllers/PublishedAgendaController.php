<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use Illuminate\Contracts\View\View;

class PublishedAgendaController extends Controller
{
    public function index(): View
    {
        $agendas = Agenda::publishedActive()
            ->with(['media' => fn ($query) => $query->approvedPublic()])
            ->orderBy('starts_at')->orderBy('id')->paginate(9);

        return view('pages.agendas.index', compact('agendas'));
    }

    public function show(Agenda $agenda): View
    {
        $agenda = Agenda::publishedActive()->with(['media' => fn ($query) => $query->approvedPublic()])
            ->whereKey($agenda->getKey())->firstOrFail();

        return view('pages.agendas.show', compact('agenda'));
    }
}
