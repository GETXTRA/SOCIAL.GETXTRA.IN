<?php

namespace App\Notifications;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkspaceInvitationNotification extends Notification
{
    public function __construct(
        public Workspace $workspace,
        public User $inviter,
        public string $token,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__(':name invited you to :workspace on :app', [
                'name' => $this->inviter->name,
                'workspace' => $this->workspace->name,
                'app' => brand()['name'],
            ]))
            ->line(__(':name invited you to collaborate in the :workspace workspace.', [
                'name' => $this->inviter->name,
                'workspace' => $this->workspace->name,
            ]))
            ->action(__('Accept invitation'), route('invitations.show', $this->token))
            ->line(__('This invitation expires in 7 days. If you were not expecting it, you can ignore this email.'));
    }
}
