<?php

declare(strict_types=1);

use Domain\Dfr\Livewire\FactPage;
use Domain\Dfr\Livewire\FactsPage;
use Domain\Dfr\Livewire\ThingPage;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->group(function () {
    Route::view('/', 'dfr::start')->name('dfr.things');
    Route::livewire('/things/{id}', ThingPage::class)->name('dfr.thing');
    Route::livewire('/facts', FactsPage::class)->name('dfr.facts');
    Route::livewire('/facts/{name}', FactPage::class)->name('dfr.fact');
});
