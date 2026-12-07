<script>
window.chatFlutuante = function () {
    return {
        chatAberto: false,
        participanteOnline: false,
        timerPresenca: null,
        conversas: [],
        carregando: false,
        conversasCarregadas: false,
        erro: '',
        conversaSelecionada: null,
        assuntoSelecionadoId: null,
        cardNegociacaoAberto: false,
        mensagens: [],
        marcadorNovasMensagens: { primeiraId: null, quantidade: 0 },
        carregandoMensagens: false,
        erroMensagens: '',
        mensagemNova: '',
        enviandoMensagem: false,
        usuarioId: {{ (int) auth()->id() }},
        csrfToken: @json(csrf_token()),
        urlConversas: @json(route('chat.conversas')),
        totalNaoLidas: 0,
        chatIdAtivo: null,
        canaisInscritos: [],
        chaveEstadoChat: 'sitecopav_chat_estado_{{ auth()->id() }}',
        requisicaoMensagens: 0,
        eventosPendentes: [],
        timerPressaoLonga: null,
        pressionouLongo: false,
        urlChatIndex: '/chat',

        // --- VISUALIZADOR DE IMAGENS (LIGHTBOX + ZOOM) ---
        galeriaLightboxUrls: [],
        indiceLightboxAtual: 0,
        escalaLightbox: 1,
        panXLightbox: 0,
        panYLightbox: 0,
        _pincaDistInicial: 0,
        _pincaEscalaInicial: 1,
        _toqueInicioX: 0,
        _toqueInicioY: 0,
        _toqueUltimoX: 0,
        _toqueUltimoY: 0,
        _ultimoToqueEm: 0,
        _pincaAtiva: false,
        _arrastandoMouseLightbox: false,
        _mouseUltimoX: 0,
        _mouseUltimoY: 0,
        _keydownLightboxHandler: null,

        get imagemAmpliadaUrl() {
            return this.galeriaLightboxUrls[this.indiceLightboxAtual] || null;
        },

        limitarPanLightbox() {
            const palco = this.$refs.palcoLightboxFlutuante;
            const img = this.$refs.imgLightboxFlutuante;
            if (!palco || !img) return;

            const rectPalco = palco.getBoundingClientRect();
            const baseW = img.clientWidth || rectPalco.width;
            const baseH = img.clientHeight || rectPalco.height;

            const maxX = Math.max(0, (baseW * this.escalaLightbox - rectPalco.width) / 2);
            const maxY = Math.max(0, (baseH * this.escalaLightbox - rectPalco.height) / 2);

            this.panXLightbox = Math.min(maxX, Math.max(-maxX, this.panXLightbox));
            this.panYLightbox = Math.min(maxY, Math.max(-maxY, this.panYLightbox));
        },

        estiloImagemLightbox() {
            return `transform: translate3d(${this.panXLightbox}px, ${this.panYLightbox}px, 0) scale(${this.escalaLightbox});`;
        },

        abrirLightboxMensagem(url) {
            if (!url) return;
            const urls = (this.mensagens || [])
                .map(m => m.imagem_url)
                .filter(Boolean);

            this.galeriaLightboxUrls = urls.includes(url) ? urls : [url];
            this.indiceLightboxAtual = Math.max(0, this.galeriaLightboxUrls.indexOf(url));
            this.resetarZoomLightbox();

            if (!this._keydownLightboxHandler) {
                this._keydownLightboxHandler = (e) => {
                    if (!this.imagemAmpliadaUrl) return;
                    if (e.key === 'Escape') this.fecharLightboxMensagem();
                    if (e.key === 'ArrowLeft') this.irParaImagemLightbox(-1);
                    if (e.key === 'ArrowRight') this.irParaImagemLightbox(1);
                };
                window.addEventListener('keydown', this._keydownLightboxHandler);
            }
        },

        fecharLightboxMensagem() {
            this.galeriaLightboxUrls = [];
            this.indiceLightboxAtual = 0;
            this.resetarZoomLightbox();
            this._arrastandoMouseLightbox = false;
            this._pincaAtiva = false;
        },

        irParaImagemLightbox(delta) {
            const prox = this.indiceLightboxAtual + delta;
            if (prox < 0 || prox >= this.galeriaLightboxUrls.length) return;
            this.indiceLightboxAtual = prox;
            this.resetarZoomLightbox();
        },

        resetarZoomLightbox() {
            this.escalaLightbox = 1;
            this.panXLightbox = 0;
            this.panYLightbox = 0;
        },

        aplicarZoomLightbox(novaEscala, clientX = null, clientY = null) {
            const anterior = this.escalaLightbox;
            this.escalaLightbox = Math.min(4, Math.max(1, novaEscala));

            if (this.escalaLightbox === 1) {
                this.panXLightbox = 0;
                this.panYLightbox = 0;
                return;
            }

            const img = this.$refs.imgLightboxFlutuante;
            if (img && clientX !== null && clientY !== null) {
                const rect = img.getBoundingClientRect();
                const dx = clientX - (rect.left + rect.width / 2);
                const dy = clientY - (rect.top + rect.height / 2);
                const prop = this.escalaLightbox / anterior;
                this.panXLightbox = this.panXLightbox * prop + dx * (1 - prop);
                this.panYLightbox = this.panYLightbox * prop + dy * (1 - prop);
            }

            this.$nextTick(() => this.limitarPanLightbox());
        },

        aoWheelLightbox(e) {
            const fator = e.deltaY < 0 ? 1.2 : 1 / 1.2;
            this.aplicarZoomLightbox(this.escalaLightbox * fator, e.clientX, e.clientY);
        },

        aoDuploCliqueLightbox(e) {
            if (this.escalaLightbox > 1.05) {
                this.resetarZoomLightbox();
            } else {
                this.aplicarZoomLightbox(2.5, e.clientX, e.clientY);
            }
        },

        aoMouseDownLightbox(e) {
            if (e.button !== 0 || this.escalaLightbox <= 1) return;
            this._arrastandoMouseLightbox = true;
            this._mouseUltimoX = e.clientX;
            this._mouseUltimoY = e.clientY;
        },

        aoMouseMoveLightbox(e) {
            if (!this._arrastandoMouseLightbox) return;
            this.panXLightbox += e.clientX - this._mouseUltimoX;
            this.panYLightbox += e.clientY - this._mouseUltimoY;
            this._mouseUltimoX = e.clientX;
            this._mouseUltimoY = e.clientY;
            this.limitarPanLightbox();
        },

        aoMouseUpLightbox() {
            this._arrastandoMouseLightbox = false;
        },

        _distanciaToquesLightbox(t1, t2) {
            return Math.hypot(t2.clientX - t1.clientX, t2.clientY - t1.clientY);
        },

        aoTouchStartLightbox(e) {
            if (e.touches.length === 2) {
                this._pincaAtiva = true;
                this._pincaDistInicial = this._distanciaToquesLightbox(e.touches[0], e.touches[1]);
                this._pincaEscalaInicial = this.escalaLightbox;
            } else if (e.touches.length === 1) {
                this._pincaAtiva = false;
                const t = e.touches[0];
                this._toqueInicioX = t.clientX;
                this._toqueInicioY = t.clientY;
                this._toqueUltimoX = t.clientX;
                this._toqueUltimoY = t.clientY;

                const agora = Date.now();
                if (agora - this._ultimoToqueEm < 300) {
                    if (this.escalaLightbox > 1.05) {
                        this.resetarZoomLightbox();
                    } else {
                        this.aplicarZoomLightbox(2.5, t.clientX, t.clientY);
                    }
                    this._ultimoToqueEm = 0;
                } else {
                    this._ultimoToqueEm = agora;
                }
            }
        },

        aoTouchMoveLightbox(e) {
            if (!this.imagemAmpliadaUrl) return;

            if (e.touches.length === 2) {
                this._pincaAtiva = true;
                const distAtual = this._distanciaToquesLightbox(e.touches[0], e.touches[1]);
                if (this._pincaDistInicial > 0) {
                    const meioX = (e.touches[0].clientX + e.touches[1].clientX) / 2;
                    const meioY = (e.touches[0].clientY + e.touches[1].clientY) / 2;
                    this.aplicarZoomLightbox(
                        this._pincaEscalaInicial * (distAtual / this._pincaDistInicial),
                        meioX,
                        meioY
                    );
                }
            } else if (e.touches.length === 1 && !this._pincaAtiva && this.escalaLightbox > 1) {
                const t = e.touches[0];
                this.panXLightbox += t.clientX - this._toqueUltimoX;
                this.panYLightbox += t.clientY - this._toqueUltimoY;
                this._toqueUltimoX = t.clientX;
                this._toqueUltimoY = t.clientY;
                this.limitarPanLightbox();
            }
        },

        aoTouchEndLightbox(e) {
            if (e.touches.length < 2) {
                this._pincaAtiva = false;
            }

            if (e.changedTouches.length === 1 && this.escalaLightbox <= 1 && e.touches.length === 0) {
                const t = e.changedTouches[0];
                const deltaX = t.clientX - this._toqueInicioX;
                const deltaY = t.clientY - this._toqueInicioY;

                if (Math.abs(deltaX) > 60 && Math.abs(deltaX) > Math.abs(deltaY) * 1.3) {
                    if (deltaX < 0) {
                        this.irParaImagemLightbox(1);
                    } else {
                        this.irParaImagemLightbox(-1);
                    }
                }
            }
        },

        salvarEstadoChat() {
            sessionStorage.setItem(this.chaveEstadoChat, JSON.stringify({
                chatId: this.chatIdAtivo,
                assuntoId: this.assuntoSelecionadoId,
                chatAberto: this.chatAberto
            }));
        },

        chaveDaMensagem(mensagem) {
            return mensagem.assunto_chat_id
                ? `${mensagem.chat_id}:${mensagem.assunto_chat_id}`
                : `${mensagem.chat_id}:geral`;
        },

        chaveAtual() {
            if (this.chatIdAtivo === null) return null;

            return this.assuntoSelecionadoId === null
                ? `${this.chatIdAtivo}:geral`
                : `${this.chatIdAtivo}:${this.assuntoSelecionadoId}`;
        },

        abrirChat() {
            this.chatAberto = !this.chatAberto;
            this.salvarEstadoChat();

            if (!this.chatAberto) return;

            if (!this.conversasCarregadas) {
                this.carregarConversas();
                return;
            }

            if (this.conversaSelecionada) {
                this.abrirConversa(this.conversaSelecionada, this.assuntoSelecionadoId);
            }
        },

        async carregarConversas() {
            if (this.carregando) return;

            this.carregando = true;
            this.erro = '';

            try {
                const resposta = await fetch(this.urlConversas, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!resposta.ok) {
                    throw new Error('Não foi possível carregar as conversas.');
                }

                this.conversas = await resposta.json();
                this.conversas.forEach(conversa => {
                    this.inscreverCanalGlobal(conversa.chat_id);
                });

                this.atualizarTotalNaoLidas();
                this.conversasCarregadas = true;

            } catch (erro) {
                this.erro = erro.message;
            } finally {
                this.carregando = false;
            }
        },

        async inicializarChat() {
            await this.carregarConversas();
            this.iniciarMonitoramentoPresenca();

            const estadoSalvo = sessionStorage.getItem(this.chaveEstadoChat);
            if (!estadoSalvo) return;

            try {
                const estado = JSON.parse(estadoSalvo);
                this.chatAberto = Boolean(estado.chatAberto);

                if (!this.chatAberto) {
                    this.conversaSelecionada = null;
                    this.chatIdAtivo = null;
                    this.assuntoSelecionadoId = null;
                    this.mensagens = [];
                    return;
                }

                if (estado.chatId === null || estado.chatId === undefined) {
                    return;
                }

                const conversa = this.conversas.find(
                    item => Number(item.chat_id) === Number(estado.chatId)
                );

                if (!conversa) {
                    sessionStorage.removeItem(this.chaveEstadoChat);
                    return;
                }

                const assuntoExiste = estado.assuntoId === null ||
                    conversa.assuntos?.some(
                        item => Number(item.id) === Number(estado.assuntoId)
                    );

                if (!assuntoExiste) {
                    sessionStorage.removeItem(this.chaveEstadoChat);
                    return;
                }

                await this.abrirConversa(conversa, estado.assuntoId);

            } catch (erro) {
                console.error('Erro ao restaurar o chat:', erro);
                sessionStorage.removeItem(this.chaveEstadoChat);
            }
        },

        atualizarTotalNaoLidas() {
            this.totalNaoLidas = this.conversas.reduce((total, conversa) => {
                const naoLidasGerais = Number(
                    conversa.mensagens_gerais?.mensagens_nao_lidas || 0
                );

                const naoLidasAssuntos = (conversa.assuntos || []).reduce(
                    (subtotal, assunto) =>
                        subtotal + Number(assunto.mensagens_nao_lidas || 0),
                    0
                );

                return total + naoLidasGerais + naoLidasAssuntos;
            }, 0);
        },

        inscreverCanalGlobal(chatId) {
            if (!window.Echo || !chatId) return;

            chatId = Number(chatId);

            if (this.canaisInscritos.includes(chatId)) return;

            this.canaisInscritos.push(chatId);

            window.Echo.private(`chat.${chatId}`)
                .listen('.mensagem.enviada', mensagem => {
                    this.receberMensagem(mensagem);
                })
                .listen('.mensagens.gerais.atualizadas', evento => {
                    const conversa = this.conversas.find(
                        item => Number(item.chat_id) === Number(evento.chat_id)
                    );

                    if (!conversa) return;

                    conversa.mensagens_gerais_status = evento.status;

                    if (conversa.mensagens_gerais) {
                        conversa.mensagens_gerais.status = evento.status;
                    }

                    conversa.mensagens_gerais_solicitado_por = evento.solicitado_por;
                    conversa.mensagens_gerais_solicitada_em = evento.solicitada_em;
                    conversa.mensagens_gerais_aprovado_por = evento.aprovado_por;
                    conversa.mensagens_gerais_ativada_em = evento.ativada_em;

                    if (
                        evento.status !== 'ativo' &&
                        Number(this.chatIdAtivo) === Number(evento.chat_id) &&
                        this.assuntoSelecionadoId === null
                    ) {
                        this.conversaSelecionada = null;
                        this.chatIdAtivo = null;
                        this.assuntoSelecionadoId = null;
                        this.mensagens = [];
                        this.mensagemNova = '';
                        this.salvarEstadoChat();
                    }

                    this.atualizarTotalNaoLidas();
                });
        },

        redistribuirPendentes(manterChave = null) {
            const restantes = [];

            this.eventosPendentes.forEach(mensagem => {
                if (manterChave && this.chaveDaMensagem(mensagem) === manterChave) {
                    restantes.push(mensagem);
                    return;
                }

                if (Number(mensagem.usuario_id) === Number(this.usuarioId)) return;

                const conversa = this.conversas.find(
                    item => Number(item.chat_id) === Number(mensagem.chat_id)
                );

                const contexto = mensagem.assunto_chat_id
                    ? conversa?.assuntos?.find(
                        item => Number(item.id) === Number(mensagem.assunto_chat_id)
                    )
                    : conversa?.mensagens_gerais;

                if (contexto) {
                    contexto.mensagens_nao_lidas =
                        Number(contexto.mensagens_nao_lidas || 0) + 1;
                }
            });

            this.eventosPendentes = restantes;
        },

        mesclarPendentes() {
            const chave = this.chaveAtual();
            let mesclou = 0;

            this.eventosPendentes.forEach(mensagem => {
                if (this.chaveDaMensagem(mensagem) !== chave) return;

                if (this.mensagens.some(
                    item => Number(item.id) === Number(mensagem.id)
                )) return;

                this.mensagens.push(mensagem);
                mesclou++;

                if (
                    this.marcadorNovasMensagens.primeiraId !== null &&
                    Number(mensagem.usuario_id) !== Number(this.usuarioId)
                ) {
                    this.marcadorNovasMensagens.quantidade++;
                }
            });

            this.eventosPendentes = [];

            if (mesclou > 0) {
                this.mensagens.sort((a, b) => Number(a.id) - Number(b.id));
            }

            return mesclou;
        },

        receberMensagem(mensagem) {
            const conversa = this.conversas.find(
                item => Number(item.chat_id) === Number(mensagem.chat_id)
            );

            if (!conversa) return;

            const assuntoId = mensagem.assunto_chat_id
                ? Number(mensagem.assunto_chat_id)
                : null;

            const contexto = assuntoId === null
                ? conversa.mensagens_gerais
                : conversa.assuntos?.find(item => Number(item.id) === assuntoId);

            if (!contexto) return;

            const textoExibicao = (mensagem.conteudo || '').trim()
                || (mensagem.imagem_url ? 'Foto enviada' : (mensagem.proposta ? 'Proposta mencionada' : ''));

            contexto.ultima_mensagem = textoExibicao;
            contexto.ultima_mensagem_usuario = mensagem.usuario_id;
            contexto.ultima_mensagem_data = mensagem.created_at;

            conversa.ultima_mensagem = textoExibicao;
            conversa.ultima_mensagem_usuario = mensagem.usuario_id;
            conversa.ultima_mensagem_data = mensagem.created_at;
            conversa.ultima_mensagem_assunto_chat_id = assuntoId;

            if (Number(mensagem.usuario_id) !== Number(this.usuarioId)) {
                conversa.participante_online_em = mensagem.created_at || new Date().toISOString();

                if (
                    this.conversaSelecionada &&
                    Number(this.conversaSelecionada.chat_id) === Number(conversa.chat_id)
                ) {
                    this.conversaSelecionada.participante_online_em = conversa.participante_online_em;
                    this.atualizarStatusOnline();
                }
            }

            if (Number(mensagem.usuario_id) === Number(this.usuarioId)) {
                return;
            }

            const mesmoContexto =
                this.chatAberto &&
                this.chaveAtual() === this.chaveDaMensagem(mensagem);

            if (mesmoContexto) {
                if (this.carregandoMensagens) {
                    this.eventosPendentes.push(mensagem);
                    return;
                }

                if (this.mensagens.some(
                    item => Number(item.id) === Number(mensagem.id)
                )) {
                    return;
                }

                const estavaPertoDoFinal = this.estaPertoDoFinal();

                if (this.marcadorNovasMensagens.primeiraId !== null) {
                    this.marcadorNovasMensagens.quantidade++;
                }

                this.adicionarMensagem(mensagem);

                if (estavaPertoDoFinal) {
                    this.$nextTick(() => this.rolarHistorico(true));
                }

                this.marcarContextoAtualComoLido();
            } else {
                contexto.mensagens_nao_lidas =
                    Number(contexto.mensagens_nao_lidas || 0) + 1;
            }

            this.atualizarTotalNaoLidas();
        },

        async abrirConversa(conversa, assuntoId = null) {
            const statusGeral =
                conversa.mensagens_gerais_status ||
                conversa.mensagens_gerais?.status ||
                'inativo';

            if (assuntoId === null && statusGeral !== 'ativo') {
                this.conversaSelecionada = null;
                this.chatIdAtivo = null;
                this.assuntoSelecionadoId = null;
                this.mensagens = [];
                this.salvarEstadoChat();
                return;
            }

            const numeroRequisicao = ++this.requisicaoMensagens;

            this.conversaSelecionada = conversa;
            this.assuntoSelecionadoId =
                assuntoId === null ? null : Number(assuntoId);

            this.cardNegociacaoAberto = false;
            this.mensagens = [];
            this.marcadorNovasMensagens = { primeiraId: null, quantidade: 0 };
            this.erroMensagens = '';
            this.carregandoMensagens = true;
            this.chatIdAtivo = Number(conversa.chat_id);
            this.redistribuirPendentes(this.chaveAtual());
            this.salvarEstadoChat();

            const lista = this.$refs.listaMensagens;

            if (lista) {
                lista.style.visibility = 'hidden';
                lista.scrollTop = 0;
            }

            try {
                const url = new URL(
                    `/chat/${conversa.chat_id}/mensagens`,
                    window.location.origin
                );

                if (this.assuntoSelecionadoId !== null) {
                    url.searchParams.set('assunto_chat_id', this.assuntoSelecionadoId);
                }

                const resposta = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                const dados = await resposta.json();

                if (numeroRequisicao !== this.requisicaoMensagens) return;

                if (!resposta.ok) {
                    throw new Error(
                        dados.message || 'Não foi possível carregar as mensagens.'
                    );
                }

                this.inscreverCanalGlobal(dados.chat_id);
                this.mensagens = dados.mensagens || [];

                this.marcadorNovasMensagens = {
                    primeiraId: dados.primeira_mensagem_nao_lida_id
                        ? Number(dados.primeira_mensagem_nao_lida_id)
                        : null,
                    quantidade: Number(dados.mensagens_nao_lidas || 0)
                };

                const mesclou = this.mesclarPendentes();

                if (this.assuntoSelecionadoId === null) {
                    if (conversa.mensagens_gerais) {
                        conversa.mensagens_gerais.mensagens_nao_lidas = 0;
                    }
                } else {
                    const assunto = conversa.assuntos?.find(
                        item => Number(item.id) === this.assuntoSelecionadoId
                    );

                    if (assunto) {
                        assunto.mensagens_nao_lidas = 0;
                    }
                }

                this.atualizarTotalNaoLidas();
                this.$nextTick(() => this.rolarHistorico(true));

                if (mesclou > 0) {
                    this.marcarContextoAtualComoLido();
                }

            } catch (erro) {
                if (numeroRequisicao !== this.requisicaoMensagens) return;

                console.error('Erro ao carregar mensagens:', erro);
                this.erroMensagens = erro.message;
            } finally {
                if (numeroRequisicao === this.requisicaoMensagens) {
                    this.carregandoMensagens = false;
                }
            }

            this.atualizarStatusOnline();
        },

        adicionarMensagem(mensagem) {
            if (this.mensagens.some(
                item => Number(item.id) === Number(mensagem.id)
            )) {
                return;
            }

            this.mensagens.push(mensagem);

            const conversa = this.conversas.find(
                item => Number(item.chat_id) === Number(mensagem.chat_id)
            );

            if (!conversa) return;

            const assuntoId = mensagem.assunto_chat_id
                ? Number(mensagem.assunto_chat_id)
                : null;

            const contexto = assuntoId === null
                ? conversa.mensagens_gerais
                : conversa.assuntos?.find(item => Number(item.id) === assuntoId);

            const textoExibicao = (mensagem.conteudo || '').trim()
                || (mensagem.imagem_url ? 'Foto enviada' : (mensagem.proposta ? 'Proposta mencionada' : ''));

            if (contexto) {
                contexto.ultima_mensagem = textoExibicao;
                contexto.ultima_mensagem_usuario = mensagem.usuario_id;
                contexto.ultima_mensagem_data = mensagem.created_at;
            }

            conversa.ultima_mensagem = textoExibicao;
            conversa.ultima_mensagem_usuario = mensagem.usuario_id;
            conversa.ultima_mensagem_data = mensagem.created_at;
            conversa.ultima_mensagem_assunto_chat_id = assuntoId;
        },

        async enviarMensagem() {
            const conteudo = this.mensagemNova.trim();

            if (
                !conteudo ||
                !this.conversaSelecionada ||
                this.enviandoMensagem
            ) {
                return;
            }

            this.enviandoMensagem = true;
            this.erroMensagens = '';

            try {
                const resposta = await fetch(
                    `/chat/${this.conversaSelecionada.chat_id}/mensagens`,
                    {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({
                            conteudo: conteudo,
                            assunto_chat_id: this.assuntoSelecionadoId
                        })
                    }
                );

                const dados = await resposta.json();

                if (!resposta.ok) {
                    throw new Error(
                        dados.message || 'Não foi possível enviar a mensagem.'
                    );
                }

                this.adicionarMensagem(dados.mensagem);

                const agoraIso = new Date().toISOString();
                if (this.conversaSelecionada) {
                    this.conversaSelecionada.ultima_mensagem_data = agoraIso;
                }
                this.atualizarStatusOnline();

                this.marcadorNovasMensagens = { primeiraId: null, quantidade: 0 };

                if (this.assuntoSelecionadoId === null) {
                    if (this.conversaSelecionada.mensagens_gerais) {
                        this.conversaSelecionada.mensagens_gerais.mensagens_nao_lidas = 0;
                    }
                } else {
                    const assunto = this.conversaSelecionada.assuntos?.find(
                        item => Number(item.id) === Number(this.assuntoSelecionadoId)
                    );

                    if (assunto) {
                        assunto.mensagens_nao_lidas = 0;
                    }
                }

                this.atualizarTotalNaoLidas();
                this.mensagemNova = '';
                this.marcarContextoAtualComoLido();
                this.$nextTick(() => this.rolarHistorico(true));

            } catch (erro) {
                console.error('Erro ao enviar mensagem:', erro);
                this.erroMensagens = erro.message;
            } finally {
                this.enviandoMensagem = false;
            }
        },

        async marcarContextoAtualComoLido() {
            if (!this.conversaSelecionada || this.mensagens.length === 0) return;

            const chatId = this.conversaSelecionada.chat_id;
            const assuntoId = this.assuntoSelecionadoId;
            const ateId = Math.max(...this.mensagens.map(item => Number(item.id)));

            try {
                const resposta = await fetch(`/chat/${chatId}/lidas`, {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ ate_id: ateId, assunto_chat_id: assuntoId })
                });

                if (!resposta.ok) {
                    throw new Error('Não foi possível atualizar a leitura.');
                }
            } catch (erro) {
                console.error('Erro ao marcar mensagens como lidas:', erro);
            }
        },

        async voltarConversas() {
            await this.marcarContextoAtualComoLido();

            this.requisicaoMensagens++;
            this.carregandoMensagens = false;
            this.redistribuirPendentes();

            this.conversaSelecionada = null;
            this.chatIdAtivo = null;
            this.assuntoSelecionadoId = null;
            this.mensagens = [];
            this.marcadorNovasMensagens = { primeiraId: null, quantidade: 0 };
            this.erroMensagens = '';
            this.cardNegociacaoAberto = false;

            this.atualizarTotalNaoLidas();
            this.salvarEstadoChat();
        },

        estaPertoDoFinal() {
            const lista = this.$refs.listaMensagens;

            if (!lista) return true;

            const distancia =
                lista.scrollHeight - lista.scrollTop - lista.clientHeight;

            return distancia <= 120;
        },

        rolarHistorico(forcar = false) {
            const lista = this.$refs.listaMensagens;

            if (!lista) return;

            if (forcar) {
                lista.scrollTop = lista.scrollHeight;
            }

            lista.style.visibility = 'visible';
        },

        textoPrevia(contexto) {
            if (!contexto) return 'Nenhuma mensagem ainda';

            const mensagem = contexto.ultima_mensagem || 'Nenhuma mensagem ainda';

            return Number(contexto.ultima_mensagem_usuario) === Number(this.usuarioId)
                ? `Você: ${mensagem}`
                : mensagem;
        },

        formatarHoraLista(data) {
            if (!data) return '';

            const dataMensagem = new Date(data);

            if (isNaN(dataMensagem.getTime())) return '';

            const agora = new Date();

            if (dataMensagem.toDateString() === agora.toDateString()) {
                return dataMensagem.toLocaleTimeString('pt-BR', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }

            const ontem = new Date();
            ontem.setDate(ontem.getDate() - 1);

            if (dataMensagem.toDateString() === ontem.toDateString()) {
                return 'Ontem';
            }

            return dataMensagem.toLocaleDateString('pt-BR', {
                day: '2-digit',
                month: '2-digit'
            });
        },

        itensCaixaEntrada() {
            const itens = [];

            this.conversas.forEach(conversa => {
                const geral = conversa.mensagens_gerais || {};

                const statusGeral =
                    conversa.mensagens_gerais_status || geral.status || 'inativo';

                if (statusGeral === 'ativo') {
                    itens.push({
                        chave: `${conversa.chat_id}-geral`,
                        conversa: conversa,
                        assuntoId: null,
                        participante: conversa.participante,
                        titulo: 'Mensagens gerais',
                        imagem: null,
                        contexto: geral,
                        data: geral.ultima_mensagem_data,
                        naoLidas: Number(geral.mensagens_nao_lidas || 0),
                    });
                }

                (conversa.assuntos || []).forEach(assunto => {
                    itens.push({
                        chave: `${conversa.chat_id}-assunto-${assunto.id}`,
                        conversa: conversa,
                        assuntoId: Number(assunto.id),
                        participante: conversa.participante,
                        titulo: assunto.produtos?.[0]?.nome || assunto.titulo,
                        imagem: assunto.produtos?.[0]?.imagem || null,
                        contexto: assunto,
                        data: assunto.ultima_mensagem_data,
                        naoLidas: Number(assunto.mensagens_nao_lidas || 0),
                    });
                });
            });

            return itens.sort((a, b) => {
                const dataA = a.data ? new Date(a.data).getTime() : 0;
                const dataB = b.data ? new Date(b.data).getTime() : 0;

                return dataB - dataA;
            });
        },

        formatarDataHora(data) {
            if (!data) return '';

            const dataMensagem = new Date(data);

            if (isNaN(dataMensagem.getTime())) return '';

            return dataMensagem.toLocaleString('pt-BR', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            }).replace(',', ' às');
        },

        atualizarStatusOnline() {
            if (!this.conversaSelecionada) {
                this.participanteOnline = false;
                return;
            }

            const timestamp = this.conversaSelecionada.participante_online_em
                || this.conversaSelecionada.ultima_mensagem_data;

            if (!timestamp) {
                this.participanteOnline = false;
                return;
            }

            const diffMs = Date.now() - new Date(timestamp).getTime();
            this.participanteOnline = !isNaN(diffMs) && diffMs >= 0 && diffMs <= 60000;
        },

        async enviarPingPresenca() {
            try {
                await fetch('/chat/presenca', {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrfToken,
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
            } catch (e) {}
        },

        iniciarMonitoramentoPresenca() {
            this.enviarPingPresenca();
            this.atualizarStatusOnline();
            clearInterval(this.timerPresenca);

            this.timerPresenca = setInterval(async () => {
                await this.enviarPingPresenca();

                if (!this.carregando && !this.carregandoMensagens) {
                    try {
                        const resp = await fetch(this.urlConversas, {
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        });

                        if (resp.ok) {
                            const listaAtualizada = await resp.json();
                            this.conversas = listaAtualizada;
                            this.atualizarTotalNaoLidas();

                            if (this.conversaSelecionada) {
                                const atual = listaAtualizada.find(
                                    c => Number(c.chat_id) === Number(this.conversaSelecionada.chat_id)
                                );

                                if (atual) {
                                    this.conversaSelecionada.participante_online_em = atual.participante_online_em;
                                    this.conversaSelecionada.participante_foto = atual.participante_foto;
                                    this.conversaSelecionada.participante = atual.participante;
                                    this.conversaSelecionada.mensagens_gerais_status = atual.mensagens_gerais_status;
                                }
                            }
                        }
                    } catch (e) {}
                }

                this.atualizarStatusOnline();
            }, 10000);
        },

        iniciarPressaoBotaoChat() {
            this.pressionouLongo = false;
            clearTimeout(this.timerPressaoLonga);

            this.timerPressaoLonga = setTimeout(() => {
                this.pressionouLongo = true;
                window.location.assign(this.urlChatIndex);
            }, 500);
        },

        cancelarPressaoBotaoChat() {
            clearTimeout(this.timerPressaoLonga);
            this.timerPressaoLonga = null;
        },

        aoClicarBotaoChat() {
            if (this.pressionouLongo) {
                this.pressionouLongo = false;
                return;
            }
            this.abrirChat();
        },

        urlAbrirNoChat(mensagem) {
            const params = new URLSearchParams();
            params.set('chat_id', mensagem.chat_id);

            if (mensagem.assunto_chat_id !== null && mensagem.assunto_chat_id !== undefined) {
                params.set('assunto_chat_id', mensagem.assunto_chat_id);
            }

            return `/chat?${params.toString()}`;
        },

        urlPropostaNaNegociacao(mensagem) {
            const proposta = mensagem?.proposta;
            if (!proposta || !proposta.negociacao_id) return '#';

            return `/negociacoes/${proposta.negociacao_id}?destaque_proposta=${proposta.id}#proposta-${proposta.id}`;
        }
    };
};
</script>

<div
    id="copav-chat-global"
    class="fixed bottom-5 right-5 z-100 md:block hidden"
    x-data="chatFlutuante()"
    x-init="inicializarChat()"
    @keydown.escape.window="if (imagemAmpliadaUrl) { imagemAmpliadaUrl = null; }"
    x-cloak
>
    <!-- Botão flutuante -->
    <button
        type="button"
        data-chat-toggle
        @pointerdown="iniciarPressaoBotaoChat()"
        @pointerup="cancelarPressaoBotaoChat()"
        @pointerleave="cancelarPressaoBotaoChat()"
        @pointercancel="cancelarPressaoBotaoChat()"
        @click="aoClicarBotaoChat()"
        class="relative flex h-14 w-14 items-center justify-center rounded-full bg-[#236350] text-white shadow-lg transition hover:bg-[#1B4D3E] dark:bg-emerald-700 dark:hover:bg-emerald-600"
        title="Clique para abrir · Segure para ir ao chat completo"
    >
        <span class="material-symbols-outlined text-3xl">chat</span>

        <span
            id="copav-chat-contador"
            x-show="totalNaoLidas > 0"
            x-text="totalNaoLidas > 99 ? '99+' : totalNaoLidas"
            x-cloak
            class="absolute -right-1 -top-1 flex h-5 min-w-5 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700 dark:bg-slate-900 dark:text-emerald-300"
        ></span>
    </button>

    <!-- Janela do chat -->
    <section
        x-show="chatAberto"
        x-transition
        @click.outside="
            if (!$event.target.closest('[data-chat-toggle]') && !imagemAmpliadaUrl) {
                chatAberto = false;
                salvarEstadoChat();
            }
        "
        class="absolute bottom-16 right-0 flex h-[min(560px,75vh)] w-[min(370px,calc(100vw-2rem))] flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900"
        style="display: none;"
    >
        <!-- Cabeçalho -->
        <div class="flex min-h-[68px] items-center justify-between border-b border-transparent bg-[#1B4D3E] px-4 py-3 text-white dark:border-slate-800 dark:bg-slate-950">
            <div class="flex min-w-0 flex-1 items-center gap-3">
                <button
                    x-show="conversaSelecionada"
                    @click="voltarConversas()"
                    type="button"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-0 bg-transparent p-0 text-white transition-colors hover:bg-white/10"
                    aria-label="Voltar às conversas"
                >
                    <span class="material-symbols-outlined text-[23px] leading-none">
                        arrow_back
                    </span>
                </button>

                <div class="relative flex h-10 w-10 shrink-0 items-center justify-center">
                    <div
                        x-show="!conversaSelecionada || !conversaSelecionada.participante_foto"
                        class="flex h-10 w-10 items-center justify-center rounded-full bg-white/15 font-semibold text-white dark:bg-emerald-950/90 dark:text-emerald-300"
                    >
                        <span
                            x-show="!conversaSelecionada"
                            class="material-symbols-outlined text-[23px] leading-none"
                        >
                            forum
                        </span>
                        <span
                            x-show="conversaSelecionada"
                            x-cloak
                            class="text-sm uppercase"
                            x-text="(conversaSelecionada?.participante || '?').trim().charAt(0)"
                        ></span>
                    </div>

                    <span
                        x-show="conversaSelecionada"
                        x-cloak
                        :title="participanteOnline ? 'Online' : 'Offline'"
                        class="absolute -right-0.5 -top-0.5 h-3 w-3 rounded-full border-2 border-[#1B4D3E] transition-colors dark:border-slate-950"
                        :class="participanteOnline ? 'bg-emerald-400' : 'bg-gray-300/80 dark:bg-slate-600'"
                    ></span>
                </div>

                <div class="min-w-0 flex-1">
                    <h3
                        class="truncate font-semibold text-white dark:text-slate-100"
                        x-text="conversaSelecionada ? conversaSelecionada.participante : 'Mensagens'"
                    ></h3>

                    <p
                        class="truncate text-xs text-white/70 dark:text-slate-400"
                        x-text="conversaSelecionada ? (participanteOnline ? 'Online' : 'Conversa') : 'Suas conversas'"
                    ></p>
                </div>
            </div>

            <div class="ml-3 flex shrink-0 items-center gap-1">
                <a
                    :href="conversaSelecionada
                        ? `/chat?chat_id=${conversaSelecionada.chat_id}${
                            assuntoSelecionadoId !== null
                                ? `&assunto_chat_id=${assuntoSelecionadoId}`
                                : ''
                        }`
                        : '{{ route('chat') }}'"
                    class="flex h-9 w-9 items-center justify-center rounded-full border-0 bg-transparent text-white no-underline transition-colors hover:bg-white/10"
                    title="Abrir no chat completo"
                    aria-label="Abrir no chat completo"
                >
                    <span class="material-symbols-outlined text-[22px] leading-none">
                        open_in_new
                    </span>
                </a>
            </div>
        </div>

        <!-- Acesso às negociações do assunto -->
        <div
            x-show="
                conversaSelecionada &&
                assuntoSelecionadoId !== null &&
                (
                    conversaSelecionada?.assuntos?.find(
                        item => Number(item.id) === Number(assuntoSelecionadoId)
                    )?.links_negociacoes || []
                ).length > 0
            "
            x-cloak
            class="shrink-0 border-b border-gray-200 bg-white px-4 py-2 dark:border-slate-800 dark:bg-slate-900"
        >
            <button
                type="button"
                @click="cardNegociacaoAberto = !cardNegociacaoAberto"
                class="flex w-full items-center justify-between rounded-lg px-2 py-2 text-sm font-medium text-[#236350] transition hover:bg-[#E5EFEA]/60 dark:text-emerald-400 dark:hover:bg-slate-800"
            >
                <span class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[19px]">
                        handshake
                    </span>
                    Negociações vinculadas
                </span>

                <span
                    class="material-symbols-outlined text-[20px] transition-transform"
                    :class="cardNegociacaoAberto ? 'rotate-180' : ''"
                >
                    expand_more
                </span>
            </button>

            <div
                x-show="cardNegociacaoAberto"
                x-transition
                x-cloak
                class="mt-1 space-y-2 pb-2"
            >
                <template
                    x-for="negociacao in (
                        conversaSelecionada?.assuntos?.find(
                            item => Number(item.id) === Number(assuntoSelecionadoId)
                        )?.links_negociacoes || []
                    )"
                    :key="negociacao.id"
                >
                    <div class="rounded-xl border border-gray-200 bg-gray-50 p-3 dark:border-slate-700 dark:bg-slate-800">
                        <div class="flex items-start gap-2">
                            <span class="material-symbols-outlined mt-0.5 text-[20px] text-[#236350] dark:text-emerald-400">
                                handshake
                            </span>

                            <div class="min-w-0 flex-1">
                                <p
                                    class="text-sm font-semibold text-gray-800 dark:text-slate-100"
                                    x-text="negociacao.titulo"
                                ></p>

                                <p
                                    class="mt-1 truncate text-xs text-gray-500 dark:text-slate-400"
                                    x-text="negociacao.produto"
                                ></p>
                            </div>
                        </div>

                        <a
                            :href="negociacao.url"
                            class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg bg-[#236350] px-3 py-2 text-xs font-semibold text-white transition hover:bg-[#1B4D3E] dark:bg-emerald-700 dark:hover:bg-emerald-600"
                        >
                            <span class="material-symbols-outlined text-[17px]">
                                open_in_new
                            </span>
                            Acessar negociação
                        </a>
                    </div>
                </template>
            </div>
        </div>

        <!-- Lista de conversas -->
        <div
            x-show="!conversaSelecionada"
            class="min-h-0 flex-1 overflow-y-auto bg-white dark:bg-slate-900"
        >
            <div
                x-show="carregando"
                class="p-6 text-center text-sm text-gray-500 dark:text-slate-400"
            >
                Carregando conversas...
            </div>

            <div
                x-show="erro"
                class="p-5 text-center text-sm text-red-600 dark:text-red-400"
                x-text="erro"
            ></div>

            <template
                x-for="item in itensCaixaEntrada()"
                :key="item.chave"
            >
                <button
                    type="button"
                    @click="abrirConversa(item.conversa, item.assuntoId)"
                    class="flex w-full items-center gap-3 border-b border-gray-100 px-4 py-3 text-left transition hover:bg-gray-50 dark:border-slate-800 dark:hover:bg-slate-800/70"
                >
                    <template x-if="item.imagem">
                        <img
                            :src="item.imagem"
                            :alt="item.titulo"
                            class="h-10 w-10 shrink-0 rounded-full border border-gray-200 object-cover dark:border-slate-700"
                        >
                    </template>

                    <template x-if="!item.imagem">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#E5EFEA] text-[#236350] dark:bg-emerald-950/80 dark:text-emerald-300">
                            <span
                                class="material-symbols-outlined text-[21px]"
                                x-text="item.assuntoId === null ? 'forum' : 'inventory_2'"
                            ></span>
                        </div>
                    </template>

                    <div class="min-w-0 flex-1">
                        <div class="flex min-w-0 items-center justify-between gap-2">
                            <p
                                class="truncate text-sm font-semibold text-gray-800 dark:text-slate-100"
                                x-text="item.participante"
                            ></p>

                            <span
                                class="shrink-0 text-[10px] text-gray-400 dark:text-slate-500"
                                x-text="formatarHoraLista(item.data)"
                            ></span>
                        </div>

                        <p
                            class="mt-0.5 truncate text-xs font-medium text-[#236350] dark:text-emerald-400"
                            x-text="item.titulo"
                        ></p>

                        <div class="mt-0.5 flex items-center justify-between gap-2">
                            <p
                                class="truncate text-xs text-gray-500 dark:text-slate-400"
                                x-text="textoPrevia(item.contexto)"
                            ></p>

                            <span
                                x-show="item.naoLidas > 0"
                                class="flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-1 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300"
                                x-text="item.naoLidas > 99 ? '99+' : item.naoLidas"
                            ></span>
                        </div>
                    </div>
                </button>
            </template>

            <div
                x-show="!carregando && conversas.length === 0 && !erro"
                class="px-5 py-12 text-center"
            >
                <span class="material-symbols-outlined text-4xl text-gray-300 dark:text-slate-600">
                    forum
                </span>

                <p class="mt-2 text-sm text-gray-500 dark:text-slate-400">
                    Você ainda não possui conversas.
                </p>
            </div>
        </div>

        <!-- Conversa selecionada -->
        <div
            x-show="conversaSelecionada"
            class="flex min-h-0 flex-1 flex-col bg-[#f5f5f0] dark:bg-slate-950/90"
            style="display: none;"
        >
            <div
                x-ref="listaMensagens"
                class="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain px-4 py-5 sm:px-6"
                style="visibility: hidden;"
            >
                <div
                    x-show="carregandoMensagens"
                    class="py-8 text-center text-sm text-gray-500 dark:text-slate-400"
                >
                    Carregando mensagens...
                </div>

                <div
                    x-show="erroMensagens"
                    class="rounded-lg bg-red-50 p-3 text-center text-sm text-red-600 dark:bg-red-950/60 dark:text-red-300"
                    x-text="erroMensagens"
                ></div>

                <template x-for="mensagem in mensagens" :key="mensagem.id">
                    <div class="w-full">
                        <div
                            x-show="
                                marcadorNovasMensagens.primeiraId !== null &&
                                Number(mensagem.id) === marcadorNovasMensagens.primeiraId
                            "
                            class="flex items-center gap-3 py-3"
                        >
                            <div class="h-px flex-1 bg-[#236350] dark:bg-emerald-700"></div>

                            <span class="flex h-5 min-w-5 shrink-0 items-center justify-center gap-1 rounded-full border border-[#236350]/20 bg-[#E5EFEA] px-2 text-[10px] font-bold text-[#1B4D3E] dark:border-emerald-700/60 dark:bg-emerald-950 dark:text-emerald-300">
                                Novas mensagens:
                                <span x-text="marcadorNovasMensagens.quantidade"></span>
                            </span>

                            <div class="h-px flex-1 bg-[#236350] dark:bg-emerald-700"></div>
                        </div>

                        <div
                            class="flex"
                            :class="Number(mensagem.usuario_id) === usuarioId
                                ? 'justify-end'
                                : 'justify-start'"
                        >
                            <div
                                class="max-w-[85%] rounded-2xl px-3 py-2 shadow-sm"
                                :class="Number(mensagem.usuario_id) === usuarioId
                                    ? 'rounded-br-sm bg-[#d9f2df] text-gray-800 dark:bg-emerald-900/75 dark:text-emerald-50'
                                    : 'rounded-bl-sm bg-white text-gray-800 dark:bg-slate-800 dark:text-slate-100'"
                            >
                                <template x-if="mensagem.proposta">
                                    <a
                                        :href="urlPropostaNaNegociacao(mensagem)"
                                        class="mb-2 block rounded-lg border-l-4 border-[#236350] bg-black/5 px-2.5 py-1.5 text-xs transition hover:bg-black/10 dark:border-emerald-400 dark:bg-white/5 dark:hover:bg-white/10"
                                    >
                                        <p
                                            class="font-bold text-[#1B4D3E] dark:text-emerald-300"
                                            x-text="`Proposta aceita #${mensagem.proposta.id} · ${mensagem.proposta.produto || 'Proposta'}`"
                                        ></p>
                                        <p
                                            class="mt-0.5 text-gray-600 dark:text-slate-300"
                                            x-text="`Qtd: ${Number(mensagem.proposta.quantidade || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} ${mensagem.proposta.unidade || ''} · R$ ${Number(mensagem.proposta.valor || 0).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`"
                                        ></p>
                                    </a>
                                </template>

                                <template x-if="mensagem.imagem_url">
                                    <button
                                        type="button"
                                        @click.stop="abrirLightboxMensagem(mensagem.imagem_url)"
                                        class="group relative mb-2 block overflow-hidden rounded-lg focus:outline-none"
                                        title="Clique para ampliar"
                                    >
                                        <img
                                            :src="mensagem.imagem_url"
                                            alt="Foto enviada"
                                            class="max-h-40 max-w-full cursor-zoom-in rounded-lg object-cover transition group-hover:brightness-90"
                                            @@error="$event.target.closest('button').remove()"
                                        >
                                        <span class="pointer-events-none absolute bottom-1.5 right-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-black/60 text-white opacity-0 transition group-hover:opacity-100">
                                            <span class="material-symbols-outlined text-sm">zoom_in</span>
                                        </span>
                                    </button>
                                </template>

                                <template x-if="(mensagem.conteudo || '').trim() !== ''">
                                    <p
                                        class="whitespace-pre-wrap break-words text-sm"
                                        x-text="mensagem.conteudo"
                                    ></p>
                                </template>

                                <div
                                    class="mt-1.5 flex items-center justify-end gap-2 text-[10px] font-medium"
                                    :class="Number(mensagem.usuario_id) === usuarioId
                                        ? 'text-gray-500 dark:text-emerald-200/70'
                                        : 'text-gray-500 dark:text-slate-400'"
                                >
                                    <span x-show="!mensagem.proposta && !mensagem.imagem_url"></span>

                                    <span
                                        class="shrink-0 leading-none"
                                        x-text="formatarDataHora(mensagem.created_at)"
                                    ></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <div
                    x-show="!carregandoMensagens && mensagens.length === 0 && !erroMensagens"
                    class="py-8 text-center text-sm text-gray-400 dark:text-slate-500"
                >
                    Nenhuma mensagem ainda. Inicie a conversa!
                </div>
            </div>

            <form
                @submit.prevent="enviarMensagem()"
                class="flex shrink-0 items-end gap-2 border-t border-gray-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900"
            >
                <textarea
                    x-model="mensagemNova"
                    @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); enviarMensagem(); }"
                    rows="1"
                    maxlength="5000"
                    placeholder="Digite sua mensagem..."
                    class="sem-scrollbar h-11 min-h-11 flex-1 resize-none overflow-y-auto rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 caret-[#236350] outline-none transition focus:border-[#236350] focus:ring-1 focus:ring-[#236350] dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:placeholder:text-slate-500 dark:caret-emerald-400 dark:focus:border-emerald-500 dark:focus:ring-emerald-500"
                ></textarea>

                <button
                    type="submit"
                    :disabled="!mensagemNova.trim() || enviandoMensagem"
                    class="flex h-11 w-11 shrink-0 items-center justify-center self-end rounded-xl bg-[#236350] text-white transition hover:bg-[#1B4D3E] disabled:cursor-not-allowed disabled:opacity-40 dark:bg-emerald-700 dark:hover:bg-emerald-600"
                    aria-label="Enviar mensagem"
                >
                    <span
                        x-show="!enviandoMensagem"
                        class="material-symbols-outlined"
                    >send</span>
                    <span
                        x-show="enviandoMensagem"
                        class="material-symbols-outlined animate-spin"
                    >progress_activity</span>
                </button>
            </form>
        </div>
    </section>

    <!-- Visualizador de imagem (Lightbox) -->
    <div
        x-show="imagemAmpliadaUrl"
        x-transition.opacity
        @click="fecharLightboxMensagem()"
        class="fixed inset-0 z-[120] flex flex-col justify-between bg-black/90 p-4 backdrop-blur-xs select-none"
        style="display: none;"
    >
        <!-- Barra superior -->
        <div
            @click.stop
            class="relative z-10 flex w-full items-center justify-between gap-3 text-white"
        >
            <span
                class="text-xs font-medium text-white/80"
                x-text="galeriaLightboxUrls.length > 1 ? `${indiceLightboxAtual + 1} / ${galeriaLightboxUrls.length}` : ''"
            ></span>

            <div class="flex items-center gap-2">
                <button
                    x-show="escalaLightbox > 1.05"
                    x-cloak
                    type="button"
                    @click="resetarZoomLightbox()"
                    class="h-9 rounded-full bg-white/15 px-3 text-xs font-semibold text-white transition hover:bg-white/25"
                    title="Resetar zoom"
                    x-text="`${Math.round(escalaLightbox * 100)}%`"
                ></button>

                <a
                    :href="imagemAmpliadaUrl"
                    target="_blank"
                    rel="noopener"
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                    title="Abrir em nova aba"
                >
                    <span class="material-symbols-outlined text-lg">open_in_new</span>
                </a>

                <button
                    type="button"
                    @click="fecharLightboxMensagem()"
                    class="flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                    title="Fechar (Esc)"
                >
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>
        </div>

        <!-- Área central com imagem e setas -->
        <div
            x-ref="palcoLightboxFlutuante"
            @click.stop="if ($event.target === $refs.palcoLightboxFlutuante) fecharLightboxMensagem()"
            @wheel.prevent="aoWheelLightbox($event)"
            @touchstart="aoTouchStartLightbox($event)"
            @touchmove.prevent="aoTouchMoveLightbox($event)"
            @touchend="aoTouchEndLightbox($event)"
            class="relative my-auto flex h-[82vh] w-full items-center justify-center overflow-hidden touch-none"
        >
            <button
                x-show="galeriaLightboxUrls.length > 1"
                x-cloak
                type="button"
                :disabled="indiceLightboxAtual <= 0"
                @click.stop="irParaImagemLightbox(-1)"
                aria-label="Imagem anterior"
                class="absolute left-2 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/75 disabled:pointer-events-none disabled:opacity-25 sm:left-4"
            >
                <span class="material-symbols-outlined text-2xl">chevron_left</span>
            </button>

            <img
                x-ref="imgLightboxFlutuante"
                :src="imagemAmpliadaUrl"
                alt="Imagem ampliada"
                draggable="false"
                :style="estiloImagemLightbox()"
                @dblclick.prevent.stop="aoDuploCliqueLightbox($event)"
                @mousedown.stop="aoMouseDownLightbox($event)"
                @mousemove.window="aoMouseMoveLightbox($event)"
                @mouseup.window="aoMouseUpLightbox()"
                class="max-h-full max-w-full rounded-xl object-contain shadow-2xl will-change-transform"
                :class="escalaLightbox > 1 ? 'cursor-grab active:cursor-grabbing' : 'cursor-zoom-in'"
            >

            <button
                x-show="galeriaLightboxUrls.length > 1"
                x-cloak
                type="button"
                :disabled="indiceLightboxAtual >= galeriaLightboxUrls.length - 1"
                @click.stop="irParaImagemLightbox(1)"
                aria-label="Próxima imagem"
                class="absolute right-2 z-10 flex h-10 w-10 items-center justify-center rounded-full bg-black/50 text-white transition hover:bg-black/75 disabled:pointer-events-none disabled:opacity-25 sm:right-4"
            >
                <span class="material-symbols-outlined text-2xl">chevron_right</span>
            </button>
        </div>

        <p class="text-center text-[11px] text-white/60">
            Scroll ou duplo clique para zoom · Pinça ou toque duplo no celular · Setas para navegar
        </p>
    </div>
</div>