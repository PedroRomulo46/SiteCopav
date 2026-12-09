<div
    id="container-acessibilidade-audio"
    class="fixed right-2 bottom-28 z-50 touch-none select-none"
>
    <button
        type="button"
        id="btn-acessibilidade-audio"
        data-toggle-audio-ajuda
        aria-pressed="false"
        aria-label="Ativar modo de áudio explicativo dos botões"
        title="Clique para ativar ou desativar o áudio de ajuda (arraste para mover)"
        data-audio-ignore="true"
        class="group flex h-12 w-12 items-center justify-center rounded-full shadow-lg border border-sky-700 dark:border-sky-400 bg-sky-600 dark:bg-sky-500 text-white hover:bg-sky-700 dark:hover:bg-sky-400 hover:shadow-xl transition-all duration-200 cursor-pointer touch-none"
    >
        <span
            id="icone-acessibilidade-audio"
            class="material-symbols-outlined text-2xl text-white leading-none"
        >
            accessibility_new
        </span>
    </button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('container-acessibilidade-audio');
    const botoesToggle = Array.from(
        document.querySelectorAll('#btn-acessibilidade-audio, [data-toggle-audio-ajuda]')
    );
    const btnToggle = document.getElementById('btn-acessibilidade-audio');
    const iconeToggle = document.getElementById('icone-acessibilidade-audio');

    if (!container || botoesToggle.length === 0) return;

    const STORAGE_KEY = 'copav_posicao_audio_v1';
    const HIDE_BALL_KEY = 'copav_ocultar_bola_audio';
    const suportaVoz = 'speechSynthesis' in window && typeof SpeechSynthesisUtterance !== 'undefined';
    let modoAudioAtivo = false;
    let ultimoElementoDestacado = null;

    function bolaEstaOculta() {
        try {
            return localStorage.getItem(HIDE_BALL_KEY) === '1';
        } catch (e) {
            return false;
        }
    }

    function aplicarVisibilidadeBola() {
        const oculta = bolaEstaOculta();
        container.classList.toggle('hidden', oculta);

        if (oculta) {
            modoAudioAtivo = false;
            if (suportaVoz) {
                window.speechSynthesis.cancel();
            }
            if (ultimoElementoDestacado) {
                ultimoElementoDestacado.classList.remove('ring-2', 'ring-amber-400', 'ring-offset-2');
                ultimoElementoDestacado = null;
            }
        }
    }

    aplicarVisibilidadeBola();

    window.addEventListener('storage', function (event) {
        if (event.key === HIDE_BALL_KEY) {
            aplicarVisibilidadeBola();
        }
    });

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
        if (!mensagem || bolaEstaOculta()) return;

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

            const iconeExtra = botao.querySelector('.material-symbols-outlined');
            if (iconeExtra && botao !== btnToggle) {
                iconeExtra.textContent = modoAudioAtivo ? 'volume_up' : 'accessibility_new';
            }
        });

        if (btnToggle) {
            if (iconeToggle) {
                iconeToggle.textContent = modoAudioAtivo ? 'volume_up' : 'accessibility_new';
                iconeToggle.classList.add('text-white');
            }

            if (modoAudioAtivo) {
                btnToggle.classList.add('ring-4', 'ring-sky-300/70', 'bg-sky-700', 'dark:bg-sky-600');
                btnToggle.classList.remove('bg-sky-600', 'dark:bg-sky-500');
            } else {
                btnToggle.classList.add('bg-sky-600', 'dark:bg-sky-500');
                btnToggle.classList.remove('ring-4', 'ring-sky-300/70', 'bg-sky-700', 'dark:bg-sky-600');
            }
        }

        if (!modoAudioAtivo && ultimoElementoDestacado) {
            ultimoElementoDestacado.classList.remove('ring-2', 'ring-amber-400', 'ring-offset-2');
            ultimoElementoDestacado = null;
        }
    }

    function alternarModoAudio() {
        if (bolaEstaOculta()) return;

        modoAudioAtivo = !modoAudioAtivo;
        atualizarEstadoBotao();

        if (modoAudioAtivo) {
            falar('Modo de áudio ativado. Clique em qualquer botão ou link da página para ouvir o que ele faz.');
        } else if (suportaVoz) {
            window.speechSynthesis.cancel();
        }
    }

    // --- Lógica de arrastar + encaixe magnético nas laterais ---
    function obterLimitesVerticais(alturaElemento) {
        const isMobile = window.innerWidth < 768;
        const margemTopo = 16;
        const margemBaixo = isMobile ? 84 : 20;
        const minY = margemTopo;
        const maxY = Math.max(minY, window.innerHeight - alturaElemento - margemBaixo);
        return { minY, maxY };
    }

    function posicionarAbsoluto(left, top, animar = false) {
        const rect = container.getBoundingClientRect();
        const largura = rect.width || container.offsetWidth || 48;
        const altura = rect.height || container.offsetHeight || 48;
        const { minY, maxY } = obterLimitesVerticais(altura);

        const margemLateral = 8;
        const maxX = Math.max(margemLateral, window.innerWidth - largura - margemLateral);

        const finalX = Math.min(Math.max(left, margemLateral), maxX);
        const finalY = Math.min(Math.max(top, minY), maxY);

        container.style.right = 'auto';
        container.style.bottom = 'auto';
        container.style.transition = animar
            ? 'left 220ms cubic-bezier(0.22, 1, 0.36, 1), top 220ms cubic-bezier(0.22, 1, 0.36, 1)'
            : 'none';
        container.style.left = `${finalX}px`;
        container.style.top = `${finalY}px`;
    }

    function encaixarNaBordaMaisProxima(topAtual, salvar = true) {
        const rect = container.getBoundingClientRect();
        const largura = rect.width || container.offsetWidth || 48;
        const altura = rect.height || container.offsetHeight || 48;
        const centroX = rect.left + largura / 2;
        const encaixaEsquerda = centroX < window.innerWidth / 2;

        const margemLateral = 8;
        const alvoX = encaixaEsquerda
            ? margemLateral
            : window.innerWidth - largura - margemLateral;

        posicionarAbsoluto(alvoX, topAtual, true);

        if (salvar) {
            const { minY, maxY } = obterLimitesVerticais(altura);
            const yNormalizado = Math.min(Math.max(topAtual, minY), maxY);
            const proporcaoY = maxY > minY ? (yNormalizado - minY) / (maxY - minY) : 0.7;

            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({
                    lado: encaixaEsquerda ? 'esquerda' : 'direita',
                    proporcaoY
                }));
            } catch (e) {}
        }
    }

    function restaurarPosicaoSalva() {
        try {
            const salva = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
            if (!salva || !salva.lado) return;

            requestAnimationFrame(() => {
                const rect = container.getBoundingClientRect();
                const largura = rect.width || container.offsetWidth || 48;
                const altura = rect.height || container.offsetHeight || 48;
                const { minY, maxY } = obterLimitesVerticais(altura);
                const y = minY + (maxY - minY) * Math.min(Math.max(Number(salva.proporcaoY ?? 0.7), 0), 1);
                const x = salva.lado === 'esquerda'
                    ? 8
                    : window.innerWidth - largura - 8;

                posicionarAbsoluto(x, y, false);
            });
        } catch (e) {}
    }

    restaurarPosicaoSalva();

    window.addEventListener('resize', () => {
        const rect = container.getBoundingClientRect();
        if (!rect.width) return;
        encaixarNaBordaMaisProxima(rect.top, false);
    });

    let arrastando = false;
    let moveuSuficiente = false;
    let capturaAtiva = false;
    let offsetX = 0;
    let offsetY = 0;
    let inicioX = 0;
    let inicioY = 0;
    let ignoraProximoClick = false;

    container.addEventListener('pointerdown', function (event) {
        if (bolaEstaOculta()) return;
        if (event.button !== undefined && event.button !== 0 && event.pointerType === 'mouse') return;

        const rect = container.getBoundingClientRect();
        arrastando = true;
        moveuSuficiente = false;
        capturaAtiva = false;
        inicioX = event.clientX;
        inicioY = event.clientY;
        offsetX = event.clientX - rect.left;
        offsetY = event.clientY - rect.top;

        container.style.transition = 'none';
    });

    document.addEventListener('pointermove', function (event) {
        if (!arrastando) return;

        const dx = event.clientX - inicioX;
        const dy = event.clientY - inicioY;

        if (!moveuSuficiente && Math.hypot(dx, dy) > 8) {
            moveuSuficiente = true;
            if (!capturaAtiva && container.setPointerCapture) {
                try {
                    container.setPointerCapture(event.pointerId);
                    capturaAtiva = true;
                } catch (e) {}
            }
            if (btnToggle) {
                btnToggle.classList.add('cursor-grabbing');
                btnToggle.classList.remove('cursor-pointer');
            }
        }

        if (moveuSuficiente) {
            if (event.cancelable) event.preventDefault();
            posicionarAbsoluto(event.clientX - offsetX, event.clientY - offsetY, false);
        }
    }, { passive: false });

    document.addEventListener('touchmove', function (event) {
        if (arrastando && moveuSuficiente && event.cancelable) {
            event.preventDefault();
        }
    }, { passive: false });

    function finalizarArraste(event) {
        if (!arrastando) return;
        arrastando = false;

        if (capturaAtiva && container.releasePointerCapture) {
            try {
                container.releasePointerCapture(event.pointerId);
            } catch (e) {}
            capturaAtiva = false;
        }

        if (btnToggle) {
            btnToggle.classList.remove('cursor-grabbing');
            btnToggle.classList.add('cursor-pointer');
        }

        if (moveuSuficiente) {
            ignoraProximoClick = true;
            const rect = container.getBoundingClientRect();
            encaixarNaBordaMaisProxima(rect.top, true);
            setTimeout(() => {
                ignoraProximoClick = false;
            }, 80);
        } else {
            ignoraProximoClick = true;
            alternarModoAudio();
            setTimeout(() => {
                ignoraProximoClick = false;
            }, 80);
        }
    }

    document.addEventListener('pointerup', finalizarArraste);
    document.addEventListener('pointercancel', finalizarArraste);

    botoesToggle.forEach(botao => {
        botao.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (ignoraProximoClick) {
                ignoraProximoClick = false;
                return;
            }

            alternarModoAudio();
        });
    });

    document.addEventListener('click', function (event) {
        if (!modoAudioAtivo || bolaEstaOculta()) return;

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