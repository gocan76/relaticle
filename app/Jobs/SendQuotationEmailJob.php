<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Mail\QuotationMail;
use App\Models\Quotation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

final class SendQuotationEmailJob implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels;

    public function __construct(
        public string $quotationId,
        public string $recipientEmail,
        public string $message,
        public array $cc = [],
        public array $bcc = [],
    ) {}

    public function handle(): void
    {
        $quotation = Quotation::query()
            ->with(['company', 'team'])
            ->find($this->quotationId);

        if ($quotation === null) {
            return;
        }

        $mail = Mail::to($this->recipientEmail);

        if ($this->cc !== []) {
            $mail->cc($this->cc);
        }

        if ($this->bcc !== []) {
            $mail->bcc($this->bcc);
        }

        $mail->send(new QuotationMail($quotation, $this->message));
    }
}
