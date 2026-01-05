<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\WSR\Chat;
use PhpImap\Mailbox;
use App\WSR\Receiver;
use App\EmailReceivers;
use App\Http\Controllers\WcController;
use Illuminate\Http\Request;
// use PhpImap\Fixtures\Mailbox;
use App\Mail\WiserChannelEmail;
use Illuminate\Support\Facades\Artisan;

class NgAcompanhamentoCron extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'acompanhamento:cron';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Importação de arquivo de carga.';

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
        // Artisan::call('queue:restart');
        // Artisan::call('queue:work');
    }
}
