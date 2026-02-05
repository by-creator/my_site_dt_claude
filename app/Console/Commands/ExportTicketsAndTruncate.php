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
        // 1️⃣ Date d’hier
        $yesterday = now()->subDay();

        // Pour SQL
        $sqlDate = $yesterday->format('Y-m-d');

        // Pour affichage / nom de fichier / mail
        $displayDate = $yesterday->format('d-m-Y');


        // 2️⃣ Chemins et fichiers
        $fileName = "tickets_{$displayDate}.xlsx";
        $filePath = "exports/{$fileName}";
        $fullPath = Storage::disk('local')->path($filePath);

        // 3️⃣ Destinataires
        $to = ['aliounebadara.sy@dakar-terminal.com'];
        $cc = ['moussa.thiaw@dakar-terminal.com', 'cheikh.aw@dakar-terminal.com', 'marc.bongoyeba@dakar-terminal.com'];

        // 4️⃣ Créer dossier si nécessaire
        Storage::disk('local')->makeDirectory('exports');

        // 5️⃣ Vérifier qu’il y a des tickets à exporter
        $ticketCount = Ticket::whereNotNull('appel_at')
            ->whereNotNull('termine_at')
            ->count();

        if ($ticketCount === 0) {
            $this->warn('Aucun ticket à exporter');
            return Command::SUCCESS;
        }
        $this->info("Tickets à exporter : {$ticketCount}");

        // 6️⃣ Préparer l’export
        $request = new Request(['date' => $sqlDate]);
        $stored = Excel::store(new TicketsDetailExport($request), $filePath, 'local');

        $this->info('Excel::store() returned: ' . ($stored ? 'true' : 'false'));
        $this->info('Chemin du fichier : ' . $fullPath);

        if (! $stored || ! file_exists($fullPath)) {
            $this->error("Export non généré : {$fullPath}");
            return Command::FAILURE;
        }

        try {
            // 7️⃣ Envoyer le mail avec pièce jointe
            Mail::to($to)
                ->cc($cc)
                ->send((new TicketsExportMail($displayDate))->attach($fullPath));

            // 8️⃣ Supprimer le fichier après succès
            Storage::disk('local')->delete($filePath);

            // 9️⃣ Purge table tickets
            Ticket::truncate();

            $this->info('Mail envoyé, fichier supprimé, table tickets vidée.');
            return Command::SUCCESS;
        } catch (TransportExceptionInterface $e) {
            $this->error('Échec de l’envoi du mail : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
