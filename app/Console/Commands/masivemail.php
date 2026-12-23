<?php

namespace App\Console\Commands;

use App\Mail\sendMasiveMail;
use App\Models\Clientesacceso;
use Illuminate\Console\Command;

class masivemail extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'email:masivo';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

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
        $index = 0;
        $this->info(date('Y-m-d H:i:s'));
        $data = Clientesacceso::select('acceso_email')
            ->where('acceso_stat', 1)
            ->groupBy('acceso_email')
            ->get();
        foreach ($data as $datum) {
            try {
                $email = strtolower(trim($datum->acceso_email));
                $index ++;
                $this->info("{$index} - {$email}");
                \Mail::to($email)->send(new sendMasiveMail($email));
            } catch (\Exception $e) {
                $this->error($e->getFile());
                $this->error($e->getLine());
                $this->error($e->getMessage());
            }
        }

        $this->info(date('Y-m-d H:i:s'));
        $this->info("{$index} emails enviados");

    }
}
