<?php

declare(strict_types=1);

use Hwkdo\IntranetAppWorkflows\Database\Seeders\MaAustrittWorkflowSeeder;
use Hwkdo\IntranetAppWorkflows\Database\Seeders\MaNeuWorkflowSeeder;
use Hwkdo\IntranetAppWorkflows\Database\Seeders\MaUmsetzungWorkflowSeeder;
use Hwkdo\IntranetAppWorkflows\Services\OpenFlowAssigneeRepair;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new MaNeuWorkflowSeeder)->seed();
        (new MaUmsetzungWorkflowSeeder)->seed();
        (new MaAustrittWorkflowSeeder)->seed();

        app(OpenFlowAssigneeRepair::class)->repair();
    }

    public function down(): void
    {
        // Definitionen und bereits gesetzte Empfänger bleiben erhalten.
    }
};
