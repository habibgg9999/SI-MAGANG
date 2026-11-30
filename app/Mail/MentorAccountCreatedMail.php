<?php

namespace App\Mail;

use App\Models\InternshipApplication;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MentorAccountCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public User $mentor,
        public string $rawPassword,
        public InternshipApplication $application
    ) {
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $companyName = $this->application->company?->name ?? 'Instansi Mitra';

        return new Envelope(
            subject: "[SIMAGANG] Penetapan Mentor Industri & Akses Akun: {$companyName}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        $group = $this->application->group()->with(['leader', 'activeMembers.user'])->first();
        $company = $this->application->company;

        return new Content(
            view: 'emails.mentor_account_created',
            with: [
                'mentor'      => $this->mentor,
                'rawPassword' => $this->rawPassword,
                'application' => $this->application,
                'group'       => $group,
                'company'     => $company,
                'loginUrl'    => url('/login'),
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
