<?php

use App\Support\DestinationsMenu;
use Illuminate\Database\Migrations\Migration;

/** Region > country > city lists in the Destinations menu, taken from the real pages. */
return new class extends Migration
{
    public function up(): void
    {
        DestinationsMenu::rebuild();
    }

    public function down(): void
    {
        // Nothing to undo: the previous lists were typed in by hand.
    }
};
