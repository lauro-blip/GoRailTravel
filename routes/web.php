<?php

use App\Http\Controllers\ContentController;
use Illuminate\Support\Facades\Route;

// Public URLs are stored in the database; the page designs are built in the next phase.
Route::fallback(ContentController::class);
