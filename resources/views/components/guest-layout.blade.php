@props(['title' => null, 'bare' => false])
@include('layouts.guest', ['title' => $title, 'bare' => $bare, 'slot' => $slot])
