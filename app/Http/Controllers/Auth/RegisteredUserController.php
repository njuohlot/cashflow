<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        throw new NotFoundHttpException();
    }

    public function store()
    {
        throw new NotFoundHttpException();
    }
}
