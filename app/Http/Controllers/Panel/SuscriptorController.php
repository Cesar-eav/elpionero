<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Suscriptor;
use Illuminate\View\View;

/** Correos anotados en el boletín: solo se miran */
class SuscriptorController extends Controller
{
    public function index(): View
    {
        return view('panel.suscriptores.index', [
            'suscriptores' => Suscriptor::latest()->latest('id')->paginate(50),
        ]);
    }
}
