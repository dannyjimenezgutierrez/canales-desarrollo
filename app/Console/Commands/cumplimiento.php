<?php

namespace App\Console\Commands;

use App\Http\Controllers\CumplimientoController;
use App\Models\sys_apps;
use App\Models\sys_areas;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;


class cumplimiento extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cumplimiento:lista';

    /**
     * The console command description.
     *
     *
     * @var string
     */
    protected $description = 'Envio de Usuarios al servicio de listas de sancionados ';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        CumplimientoController::lista();
    }


}
