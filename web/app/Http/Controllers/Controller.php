<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

abstract class Controller
{
    // $this->authorize() y $this->validate() en los controladores.
    use AuthorizesRequests, ValidatesRequests;
}
