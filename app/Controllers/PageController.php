<?php
namespace App\Controllers;

final class PageController
{
    public function terms(): string
    {
        return view('pages/terms', ['title' => 'Terms'], 'layouts/plain');
    }

    public function privacy(): string
    {
        return view('pages/privacy', ['title' => 'Privacy notice'], 'layouts/plain');
    }
}
