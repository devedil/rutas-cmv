<?php
// app/Http/Controllers/TasaCambioController.php

namespace App\Http\Controllers;

use App\Services\TasaCambioService;
use Illuminate\Http\Request;

class TasaCambioController extends Controller
{
    public function __construct(private TasaCambioService $tasaCambioService) {}

    public function actual()
    {
        return response()->json($this->tasaCambioService->obtenerTasaDelDia());
    }
}