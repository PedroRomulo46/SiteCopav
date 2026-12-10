<script>
    document.addEventListener('DOMContentLoaded', function () {
        const grade = document.getElementById('grade-vitrine');
        const ordenar = document.getElementById('ordenar-vitrine');
        const paginacaoContainer = document.getElementById('paginacao-vitrine');
        const btnAnterior = document.getElementById('vitrine-pagina-anterior');
        const btnProxima = document.getElementById('vitrine-proxima-pagina');
        const infoPagina = document.getElementById('vitrine-info-pagina');

        if (!grade || !ordenar) return;

        const POR_PAGINA = 10;
        let paginaAtual = 1;

        const atualizarEstadoBotao = (btn, desabilitado) => {
            if (!btn) return;
            btn.disabled = desabilitado;
            btn.classList.toggle('opacity-40', desabilitado);
            btn.classList.toggle('cursor-not-allowed', desabilitado);
            btn.classList.toggle('hover:bg-gray-100', !desabilitado);
            btn.classList.toggle('dark:hover:bg-[#1c273b]', !desabilitado);
            btn.classList.toggle('cursor-pointer', !desabilitado);
        };

        const atualizarPaginacao = (rolarParaTopo = false) => {
            const cards = Array.from(grade.querySelectorAll('.card-vitrine'));
            const totalPaginas = Math.max(1, Math.ceil(cards.length / POR_PAGINA));
            paginaAtual = Math.min(Math.max(1, paginaAtual), totalPaginas);

            const inicio = (paginaAtual - 1) * POR_PAGINA;
            const fim = inicio + POR_PAGINA;

            cards.forEach((card, i) => card.classList.toggle('hidden', i < inicio || i >= fim));

            if (paginacaoContainer && btnAnterior && btnProxima && infoPagina) {
                const mostrar = totalPaginas > 1;
                paginacaoContainer.classList.toggle('hidden', !mostrar);
                paginacaoContainer.classList.toggle('flex', mostrar);

                if (mostrar) {
                    infoPagina.innerHTML = `Página <strong>${paginaAtual}</strong> de <strong>${totalPaginas}</strong>`;
                    atualizarEstadoBotao(btnAnterior, paginaAtual <= 1);
                    atualizarEstadoBotao(btnProxima, paginaAtual >= totalPaginas);
                }
            }

            if (rolarParaTopo) {
                grade.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        };

        const ordenarVitrine = () => {
            const cards = Array.from(grade.querySelectorAll('.card-vitrine')).sort((a, b) => {
                if (ordenar.value === 'menor-preco') return Number(a.dataset.valor || 0) - Number(b.dataset.valor || 0);
                if (ordenar.value === 'maior-preco') return Number(b.dataset.valor || 0) - Number(a.dataset.valor || 0);
                if (ordenar.value === 'nome') return (a.dataset.nome || '').localeCompare(b.dataset.nome || '', 'pt-BR');
                return Number(b.dataset.id || 0) - Number(a.dataset.id || 0);
            });

            cards.forEach(card => grade.appendChild(card));
            paginaAtual = 1;
            atualizarPaginacao(false);
        };

        btnAnterior?.addEventListener('click', () => {
            if (paginaAtual > 1) {
                paginaAtual--;
                atualizarPaginacao(true);
            }
        });

        btnProxima?.addEventListener('click', () => {
            const totalPaginas = Math.max(1, Math.ceil(grade.querySelectorAll('.card-vitrine').length / POR_PAGINA));
            if (paginaAtual < totalPaginas) {
                paginaAtual++;
                atualizarPaginacao(true);
            }
        });

        ordenar.addEventListener('change', ordenarVitrine);
        ordenarVitrine();
    });

    window.addEventListener('load', function () {
        if (!window.Echo) return;

        @auth
            @if(auth()->user()->isFornecedor() && auth()->user()->fornecedor)
                const canal = window.Echo.private(`fornecedor.{{ auth()->user()->fornecedor->id }}`);

                canal.listen('.proposta.criada', (event) => {
                    const ofertaId = Number(event.proposta?.oferta_id || 0);
                    if (!ofertaId) return;

                    const card = document.querySelector(`.card-oferta-fornecedor[data-oferta-id="${ofertaId}"]`);
                    if (card) {
                        const novoTotal = Number(card.dataset.novasPropostas || 0) + 1;
                        card.dataset.novasPropostas = novoTotal;

                        const contador = card.querySelector('.contador-propostas-oferta');
                        if (contador) {
                            contador.textContent = novoTotal;
                            contador.classList.remove('hidden');
                            contador.classList.add('inline-flex', 'proposta-nova');
                            contador.style.display = 'inline-flex';
                        }

                        card.parentElement?.prepend(card);
                    }

                    const contadorGeral = document.getElementById('contador-novas-propostas');
                    const indicadorGeral = document.getElementById('indicador-novas-propostas');
                    if (contadorGeral && indicadorGeral) {
                        const novoTotal = Number(contadorGeral.textContent.trim() || 0) + 1;
                        contadorGeral.textContent = novoTotal;
                        indicadorGeral.style.display = 'inline-flex';
                        indicadorGeral.title = `${novoTotal} ${novoTotal === 1 ? 'nova proposta' : 'novas propostas'}`;
                    }
                });
            @endif
        @endauth
    });
</script>