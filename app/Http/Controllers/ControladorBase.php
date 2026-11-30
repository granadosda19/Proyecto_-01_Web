<?php

namespace App\Http\Controllers;

use App\Traits\RespuestaJsonEstandar;
use Illuminate\Routing\Controller;

abstract class ControladorBase extends Controller
{
    use RespuestaJsonEstandar;
}
