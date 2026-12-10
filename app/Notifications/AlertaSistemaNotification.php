<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;

class AlertaSistemaNotification extends Notification implements ShouldBroadcastNow
{
    use Queueable;

    public function __construct(
        public string $titulo,
        public string $mensagem,
        public string $url,
        public string $icone = 'notifications',
        public string $tipo = 'geral', // 'pagamento', 'chat', 'proposta', 'geral'
        public ?string $grupoChave = null // ex.: 'proposta_produto_12' ou 'proposta_demanda_5'
    ) {}

    public function via(object $notifiable): array
    {
        $prefs = is_array($notifiable->preferencias_notificacoes ?? null)
            ? $notifiable->preferencias_notificacoes
            : [];

        $habilitado = (bool) ($prefs[$this->tipo] ?? true);

        if (! $habilitado) {
            return [];
        }

        $canais = ['database'];

        if (config('broadcasting.default') && config('broadcasting.default') !== 'null') {
            $canais[] = 'broadcast';
        }

        return $canais;
    }

    public function toArray(object $notifiable): array
    {
        return [
            'titulo'      => $this->titulo,
            'mensagem'    => $this->mensagem,
            'url'         => $this->url,
            'icone'       => $this->icone,
            'tipo'        => $this->tipo,
            'grupo_chave' => $this->grupoChave,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }
}