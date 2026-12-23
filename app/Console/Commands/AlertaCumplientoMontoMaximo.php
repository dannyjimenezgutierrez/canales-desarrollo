<?php 

namespace App\Console\Commands;

use App\Extentions\Utils;
use App\Helper\AlertaCumplimientoHelper;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Comando de ejecución, cron Laravel, para las tareas 
 * de examinar y reportar las tareas de montos máximos
 * para incomings y outgoings.
 */
class AlertaCumplientoMontoMaximo extends Command 
{
    public $modulo = "AlertasMontosMaximos";

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cumplimiento:montos_maximos';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Ejecución del chequeo de alertas de cumplimiento de montos máximos Incomings y Outgoings';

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
        try{
            
            echo "\nInvocación comando de alerta cumplimiento de montos máximos";

            $startRange = Carbon::now()->startOfDay();
            $endRange = Carbon::now();

            echo "\n\$Rango desde '{$startRange}' hasta '{$endRange}'";

            $matrizDeAlertas = AlertaCumplimientoHelper::verifyMontosMaximosIndividuales($startRange, $endRange, 0);
            $matrizDeAlertasAcumuladoDiario = AlertaCumplimientoHelper::verifyMontosMaximosAcumulado($startRange, $endRange, 0);
            $matrizDeAlertas = array_merge($matrizDeAlertas,$matrizDeAlertasAcumuladoDiario);

            // Ejecutar las tareas del cron via visual
            AlertaCumplimientoHelper::executeAlertasCumplimiento($startRange, $endRange, 0);
            
            echo "\nEjecución satisfactoria";
            echo "\n\n";

            Utils::MakeLog($this->modulo, 'Se realiza la ejecución alertas de cumplimiento de montos máximos', 
                'Se ejecuta el cron de las alertas de cumplimiento para montos máximos', 0
            );

        } catch (Exception $e) {
            Utils::MakeLog($this->modulo, 
                'Cron ejecución alertas de cumplimiento de montos máximos', 
                'Error en la ejecución del cron de alertas de cumplimiento de montos máximos: ' .  
                $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(),0
            );
            echo "\nError en ejecución de tarea cumplimiento:montos_maximos\n\n";
        }
    }
}
