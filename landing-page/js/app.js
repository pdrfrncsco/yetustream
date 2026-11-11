(function () {
  'use strict';

  const WHATSAPP_NUMBER = '244955583402';
  const STORAGE_KEY = 'yetustream_lang';
  const SUPPORTED_LANGS = ['pt', 'en'];

  const I18N = {
    pt: {
      meta: {
        title: 'YetuStream PRO — Transmissão de Desporto ao Vivo no WordPress',
        description:
          'Transmita jogos ao vivo no WordPress sem travar o seu site. MediaMTX em Docker numa VPS simples, placar TV em direto, controlo pelo telemóvel e bilhetes WooCommerce.',
        ogTitle: 'YetuStream PRO — Transmissão de Desporto ao Vivo no WordPress',
        ogDescription:
          'MediaMTX em Docker para o vídeo + WordPress leve para placar em direto, controlo pelo telemóvel e bilhetes WooCommerce.',
      },
      skip: 'Saltar para o conteúdo principal',
      nav: {
        ariaLabel: 'Principal',
        menu: 'Menu',
        features: 'Recursos',
        installer: 'Instalador',
        compare: 'Lite vs PRO',
        contact: 'Contacto',
        docs: 'Docs ↗',
        cta: 'Obter PRO',
      },
      hero: {
        kicker: 'Versão 1.5 • Para Clubes, Federações e Media Desportiva',
        titleStart: 'Transmita jogos ao vivo com ',
        titleAccent: 'menos de 3s de atraso',
        titleEnd: ' no WordPress',
        sub1: 'Em vez de tentar empurrar vídeo pelo PHP e travar a sua hospedagem, o ',
        subStrong1: 'MediaMTX em Docker',
        sub2: ' trata da emissão na sua VPS enquanto o ',
        sub3: ' gere o site, os placares ao vivo, o painel do operador no telemóvel e os bilhetes via WooCommerce.',
        ctaPrimary: 'Comprar YetuStream PRO',
        ctaDocs: 'Ler Documentação ↗',
        proofAria: 'Dados principais do produto',
        stat1Label: 'Atraso médio (LL-HLS)',
        stat2Label: 'Desportos suportados',
        stat3Label: 'Taxa sobre bilhetes',
      },
      installer: {
        label: 'Instale o servidor de vídeo na VPS com 1 comando (Ubuntu / Debian)',
        copy: 'Copiar',
        copied: '✓ Copiado',
        selected: 'Selecionado (Ctrl+C)',
        copiedAnnouncement: 'Comando de instalação copiado.',
      },
      mockup: {
        ariaLabel:
          'Exemplo visual do player YetuStream com placar ao vivo e painel móvel do operador',
        live: 'DIRETO',
        period: '1ª P',
        viewers: '👁 1.840',
        centerTitle: 'Player LL-HLS + 5 estilos de placar',
        centerDesc: 'Funciona com OBS Studio, vMix e câmaras RTMP',
        goal: "⚽ Golo! 41' Tiago Azulão (PET)",
        barLive: '● AO VIVO',
        opTitle: 'Painel do operador • Link direto',
        opBadge: 'Telemóvel',
        opHome: '+1 PETRO',
        opAway: '+1 AGOSTO',
        opEvent: '📋 Lance',
      },
      features: {
        heading: 'O que muda quando tira o vídeo de dentro do WordPress',
        desc: 'Tentar transmitir segmentos de vídeo através do PHP esgota a memória da hospedagem logo nos primeiros minutos. Separar o servidor de vídeo resolve isso de raiz.',
        c1Title: 'Controlo no relvado com uma mão',
        c1Text: 'Quem está no estádio abre um link seguro no telemóvel, sem precisar de conta no WordPress. Soma golos, mexe no relógio com sinal sonoro discreto e desfaz erros em 4,5 segundos.',
        c2Title: 'Regras prontas para 5 modalidades',
        c2Text: 'Ao escolher a modalidade do jogo, o placar e os botões mudam sozinhos: Futebol, Basquetebol (quartos e +1/+2/+3), Futsal (faltas acumuladas), Andebol (exclusão 2 min) e Voleibol (sets).',
        c3Title: 'Minuto a minuto sem atualizar a página',
        c3Text: 'Golos, cartões, exclusões e substituições lançados pelo operador aparecem logo na cronologia da página para quem está a ver o jogo, sem precisar de fazer F5.',
        c4Title: '5 visuais de placar e vídeo de espera',
        c4Text: 'Escolha entre Glassmorphism, TV Broadcast, Minimal, LED Digital ou Ticker Bar e deixe um vídeo MP4 promocional ou de patrocinadores a passar até ligar o OBS.',
        c5Title: 'Bilhetes por jogo e passes de época',
        c5Text: 'Venda jogos individuais ou o campeonato inteiro pelo WooCommerce, aceitando os pagamentos do seu país com tokens protegidos contra partilha de links.',
        c6Title: 'Servidor pronto numa VPS simples',
        c6Text: "Um único comando numa VPS Ubuntu ou Debian de ~$5/mês instala Docker, MediaMTX, Nginx otimizado e certificado SSL Let's Encrypt sem ter de configurar tudo à mão.",
      },
      compare: {
        desc: 'Pode usar a versão gratuita num canal ou passar para o PRO para emitir vários jogos ao mesmo tempo, vender bilhetes no WooCommerce e tirar a marca do plugin — sem mensalidades.',
        caption: 'Comparação de funcionalidades entre YetuStream Lite e YetuStream PRO',
        colFeature: 'Funcionalidade',
        r1Label: 'Player Low-Latency HLS (LL-HLS)',
        r1Lite: 'Sim',
        r1Pro: 'Sim (com WebRTC opcional)',
        r2Label: 'Canais / jogos em direto ao mesmo tempo',
        r2Lite: '1 canal',
        r2Pro: 'Ilimitados',
        r3Label: 'Modalidades desportivas',
        r3Lite: 'Futebol',
        r3Pro: 'Futebol, Basquetebol, Futsal, Andebol e Voleibol',
        r4Label: 'Painel móvel do operador',
        r4Lite: 'Básico',
        r4Pro: 'Completo (sem login, som, sets e Undo)',
        r5Label: 'Visuais do placar e marca própria',
        r5Lite: 'Estilo padrão (com créditos)',
        r5Pro: "5 estilos de TV + sem créditos + marca d'água",
        r6Label: 'Vídeo de espera antes do OBS',
        r6Lite: 'Não',
        r6Pro: 'Sim (muda sozinho para o direto)',
        r7Label: 'Bilhetes Pay-Per-View e passes de época',
        r7Lite: 'Não',
        r7Pro: 'Sim (integrado com WooCommerce)',
      },
      contact: {
        kicker: 'Fale connosco',
        heading: 'Dúvidas ou pedido de orçamento? Fale no WhatsApp',
        desc1: 'Quer saber o preço de licenças ',
        desc2: ', precisa de ajuda para preparar a VPS com MediaMTX ou quer adaptar o player para o seu clube ou canal? Escreva diretamente para nós.',
        chk1: 'Orçamentos para clubes, federações e projetos multi-site',
        chk2: 'Ajuda prática na instalação do servidor Ubuntu/Debian e DNS',
        chk3: 'Dúvidas sobre bilhetes WooCommerce ou personalização visual',
        directLabel: 'WhatsApp Comercial',
        directBtn: 'Abrir conversa no WhatsApp ↗',
        directText:
          'Olá! Gostaria de saber mais sobre o plugin YetuStream.',
        formTitle: 'Enviar mensagem rápida',
        formIntro:
          'Diga-nos quem é e o que precisa — ao clicar no botão, abrimos o WhatsApp com o texto pronto para enviar.',
        nameLabel: 'O seu nome',
        nameHint: 'Para sabermos com quem estamos a falar.',
        nameError: 'Diga-nos o seu nome (mínimo 2 letras).',
        nameShort: 'O nome precisa de pelo menos 2 letras.',
        orgLabel: 'Clube, organização ou site',
        optional: '(opcional)',
        orgHint: 'Ex.: clube desportivo, página de Facebook/YouTube ou site WordPress.',
        topicLegend: 'Sobre o que quer falar?',
        tPro: 'Orçamento YetuStream PRO',
        tVps: 'Ajuda com VPS e MediaMTX',
        tCustom: 'Personalização / White-Label',
        tInfo: 'Dúvidas gerais',
        msgLabel: 'Mensagem',
        msgHint:
          'Conte-nos o que quer transmitir ou que dúvida tem (mínimo 10 caracteres).',
        msgError: 'Escreva pelo menos 10 caracteres.',
        msgMissing: 'Escreva uma mensagem rápida (mínimo 10 caracteres).',
        msgShort: 'Escreva pelo menos 10 caracteres para podermos perceber o pedido.',
        errorIcon: 'Erro',
        submitBtn: 'Enviar no WhatsApp ➔',
        waIntro: 'Olá YetuStream! Tenho uma dúvida / pedido:',
        waName: 'Nome',
        waOrg: 'Clube / Site',
        waTopic: 'Assunto',
        waDetails: 'Mensagem',
        feedbackPrefix:
          'Tudo pronto! A abrir o WhatsApp (+244 955 583 402). Caso não abra automaticamente, ',
        feedbackLink: 'clique aqui para enviar no WhatsApp',
      },
      footer: {
        copyPrefix: '© 2026 ',
        copyMid: ' • Parte de ',
        docs: 'Documentação',
        installer: 'Script VPS (install.sh)',
      },
      switchedAnnouncement: 'Idioma alterado para Português.',
    },
    en: {
      meta: {
        title: 'YetuStream PRO — Live Sports Streaming on WordPress',
        description:
          'Stream live sports on WordPress without crashing your site. Video runs on MediaMTX in Docker while WordPress handles scoreboards, mobile control, and WooCommerce tickets.',
        ogTitle: 'YetuStream PRO — Live Sports Streaming on WordPress',
        ogDescription:
          'MediaMTX in Docker handles the video while WordPress stays fast for live scoreboards, mobile pitchside control, and WooCommerce tickets.',
      },
      skip: 'Skip to main content',
      nav: {
        ariaLabel: 'Primary',
        menu: 'Menu',
        features: 'Features',
        installer: 'Installer',
        compare: 'Lite vs PRO',
        contact: 'Contact',
        docs: 'Docs ↗',
        cta: 'Get PRO',
      },
      hero: {
        kicker: 'Version 1.5 • Built for Clubs, Leagues & Sports Media',
        titleStart: 'Stream live games with ',
        titleAccent: 'under 3s latency',
        titleEnd: ' on WordPress',
        sub1: 'Instead of pushing video fragments through PHP and overloading your host, ',
        subStrong1: 'MediaMTX in Docker',
        sub2: ' handles the stream on your VPS while ',
        sub3: ' manages match pages, live scoreboards, mobile pitchside control, and WooCommerce tickets.',
        ctaPrimary: 'Get YetuStream PRO',
        ctaDocs: 'Read the Docs ↗',
        proofAria: 'Key product details',
        stat1Label: 'Typical delay (LL-HLS)',
        stat2Label: 'Sports built in',
        stat3Label: 'Ticket fee cut',
      },
      installer: {
        label: 'Set up the video server on Ubuntu / Debian in 1 command',
        copy: 'Copy',
        copied: '✓ Copied',
        selected: 'Selected (Ctrl+C)',
        copiedAnnouncement: 'Installer command copied to clipboard.',
      },
      mockup: {
        ariaLabel:
          'Sample preview of the YetuStream player with a live scoreboard and mobile operator controls',
        live: 'LIVE',
        period: '1ST',
        viewers: '👁 1,840',
        centerTitle: 'LL-HLS player + 5 scoreboard styles',
        centerDesc: 'Works with OBS Studio, vMix & RTMP encoders',
        goal: "⚽ Goal! 41' Tiago Azulão (PET)",
        barLive: '● LIVE',
        opTitle: 'Operator panel • Link only',
        opBadge: 'Mobile',
        opHome: '+1 PETRO',
        opAway: '+1 AGOSTO',
        opEvent: '📋 Play',
      },
      features: {
        heading: 'What changes when video stays out of WordPress',
        desc: 'Trying to push live video chunks through PHP burns through hosting memory within minutes. Moving video onto its own media server solves that cleanly.',
        c1Title: 'One-handed pitchside control',
        c1Text: 'Staff at the venue open a private link on their phone — no WordPress login needed. Update scores, run the clock with subtle audio cues, and undo mistaps in 4.5s.',
        c2Title: 'Rules ready for 5 sports',
        c2Text: 'Pick the sport and the scoreboard and buttons adapt on their own: Football, Basketball (quarters and +1/+2/+3), Futsal (accumulated fouls), Handball (2-min suspensions), and Volleyball (sets).',
        c3Title: 'Live play-by-play, no refresh needed',
        c3Text: 'Goals, cards, fouls, and substitutions logged from the sidelines show up right away in the match timeline while fans stay on the stream.',
        c4Title: '5 scoreboard looks & pre-match loop',
        c4Text: 'Switch between Glassmorphism, TV Broadcast, Minimal, Digital LED, or Ticker Bar, and loop a promo or sponsor MP4 automatically until OBS connects.',
        c5Title: 'Match tickets and season passes',
        c5Text: 'Sell single fixtures or full tournaments through WooCommerce with local payment gateways and session tokens that prevent link sharing.',
        c6Title: 'Your own VPS ready in a minute',
        c6Text: "Run a single command on a modest ~$5/mo Ubuntu or Debian VPS to install Docker, MediaMTX, tuned Nginx caching, and Let's Encrypt SSL automatically.",
      },
      compare: {
        desc: 'Use the free edition for a single match stream, or move up to PRO for unlimited simultaneous channels, WooCommerce ticket gating, and white-label graphics — with no monthly streaming fees.',
        caption: 'Feature comparison between YetuStream Lite and YetuStream PRO',
        colFeature: 'Feature',
        r1Label: 'Low-Latency HLS Player (LL-HLS)',
        r1Lite: 'Yes',
        r1Pro: 'Yes (with optional WebRTC)',
        r2Label: 'Simultaneous live channels / matches',
        r2Lite: '1 channel',
        r2Pro: 'Unlimited',
        r3Label: 'Supported sports',
        r3Lite: 'Football (Soccer)',
        r3Pro: 'Football, Basketball, Futsal, Handball & Volleyball',
        r4Label: 'Mobile operator panel',
        r4Lite: 'Basic',
        r4Pro: 'Full (no login, sound cues, sets & Undo)',
        r5Label: 'Scoreboard styles & branding',
        r5Lite: 'Default style (with credit link)',
        r5Pro: '5 TV styles + white-label + custom watermark',
        r6Label: 'Pre-live MP4 loop before OBS connects',
        r6Lite: 'No',
        r6Pro: 'Yes (switches to live automatically)',
        r7Label: 'Pay-Per-View tickets & season passes',
        r7Lite: 'No',
        r7Pro: 'Yes (built for WooCommerce)',
      },
      contact: {
        kicker: 'Talk to us',
        heading: 'Questions or need a quote? Chat on WhatsApp',
        desc1: 'Want pricing for ',
        desc2: ' licenses, help getting MediaMTX running on your VPS, or custom branding for your club or channel? Send us a direct message.',
        chk1: 'Pricing for clubs, federations, and multi-site setups',
        chk2: 'Practical help configuring Ubuntu/Debian VPS and DNS',
        chk3: 'Questions about WooCommerce ticketing or player customization',
        directLabel: 'Sales & Support WhatsApp',
        directBtn: 'Chat on WhatsApp ↗',
        directText:
          'Hello! I would like to ask about the YetuStream plugin.',
        formTitle: 'Send a quick message',
        formIntro:
          "Tell us your name and what you're looking for — we'll open WhatsApp with your message pre-filled.",
        nameLabel: 'Your name',
        nameHint: 'So we know who we are speaking with.',
        nameError: 'Please enter your name (at least 2 characters).',
        nameShort: 'Your name needs at least 2 characters.',
        orgLabel: 'Club, organization, or site',
        optional: '(optional)',
        orgHint: 'E.g., sports club, YouTube/Facebook page, or WordPress URL.',
        topicLegend: 'What is this about?',
        tPro: 'YetuStream PRO pricing',
        tVps: 'VPS & MediaMTX setup help',
        tCustom: 'Custom styling / White-label',
        tInfo: 'General questions',
        msgLabel: 'Message',
        msgHint:
          'Tell us what you plan to broadcast or ask your question (min. 10 characters).',
        msgError: 'Please write at least 10 characters.',
        msgMissing: 'Please write a short message (at least 10 characters).',
        msgShort: 'Please write at least 10 characters so we can help properly.',
        errorIcon: 'Error',
        submitBtn: 'Send on WhatsApp ➔',
        waIntro: 'Hello YetuStream! Quick question / inquiry:',
        waName: 'Name',
        waOrg: 'Club / Site',
        waTopic: 'Topic',
        waDetails: 'Message',
        feedbackPrefix:
          'All set! Opening WhatsApp (+244 955 583 402). If it did not open automatically, ',
        feedbackLink: 'click here to send on WhatsApp',
      },
      footer: {
        copyPrefix: '© 2026 ',
        copyMid: ' • Part of ',
        docs: 'Documentation',
        installer: 'VPS Script (install.sh)',
      },
      switchedAnnouncement: 'Language switched to English.',
    },
  };

  const resolveByPath = (obj, path) =>
    path.split('.').reduce((acc, part) => (acc && part in acc ? acc[part] : undefined), obj);

  const normalizeLang = (raw) => {
    if (!raw || typeof raw !== 'string') return null;
    const short = raw.trim().toLowerCase().split(/[-_]/)[0];
    return SUPPORTED_LANGS.includes(short) ? short : null;
  };

  const detectInitialLang = () => {
    try {
      const paramLang = normalizeLang(new URLSearchParams(window.location.search).get('lang'));
      if (paramLang) return paramLang;
    } catch (_err) {
      // ignore malformed URL params
    }

    try {
      const savedLang = normalizeLang(window.localStorage.getItem(STORAGE_KEY));
      if (savedLang) return savedLang;
    } catch (_err) {
      // ignore storage errors in restricted contexts
    }

    const browserPrefs = Array.isArray(navigator.languages) && navigator.languages.length
      ? navigator.languages
      : [navigator.language || ''];
    for (const pref of browserPrefs) {
      const matched = normalizeLang(pref);
      if (matched) return matched;
    }
    return 'pt';
  };

  let currentLang = detectInitialLang();
  let lastWhatsAppUrl = '';

  // Única live region cortês centralizada para anúncios não visuais (erros de campo, cópia e idioma)
  const announcer = document.createElement('div');
  announcer.setAttribute('aria-live', 'polite');
  announcer.classList.add('visually-hidden');
  document.body.append(announcer);
  let announceTimer;
  let announcedField;

  const setAnnouncement = (text, delayMs = 0) => {
    window.clearTimeout(announceTimer);
    announcer.textContent = '';
    if (!text) return;
    if (delayMs > 0) {
      announceTimer = window.setTimeout(() => {
        announcer.textContent = text;
      }, delayMs);
    } else {
      window.setTimeout(() => {
        announcer.textContent = text;
      }, 30);
    }
  };

  // Lógica do Formulário WhatsApp & Validação Acessível
  const quoteForm = document.getElementById('whatsapp-quote-form');
  const feedbackEl = document.getElementById('whatsapp-form-feedback');
  const supportsUserInvalid =
    typeof CSS !== 'undefined' &&
    typeof CSS.supports === 'function' &&
    CSS.supports('selector(:user-invalid)');

  const flagged = new WeakSet();
  const announced = new WeakSet();
  const fallbackDirty = new WeakMap();

  const spokenText = (node) => {
    const copy = node.cloneNode(true);
    copy.querySelectorAll('[aria-hidden="true"]').forEach((n) => n.remove());
    copy
      .querySelectorAll('[role="img"][aria-label]')
      .forEach((n) => n.replaceWith(`${n.getAttribute('aria-label')}: `));
    return copy.textContent.replace(/\s+/g, ' ').trim();
  };

  const linkError = (el, shown) => {
    const errorId = el.dataset.error;
    if (!errorId) return;
    const ids = (el.getAttribute('aria-describedby') || '')
      .split(/\s+/)
      .filter((id) => id && id !== errorId);
    if (shown) ids.push(errorId);
    if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
    else el.removeAttribute('aria-describedby');
  };

  const announceError = (el) => {
    const errorEl = el.dataset.error ? document.getElementById(el.dataset.error) : null;
    if (!errorEl) return;
    const label = el.labels?.[0] ? `${spokenText(el.labels[0])}: ` : '';
    announcedField = el;
    // Atraso de 500ms para o leitor de ecrã concluir a leitura do próximo campo focado
    setAnnouncement(label + spokenText(errorEl), 500);
  };

  const isFieldInvalidAfterInteraction = (el) => {
    if (supportsUserInvalid) {
      return el.matches(':user-invalid');
    }
    const state = fallbackDirty.get(el);
    if (!state || !state.hasBlurred) return false;
    const valid = el.validity.valid;
    el.classList.toggle('user-invalid-fallback', !valid);
    el.classList.toggle('user-valid-fallback', valid);
    return !valid;
  };

  const syncAria = (el, announce = false) => {
    if (!el?.matches?.('input, select, textarea')) return;
    const invalid = isFieldInvalidAfterInteraction(el);
    if (invalid) {
      if (announce && !announced.has(el)) {
        announceError(el);
        announced.add(el);
      }
      el.setAttribute('aria-invalid', 'true');
      linkError(el, true);
      flagged.add(el);
    } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
      el.setAttribute('aria-invalid', 'false');
      linkError(el, false);
      flagged.delete(el);
      announced.delete(el);
      if (announcedField === el) {
        setAnnouncement('');
      }
    }
  };

  const setLocalizedValidity = (el) => {
    if (!el?.setCustomValidity) return;
    if (el.validity.valueMissing && el.dataset.msgMissing) {
      el.setCustomValidity(el.dataset.msgMissing);
    } else if (el.validity.tooShort && el.dataset.msgShort) {
      el.setCustomValidity(el.dataset.msgShort);
    }
  };

  const renderFeedback = (waUrl) => {
    if (!feedbackEl || !waUrl) return;
    const t = I18N[currentLang];
    feedbackEl.textContent = '';
    feedbackEl.append(document.createTextNode(t.contact.feedbackPrefix));
    const directLink = document.createElement('a');
    directLink.href = waUrl;
    directLink.target = '_blank';
    directLink.rel = 'noopener noreferrer';
    directLink.textContent = t.contact.feedbackLink;
    feedbackEl.append(directLink, document.createTextNode('.'));
    feedbackEl.classList.add('is-visible');
  };

  const applyLanguage = (lang, { persist = false, updateUrl = false, announce = false } = {}) => {
    if (!SUPPORTED_LANGS.includes(lang)) return;
    currentLang = lang;
    const t = I18N[lang];

    document.documentElement.lang = lang;
    document.title = t.meta.title;

    const descMeta = document.querySelector('meta[name="description"]');
    if (descMeta) descMeta.setAttribute('content', t.meta.description);
    const ogTitle = document.querySelector('meta[property="og:title"]');
    if (ogTitle) ogTitle.setAttribute('content', t.meta.ogTitle);
    const ogDesc = document.querySelector('meta[property="og:description"]');
    if (ogDesc) ogDesc.setAttribute('content', t.meta.ogDescription);

    document.querySelectorAll('[data-i18n]').forEach((el) => {
      const value = resolveByPath(t, el.dataset.i18n);
      if (typeof value === 'string') {
        el.textContent = value;
      }
    });

    document.querySelectorAll('[data-i18n-aria-label]').forEach((el) => {
      const value = resolveByPath(t, el.dataset.i18nAriaLabel);
      if (typeof value === 'string') {
        el.setAttribute('aria-label', value);
      }
    });

    const copyBtn = document.getElementById('copy-installer-btn');
    if (copyBtn) {
      copyBtn.dataset.labelDefault = t.installer.copy;
      if (!copyBtn.dataset.copyActive) {
        copyBtn.textContent = t.installer.copy;
      }
    }

    const directWaLink = document.getElementById('direct-whatsapp-link');
    if (directWaLink) {
      directWaLink.href = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(t.contact.directText)}`;
    }

    const topicValues = {
      'topic-pro': t.contact.tPro,
      'topic-vps': t.contact.tVps,
      'topic-custom': t.contact.tCustom,
      'topic-info': t.contact.tInfo,
    };
    Object.entries(topicValues).forEach(([id, val]) => {
      const radio = document.getElementById(id);
      if (radio) radio.value = val;
    });

    const nameInput = document.getElementById('contact-name');
    if (nameInput) {
      nameInput.dataset.msgMissing = t.contact.nameError;
      nameInput.dataset.msgShort = t.contact.nameShort;
      if (nameInput.validity.customError) {
        nameInput.setCustomValidity('');
        setLocalizedValidity(nameInput);
      }
    }

    const msgInput = document.getElementById('contact-message');
    if (msgInput) {
      msgInput.dataset.msgMissing = t.contact.msgMissing;
      msgInput.dataset.msgShort = t.contact.msgShort;
      if (msgInput.validity.customError) {
        msgInput.setCustomValidity('');
        setLocalizedValidity(msgInput);
      }
    }

    document.querySelectorAll('.lang-btn').forEach((btn) => {
      btn.setAttribute('aria-pressed', btn.dataset.lang === lang ? 'true' : 'false');
    });

    if (lastWhatsAppUrl && feedbackEl?.classList.contains('is-visible')) {
      renderFeedback(lastWhatsAppUrl);
    }

    if (persist) {
      try {
        window.localStorage.setItem(STORAGE_KEY, lang);
      } catch (_err) {
        // ignore storage failures
      }
    }

    if (updateUrl && window.history?.replaceState) {
      try {
        const url = new URL(window.location.href);
        url.searchParams.set('lang', lang);
        window.history.replaceState(null, '', url.toString());
      } catch (_err) {
        // ignore file:// URL security restrictions
      }
    }

    if (announce) {
      setAnnouncement(t.switchedAnnouncement);
    }

    if (typeof updateNavLayout === 'function') {
      updateNavLayout(true);
    }
  };

  // Navegação responsiva width-measured com popover nativo + polyfill condicional
  if (!Object.hasOwn(HTMLElement.prototype, 'popover')) {
    import('https://unpkg.com/@oddbird/popover-polyfill@latest/dist/popover.min.js').catch(
      () => {}
    );
  }

  const siteHeader = document.getElementById('site-header');
  const headerInner = siteHeader?.querySelector('.header-inner');
  const navMenuBtn = document.getElementById('nav-menu-btn');
  const siteMenu = document.getElementById('site-menu');
  let lastCollapsedWidth = -1;

  function updateNavLayout(force = false) {
    if (!siteHeader || !headerInner || !navMenuBtn || !siteMenu) return;

    const currentlyWide = siteHeader.classList.contains('is-wide');
    const currentWidth = headerInner.clientWidth;

    if (!force && !currentlyWide && currentWidth <= lastCollapsedWidth) {
      return;
    }

    let wasOpen = false;
    if (!currentlyWide) {
      try {
        wasOpen = siteMenu.matches(':is(:popover-open, .\\:popover-open)');
      } catch (_err) {
        wasOpen = siteMenu.classList.contains(':popover-open');
      }
    }

    siteHeader.classList.add('is-measuring', 'is-wide');
    siteMenu.removeAttribute('popover');

    const fitsInline = headerInner.scrollWidth <= headerInner.clientWidth;
    siteHeader.classList.toggle('is-wide', fitsInline);

    if (fitsInline) {
      siteMenu.removeAttribute('popover');
      navMenuBtn.setAttribute('aria-expanded', 'false');
      lastCollapsedWidth = -1;
    } else {
      siteMenu.setAttribute('popover', 'auto');
      lastCollapsedWidth = headerInner.clientWidth;
      if (wasOpen && typeof siteMenu.showPopover === 'function') {
        try {
          siteMenu.showPopover();
        } catch (_err) {
          // ignore if polyfill is still loading
        }
      }
    }

    window.requestAnimationFrame(() => {
      siteHeader.classList.remove('is-measuring');
    });
  }

  if (siteHeader && siteMenu && navMenuBtn) {
    siteMenu.addEventListener('toggle', (event) => {
      navMenuBtn.setAttribute('aria-expanded', event.newState === 'open' ? 'true' : 'false');
    });

    siteMenu.addEventListener('click', (event) => {
      const link = event.target?.closest?.('a[href^="#"]');
      if (!link || siteHeader.classList.contains('is-wide')) return;
      if (typeof siteMenu.hidePopover === 'function') {
        try {
          siteMenu.hidePopover();
        } catch (_err) {
          // ignore if already dismissed
        }
      }
    });

    if (typeof ResizeObserver === 'function') {
      const navResizeObserver = new ResizeObserver(() => updateNavLayout(false));
      navResizeObserver.observe(siteHeader);
      navResizeObserver.observe(siteMenu);
    }

    if (
      typeof CSS !== 'undefined' &&
      typeof CSS.supports === 'function' &&
      !CSS.supports('container-type', 'scroll-state')
    ) {
      let isStuck = false;
      const syncHeaderStuck = () => {
        const nextStuck = window.scrollY > 8;
        if (nextStuck !== isStuck) {
          isStuck = nextStuck;
          siteHeader.classList.toggle('is-stuck', nextStuck);
        }
      };
      window.addEventListener('scroll', syncHeaderStuck, { passive: true });
      syncHeaderStuck();
    }
  }

  document.querySelectorAll('.lang-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      const targetLang = normalizeLang(btn.dataset.lang);
      if (!targetLang || targetLang === currentLang) return;
      applyLanguage(targetLang, { persist: true, updateUrl: true, announce: true });
    });
  });

  // Aplica o idioma inicial antes das interações do utilizador
  applyLanguage(currentLang);

  // Botão de cópia do comando do instalador
  const copyBtn = document.getElementById('copy-installer-btn');
  const installerCmd = document.getElementById('installer-command');

  if (copyBtn && installerCmd) {
    copyBtn.addEventListener('click', async () => {
      const cmdText = installerCmd.textContent.trim();
      const t = I18N[currentLang];
      copyBtn.dataset.copyActive = '1';

      try {
        await navigator.clipboard.writeText(cmdText);
        copyBtn.textContent = t.installer.copied;
        setAnnouncement(t.installer.copiedAnnouncement);
      } catch (_err) {
        const range = document.createRange();
        range.selectNodeContents(installerCmd);
        const selection = window.getSelection();
        if (selection) {
          selection.removeAllRanges();
          selection.addRange(range);
        }
        copyBtn.textContent = t.installer.selected;
      }

      window.setTimeout(() => {
        delete copyBtn.dataset.copyActive;
        copyBtn.textContent = copyBtn.dataset.labelDefault || I18N[currentLang].installer.copy;
      }, 2400);
    });
  }

  // Simulação leve de relógio no mockup respeitando prefers-reduced-motion
  const clockEl = document.getElementById('mockup-clock');
  const opClockEl = document.querySelector('.op-btn-clock');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (clockEl && !reducedMotion) {
    let seconds = 42 * 60 + 18;
    window.setInterval(() => {
      seconds += 1;
      const mins = String(Math.floor(seconds / 60)).padStart(2, '0');
      const secs = String(seconds % 60).padStart(2, '0');
      const formatted = `${mins}:${secs}`;
      clockEl.textContent = formatted;
      if (opClockEl) opClockEl.textContent = `⏱ ${formatted}`;
    }, 1000);
  }

  if (quoteForm) {
    // Inicia todos os controlos do formulário com aria-invalid="false"
    quoteForm.querySelectorAll('input, select, textarea').forEach((el) => syncAria(el));

    quoteForm.addEventListener(
      'blur',
      (e) => {
        const el = e.target;
        if (!el?.matches?.('input, textarea')) return;
        if ((el.type === 'text' || el.tagName === 'TEXTAREA') && el.value.trim() !== el.value) {
          el.value = el.value.trim();
        }
        if (!supportsUserInvalid) {
          const state = fallbackDirty.get(el) || { hasInteracted: false, hasBlurred: false };
          if (state.hasInteracted) {
            state.hasBlurred = true;
            fallbackDirty.set(el, state);
          }
        }
        syncAria(el, true);
      },
      true
    );

    quoteForm.addEventListener('input', (e) => {
      const el = e.target;
      if (!el?.matches?.('input, select, textarea')) return;
      if (el.setCustomValidity) el.setCustomValidity('');
      if (!supportsUserInvalid) {
        const state = fallbackDirty.get(el) || { hasInteracted: false, hasBlurred: false };
        state.hasInteracted = true;
        fallbackDirty.set(el, state);
      }
      if (el.hasAttribute('aria-invalid')) syncAria(el);
    });

    quoteForm.addEventListener(
      'change',
      (e) => {
        const el = e.target;
        if (!el?.matches?.('input, select, textarea')) return;
        if (el.setCustomValidity) el.setCustomValidity('');
        if (!supportsUserInvalid) {
          const state = fallbackDirty.get(el) || { hasInteracted: false, hasBlurred: false };
          state.hasInteracted = true;
          state.hasBlurred = true;
          fallbackDirty.set(el, state);
        }
        syncAria(el, true);
      },
      true
    );

    quoteForm.addEventListener(
      'invalid',
      (e) => {
        const el = e.target;
        if (!el?.matches?.('input, select, textarea')) return;
        if (!supportsUserInvalid) {
          fallbackDirty.set(el, { hasInteracted: true, hasBlurred: true });
        }
        setLocalizedValidity(el);
        announced.add(el);
        syncAria(el);
      },
      true
    );

    quoteForm.addEventListener('reset', () => {
      window.setTimeout(() => {
        [...quoteForm.elements].forEach((el) => {
          if (el.setCustomValidity) el.setCustomValidity('');
          if (!supportsUserInvalid) {
            fallbackDirty.delete(el);
            el.classList.remove('user-invalid-fallback', 'user-valid-fallback');
          }
          syncAria(el);
        });
        lastWhatsAppUrl = '';
        if (feedbackEl) {
          feedbackEl.textContent = '';
          feedbackEl.classList.remove('is-visible');
        }
      });
    });

    quoteForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const t = I18N[currentLang];

      // Normaliza espaços antes de validar e construir a mensagem
      quoteForm.querySelectorAll('input[type="text"], textarea').forEach((field) => {
        field.value = field.value.trim();
        if (field.setCustomValidity) field.setCustomValidity('');
      });

      if (!quoteForm.reportValidity()) {
        const firstInvalid = quoteForm.querySelector(':invalid');
        if (firstInvalid) firstInvalid.focus();
        return;
      }

      const formData = new FormData(quoteForm);
      const name = String(formData.get('name') || '').trim();
      const org = String(formData.get('organization') || '').trim();
      const topic = String(formData.get('topic') || t.contact.tPro).trim();
      const message = String(formData.get('message') || '').trim();

      const lines = [t.contact.waIntro, '', `*${t.contact.waName}:* ${name}`];
      if (org) {
        lines.push(`*${t.contact.waOrg}:* ${org}`);
      }
      lines.push(`*${t.contact.waTopic}:* ${topic}`, '', `*${t.contact.waDetails}:*`, message);

      lastWhatsAppUrl = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(lines.join('\n'))}`;
      window.open(lastWhatsAppUrl, '_blank', 'noopener,noreferrer');
      renderFeedback(lastWhatsAppUrl);
    });
  }
})();
