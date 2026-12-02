<?php

namespace App\Events;

use App\Models\Mensagem;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MensagemEnviada implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Mensagem $mensagem
    ) {
        $this->mensagem->loadMissing('usuario', 'chat', 'proposta.negociacao.oferta.produto');
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.' . $this->mensagem->chat_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'mensagem.enviada';
    }

    public function broadcastWith(): array
    {
        $proposta = $this->mensagem->proposta;

        return [
            'id' => $this->mensagem->id,
            'chat_id' => $this->mensagem->chat_id,
            'assunto_chat_id' => $this->mensagem->assunto_chat_id,
            'proposta_id' => $this->mensagem->proposta_id,
            'proposta' => $proposta ? [
                'id' => $proposta->id,
                'negociacao_id' => $proposta->negociacao_id,
                'valor' => (float) $proposta->valor,
                'quantidade' => (float) $proposta->quantidade,
                'unidade' => $proposta->negociacao?->oferta?->unidade ?? '',
                'produto' => $proposta->negociacao?->oferta?->produto?->nome ?? 'Proposta',
                'status' => $proposta->status,
            ] : null,
            'usuario_id' => $this->mensagem->usuario_id,
            'nome' => $this->mensagem->usuario->nome ?? 'Participante',
            'conteudo' => $this->mensagem->conteudo,
            'imagem_url' => $this->mensagem->imagem
                ? asset('storage/' . ltrim($this->mensagem->imagem, '/'))
                : null,
            'created_at' => $this->mensagem->created_at->utc()->toISOString(),
        ];
    }
}
