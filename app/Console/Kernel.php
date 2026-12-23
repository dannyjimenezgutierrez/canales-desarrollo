<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\cumplimiento::class,
        Commands\consultaCumplimiento::class,
        Commands\api_Bancamiga_transfer::class,
        Commands\incomingAuto::class,
        Commands\api_Bancamiga_masivo::class,
        Commands\tdc_token::class,
        Commands\tdc_plasticos::class,
        Commands\tdc_reposicion::class,
        Commands\tdc_movimiento::class,
        Commands\tdc_comision_mensual::class,
        Commands\tdc_comision_anual::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param \Illuminate\Console\Scheduling\Schedule $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
//        $schedule->command('inspire')->hourly();
        $schedule->command('cumplimiento:lista')->cron("00 19 * * 5");
        $schedule->command('consultaCumplimiento:consulta')->cron("00 23 * * 5");
        $schedule->command('bancamiga:transfer')->everyMinute();

        $schedule->command('pagosMasivos:masivo')->everyMinute();


        $schedule->command('incomingAuto:consulta')->everyMinute();

        $schedule->command('tdp:taxanual')->cron("00 00 * * *");

        $schedule->command('notificacion:vencida')->cron("00 00 * * *");

        $schedule->command('cumplimiento:montos_maximos')->cron("00 23 * * *");

    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
