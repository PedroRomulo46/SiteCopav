<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class AlertaSistemaNotification extends Notification
{
    use Queueable;

    public function __construct(
        public string $titulo,
        public string $mensagem,
        public string $url,
        public string $icone = 'notifications',
        public string $tipo = 'geral' // 'pagamento', 'chat', 'proposta'
    ) {}

    public function via(object $notifiable): array
    {
        // Salva sempre no banco. Se quiser tempo real via Echo quando o Reverb estiver ligado, adicione 'broadcast'.
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'titulo'   => $this->titulo,
            'mensagem' => $this->mensagem,
            'url'      => $this->url,
            'icone'    => $this->icone,
            'tipo'     => $this->tipo,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}