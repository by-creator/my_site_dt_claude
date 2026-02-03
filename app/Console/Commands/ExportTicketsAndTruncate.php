<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use App\Exports\TicketsDetailExport;
use App\Mail\TicketsExportMail;
use App\Models\Ticket;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ExportTicketsAndTruncate extends Command
{
    protected $signature = 'tickets:export-and-truncate';
    protected $description = 'Export des tickets, envoi par mail puis purge de la table';

    public function handle()
    {
        $date = now()->format('Y-m-d');
        $fileName = "tickets_{$date}.xlsx";
        $filePath = "exports/{$fileName}"; // toujours slash
        $fullPath = Storage::disk('local')->path($filePath);

        // Destinataires
        $to = ['noreplysitedt@gmail.com'];
        $cc = ['marcdamien04@gmail.com'];

        // Créer le dossier si nécessaire
        Storage::disk('local')->makeDirectory('exports');

        // Vérifier tickets à exporter
        $ticketCount = Ticket::whereNotNull('appel_at')->whereNotNull('termine_at')->count();
        if ($ticketCount === 0) {
            $this->warn('Aucun ticket à exporter');
            return Command::SUCCESS;
        }
        $this->info("Tickets à exporter : {$ticketCount}");

        // Créer l’export
        $request = new Request(['date' => $date]);
        $stored = Excel::store(new TicketsDetailExport($request), $filePath, 'local');

        $this->info('Excel::store() returned: ' . ($stored ? 'true' : 'false'));
        $this->info('Chemin du fichier : ' . $fullPath);

        if (! $stored || ! file_exists($fullPath)) {
            $this->error("Export non généré : {$fullPath}");
            return Command::FAILURE;
        }

        try {
            // Envoyer le mail
            Mail::to($to)
                ->cc($cc)
                ->send((new TicketsExportMail($date))->attach($fullPath));

            // Supprimer fichier
            Storage::disk('local')->delete($filePath);

            // Purge table
            Ticket::truncate();

            $this->info('Mail envoyé, fichier supprimé, table tickets vidée.');
            return Command::SUCCESS;

        } catch (TransportExceptionInterface $e) {
            $this->error('Échec de l’envoi du mail : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
