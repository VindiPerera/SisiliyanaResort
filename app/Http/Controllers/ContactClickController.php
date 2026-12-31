<?php

namespace App\Http\Controllers;

use App\Models\ContactClick;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ContactClickController extends Controller
{
    public function __invoke(Request $request): Response
    {
        ContactClick::create($request->validate([
            'kind' => ['required', 'in:call,whatsapp'],
            'page' => ['required', 'string', 'max:200', 'starts_with:/'],
            'service' => ['required', 'in:rooms,restaurant,day-out,wedding,general'],
        ]));

        return response()->noContent();
    }
}
