<div class="fixed bottom-5 left-5 z-50 hidden md:block">
    <button
        type="button"
        id="btn-acessibilidade-audio"
        data-toggle-audio-ajuda
        aria-pressed="false"
        aria-label="Ativar modo de áudio explicativo dos botões"
        title="Ativar ou desativar explicação por áudio ao clicar nos botões"
        data-audio-ignore="true"
        class="group flex items-center gap-2.5 px-4 py-3 rounded-full shadow-lg border border-gray-200 dark:border-[#273449] bg-white dark:bg-[#111827] text-gray-800 dark:text-gray-100 hover:shadow-xl hover:-translate-y-0.5 transition-all duration-200 cursor-pointer"
    >
        <span
            id="icone-acessibilidade-audio"
            class="material-symbols-outlined text-xl text-[#236350] dark:text-emerald-400 leading-none"
        >
            hearing
        </span>
        <span
            id="texto-acessibilidade-audio"
            class="text-xs sm:text-sm font-semibold whitespace-nowrap"
        >
            Áudio de ajuda
        </span>
    </button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const botoesToggle = Array.from(
        document.querySelectorAll('#btn-acessibilidade-audio, [data-toggle-audio-ajuda]')
    );
    const btnToggle = document.getElementById('btn-acessibilidade-audio');
    const textoToggle = document.getElementById('texto-acessibilidade-audio');
    const iconeToggle = document.getElementById('icone-acessibilidade-audio');

    if (botoesToggle.length === 0) return;

    const suportaVoz = 'speechSynthesis' in window && typeof SpeechSynthesisUtterance !== 'undefined';
    let modoAudioAtivo = false;
    let ultimoElementoDestacado = null;

    if (suportaVoz) {
        window.speechSynthesis.getVoices();
        window.speechSynthesis.onvoiceschanged = function () {
            window.speechSynthesis.getVoices();
        };
    }

    function escolherMelhorVozPtBr() {
        const vozes = window.speechSynthesis.getVoices() || [];
        const ptVoices = vozes.filter(v => v.lang && v.lang.toLowerCase().startsWith('pt'));

        if (ptVoices.length === 0) return null;

        const preferida = ptVoices.find(v => (v.name || '').toLowerCase().includes('daniel'));

        return preferida || ptVoices[0];
    }

    function falar(mensagem) {
        if (!mensagem) return;

        if (!suportaVoz) {
            alert(mensagem);
            return;
        }

        const executarFala = () => {
            const utterance = new SpeechSynthesisUtterance(mensagem);
            utterance.lang = 'pt-BR';
            utterance.rate = 1.25;
            utterance.pitch = 1.02;

            const vozEscolhida = escolherMelhorVozPtBr();
            if (vozEscolhida) {
                utterance.voice = vozEscolhida;
            }

            window.speechSynthesis.speak(utterance);
        };

        if (window.speechSynthesis.speaking || window.speechSynthesis.pending) {
            window.speechSynthesis.cancel();
            setTimeout(executarFala, 30);
        } else {
            executarFala();
        }
    }

    function destacarElemento(elemento) {
        if (ultimoElementoDestacado) {
            ultimoElementoDestacado.classList.remove('ring-2', 'ring-amber-400', 'ring-offset-2');
        }
        elemento.classList.add('ring-2', 'ring-amber-400', 'ring-offset-2');
        ultimoElementoDestacado = elemento;
    }

    function atualizarEstadoBotao() {
        botoesToggle.forEach(botao => {
            botao.setAttribute('aria-pressed', modoAudioAtivo ? 'true' : 'false');
            botao.classList.toggle('bg-[#236350]', modoAudioAtivo);
            botao.classList.toggle('ring-2', modoAudioAtivo);
            botao.classList.toggle('ring-amber-300', modoAudioAtivo);

            const iconeExtra = botao.querySelector('.material-symbols-outlined');
            if (iconeExtra && botao !== btnToggle) {
                iconeExtra.textContent = modoAudioAtivo ? 'volume_up' : 'hearing';
            }
        });

        if (btnToggle) {
            if (textoToggle) {
                textoToggle.textContent = modoAudioAtivo
                    ? 'Áudio ativo (clique para sair)'
                    : 'Áudio de ajuda';
            }

            if (iconeToggle) {
                iconeToggle.textContent = modoAudioAtivo ? 'volume_up' : 'hearing';
                iconeToggle.classList.toggle('text-white', modoAudioAtivo);
                iconeToggle.classList.toggle('text-[#236350]', !modoAudioAtivo);
                iconeToggle.classList.toggle('dark:text-emerald-400', !modoAudioAtivo);
            }

            if (modoAudioAtivo) {
                btnToggle.classList.remove('bg-white', 'dark:bg-[#111827]', 'text-gray-800', 'dark:text-gray-100');
                btnToggle.classList.add('bg-[#236350]', 'text-white', 'ring-4', 'ring-emerald-500/30');
            } else {
                btnToggle.classList.add('bg-white', 'dark:bg-[#111827]', 'text-gray-800', 'dark:text-gray-100');
                btnToggle.classList.remove('bg-[#236350]', 'text-white', 'ring-4', 'ring-emerald-500/30');
            }
        }

        if (!modoAudioAtivo && ultimoElementoDestacado) {
            ultimoElementoDestacado.classList.remove('ring-2', 'ring-amber-400', 'ring-offset-2');
            ultimoElementoDestacado = null;
        }
    }

    function alternarModoAudio() {
        modoAudioAtivo = !modoAudioAtivo;
        atualizarEstadoBotao();

        if (modoAudioAtivo) {
            falar('Modo de áudio ativado. Clique em qualquer botão ou link da página para ouvir o que ele faz.');
        } else if (suportaVoz) {
            window.speechSynthesis.cancel();
        }
    }

    botoesToggle.forEach(botao => {
        botao.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            alternarModoAudio();
        });
    });

    document.addEventListener('click', function (event) {
        if (!modoAudioAtivo) return;

        if (event.target.closest('#btn-acessibilidade-audio, [data-toggle-audio-ajuda], [data-audio-ignore="true"]')) {
            return;
        }

        const alvo = event.target.closest('button, a[href], [role="button"], [data-audio-desc]');
        if (!alvo) return;

        const isMenuToggle =
            alvo.matches('[data-audio-menu="true"], [aria-haspopup="true"], [aria-haspopup="menu"], [aria-expanded]') ||
            Boolean(alvo.closest('[data-audio-menu="true"]'));

        if (!isMenuToggle) {
            event.preventDefault();
            event.stopPropagation();
            event.stopImmediatePropagation();
        }

        destacarElemento(alvo);

        const textoBotao = alvo.innerText ? alvo.innerText.replace(/\s+/g, ' ').trim() : '';
        const descricao =
            alvo.getAttribute('data-audio-desc') ||
            alvo.getAttribute('aria-label') ||
            alvo.getAttribute('title') ||
            (textoBotao ? `Botão ${textoBotao}.` : 'Botão de ação.');

        falar(descricao);
    }, true);
});
</script>