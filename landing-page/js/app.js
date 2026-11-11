(function () {
  'use strict';

  const WHATSAPP_NUMBER = '244955583402';
  const STORAGE_KEY = 'yetustream_lang';
  const SUPPORTED_LANGS = ['pt', 'en'];

  const I18N = {
    pt: {
      meta: {
        title: 'YetuStream PRO — Plataforma de Transmissão Desportiva ao Vivo para WordPress',
        description:
          'Transmissão de desporto em baixa latência (LL-HLS e WebRTC) para WordPress com arquitetura desacoplada, placar ao vivo em tempo real, consola tátil móvel e bilhética WooCommerce Pay-Per-View.',
        ogTitle: 'YetuStream PRO — Plataforma de Transmissão Desportiva ao Vivo',
        ogDescription:
          'Motor desacoplado de vídeo MediaMTX + Control Plane em WordPress. Latência sub-3s, 5 desportos, placar TV e Pay-Per-View WooCommerce.',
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
        kicker: 'Versão 1.5.0 • Motor Multi-Desporto & Consola Tátil',
        titleStart: 'Transmita Desporto ao Vivo com ',
        titleAccent: 'Latência Sub-3 Segundos',
        titleEnd: ' no WordPress',
        sub1: 'Arquitetura empresarial desacoplada: o ',
        subStrong1: 'MediaMTX + Nginx em Docker',
        sub2: ' processa vídeo ultra-rápido na sua VPS, enquanto o ',
        sub3: ' gere placares em tempo real, consola de operador no telemóvel e bilhética WooCommerce Pay-Per-View.',
        ctaPrimary: 'Obter YetuStream PRO',
        ctaDocs: 'Explorar Documentação ↗',
        proofAria: 'Métricas principais do produto',
        stat1Label: 'Latência LL-HLS',
        stat2Label: 'Modalidades',
        stat3Label: 'Comissões Mensais',
      },
      installer: {
        label: 'Instalador VPS Ubuntu / Debian (1 Comando)',
        copy: 'Copiar Comando',
        copied: '✓ Copiado!',
        selected: 'Selecionado (Ctrl+C)',
        copiedAnnouncement: 'Comando do instalador copiado para a área de transferência.',
      },
      mockup: {
        ariaLabel:
          'Demonstração visual do player YetuStream com placar desportivo ao vivo e consola móvel de operador',
        live: 'AO VIVO',
        period: '1ª P',
        viewers: '👁 1.840',
        centerTitle: 'Player LL-HLS + 5 Temas de TV',
        centerDesc: 'OBS Studio • vMix • RTMP / WebRTC',
        goal: "⚽ GOLO! 41' Tiago Azulão (PET)",
        barLive: '● DIRETO',
        opTitle: 'Consola Operador • Sem Login',
        opBadge: 'Thumb Dock',
        opHome: '+1 PETRO',
        opAway: '+1 AGOSTO',
        opEvent: '📋 Evento',
      },
      features: {
        heading: 'Desenhado para Clubes, Federações e Media Desportiva',
        desc: 'Ao contrário de plugins monolíticos que sobrecarregam o PHP e travam a hospedagem partilhada, o YetuStream separa o Plano de Media do Plano de Controlo.',
        c1Title: 'Consola Móvel com Thumb Dock',
        c1Text: 'Operação junto ao relvado com uma só mão via link seguro sem login. Inclui feedback sonoro Web Audio, modais Bottom-Sheet e botão Undo de 4.5s.',
        c2Title: 'Motor Multi-Desporto Nativo',
        c2Text: 'Regras e períodos adaptados automaticamente para Futebol, Basquetebol (+1/+2/+3 pts e quartos), Futsal (5 faltas), Andebol (2 min) e Voleibol (Sets).',
        c3Title: 'Timeline em Tempo Real (Sem F5)',
        c3Text: 'Golos, cestos, cartões e substituições registados pelo operador aparecem instantaneamente na timeline dos espetadores sem recarregar a página.',
        c4Title: '5 Temas de TV & Spot Pré-Live',
        c4Text: 'Escolha entre Glassmorphism, TV Broadcast, Minimal, Digital LED ou Ticker Bar. Reproduza vídeos MP4 promocionais em loop antes de iniciar a emissão OBS.',
        c5Title: 'WooCommerce Pay-Per-View',
        c5Text: 'Monetize jogos avulso ou Passes de Época com tokens criptográficos anti-partilha, aceitando mais de 100 gateways de pagamento locais e internacionais.',
        c6Title: 'Servidor VPS em 60 Segundos',
        c6Text: "Execute o nosso script de 1 comando numa VPS Ubuntu/Debian de $5/mês e obtenha Docker, MediaMTX, Nginx Keepalive e SSL Let's Encrypt prontos a emitir.",
      },
      compare: {
        desc: 'Comece gratuitamente com a edição comunitária ou desbloqueie recursos profissionais de televisão, multi-desporto e monetização sem taxas mensais de streaming.',
        caption: 'Comparação de funcionalidades entre YetuStream Lite e YetuStream PRO',
        colFeature: 'Funcionalidade',
        r1Label: 'Player Low-Latency HLS (LL-HLS)',
        r1Lite: 'Sim',
        r1Pro: 'Sim (Otimizado + WebRTC)',
        r2Label: 'Canais / Jogos em Direto Simultâneos',
        r2Lite: '1 Canal',
        r2Pro: 'Ilimitados',
        r3Label: 'Modalidades Desportivas',
        r3Lite: 'Futebol',
        r3Pro: 'Futebol, Basquetebol, Futsal, Andebol e Voleibol',
        r4Label: 'Consola Móvel de Operador (Thumb Dock & Token)',
        r4Lite: 'Básica',
        r4Pro: 'Completa (Sem Login, Áudio Web API, Sets, Undo)',
        r5Label: 'Temas de Placar & White-Label',
        r5Lite: 'Tema Padrão (Com Atribuição)',
        r5Pro: "5 Temas de TV + 100% White-Label + Marca d'Água",
        r6Label: 'Spot de Vídeo Pré-Live sem OBS',
        r6Lite: 'Não',
        r6Pro: 'Sim (Transição automática sem F5)',
        r7Label: 'Bilhética Pay-Per-View & Passe de Época',
        r7Lite: 'Não',
        r7Pro: 'Sim (Integração nativa WooCommerce)',
      },
      contact: {
        kicker: 'Atendimento Direto • Resposta Rápida',
        heading: 'Fale Connosco via WhatsApp',
        desc1: 'Precisa de um orçamento para a licença ',
        desc2: ', apoio na instalação do servidor MediaMTX em VPS ou personalização para o seu clube, federação ou canal de media? Fale diretamente com a nossa equipa.',
        chk1: 'Orçamentos para licenças PRO, multi-domínio e pacotes de época',
        chk2: 'Apoio técnico na configuração da VPS Ubuntu/Debian e SSL',
        chk3: 'Esclarecimento de dúvidas sobre Pay-Per-View WooCommerce e temas TV',
        directLabel: 'WhatsApp Comercial & Orçamentos',
        directBtn: 'Conversar Agora no WhatsApp ↗',
        directText:
          'Olá! Gostaria de solicitar um orçamento e mais informações sobre o plugin YetuStream.',
        formTitle: 'Solicitar Orçamento ou Informações',
        formIntro:
          'Preencha os dados abaixo para gerar automaticamente uma mensagem estruturada no nosso WhatsApp.',
        nameLabel: 'Nome completo',
        nameHint: 'Como devemos tratá-lo durante o atendimento.',
        nameError: 'Indique o seu nome (mínimo 2 caracteres).',
        nameShort: 'O nome deve ter pelo menos 2 caracteres.',
        orgLabel: 'Clube, organização ou site',
        optional: '(opcional)',
        orgHint: 'Ex.: Clube Desportivo, Canal de YouTube/Web ou URL do seu WordPress.',
        topicLegend: 'Assunto do contacto',
        tPro: 'Orçamento Licença YetuStream PRO',
        tVps: 'Instalação VPS & Media Engine (MediaMTX)',
        tCustom: 'Projeto à Medida / White-Label',
        tInfo: 'Outras Informações e Dúvidas Técnicas',
        msgLabel: 'Detalhes do pedido',
        msgHint:
          'Descreva o que pretende transmitir, modalidades ou dúvidas sobre o plugin (mínimo 10 caracteres).',
        msgError: 'Escreva uma mensagem com pelo menos 10 caracteres.',
        msgMissing: 'Escreva a sua mensagem ou pedido de orçamento (mínimo 10 caracteres).',
        msgShort: 'A mensagem deve ter pelo menos 10 caracteres para podermos ajudar melhor.',
        errorIcon: 'Erro',
        submitBtn: 'Enviar Pedido via WhatsApp ➔',
        waIntro: 'Olá YetuStream! Gostaria de entrar em contacto.',
        waName: 'Nome',
        waOrg: 'Clube / Organização',
        waTopic: 'Assunto',
        waDetails: 'Detalhes do pedido',
        feedbackPrefix:
          'Pedido pronto! A abrir o WhatsApp (+244 955 583 402). Se a janela não abrir automaticamente, ',
        feedbackLink: 'clique aqui para enviar no WhatsApp',
      },
      footer: {
        copyPrefix: '© 2026 ',
        copyMid: ' • Ecossistema ',
        docs: 'Documentação Online',
        installer: 'Instalador VPS (install.sh)',
      },
      switchedAnnouncement: 'Idioma alterado para Português.',
    },
    en: {
      meta: {
        title: 'YetuStream PRO — Live Sports Streaming Platform for WordPress',
        description:
          'Low-latency live sports streaming (LL-HLS & WebRTC) for WordPress with a decoupled architecture, real-time scoreboard, mobile touch operator console, and WooCommerce Pay-Per-View ticketing.',
        ogTitle: 'YetuStream PRO — Live Sports Streaming Platform',
        ogDescription:
          'Decoupled MediaMTX video engine + WordPress Control Plane. Sub-3s latency, 5 sports, broadcast TV scoreboards, and WooCommerce Pay-Per-View.',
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
        kicker: 'Version 1.5.0 • Multi-Sport Engine & Touch Console',
        titleStart: 'Stream Live Sports with ',
        titleAccent: 'Sub-3 Second Latency',
        titleEnd: ' on WordPress',
        sub1: 'Decoupled enterprise architecture: ',
        subStrong1: 'MediaMTX + Nginx in Docker',
        sub2: ' processes ultra-fast video on your VPS, while ',
        sub3: ' manages real-time scoreboards, mobile pitchside operator controls, and WooCommerce Pay-Per-View ticketing.',
        ctaPrimary: 'Get YetuStream PRO',
        ctaDocs: 'Explore Documentation ↗',
        proofAria: 'Key product metrics',
        stat1Label: 'LL-HLS Latency',
        stat2Label: 'Sports Supported',
        stat3Label: 'Monthly Fees',
      },
      installer: {
        label: 'Ubuntu / Debian VPS Installer (1 Command)',
        copy: 'Copy Command',
        copied: '✓ Copied!',
        selected: 'Selected (Ctrl+C)',
        copiedAnnouncement: 'Installer command copied to clipboard.',
      },
      mockup: {
        ariaLabel:
          'Visual preview of the YetuStream player with a live sports scoreboard and mobile operator console',
        live: 'LIVE',
        period: '1ST',
        viewers: '👁 1,840',
        centerTitle: 'LL-HLS Player + 5 Broadcast TV Themes',
        centerDesc: 'OBS Studio • vMix • RTMP / WebRTC',
        goal: "⚽ GOAL! 41' Tiago Azulão (PET)",
        barLive: '● LIVE',
        opTitle: 'Operator Console • No Login',
        opBadge: 'Thumb Dock',
        opHome: '+1 PETRO',
        opAway: '+1 AGOSTO',
        opEvent: '📋 Event',
      },
      features: {
        heading: 'Built for Clubs, Federations & Sports Media',
        desc: 'Unlike monolithic plugins that overload PHP and crash shared hosting, YetuStream cleanly separates the Media Plane from the Control Plane.',
        c1Title: 'Mobile Console with Thumb Dock',
        c1Text: 'One-handed pitchside operation via a secure passwordless link. Includes Web Audio sound feedback, Bottom-Sheet modals, and a 4.5s Undo toast.',
        c2Title: 'Native Multi-Sport Engine',
        c2Text: 'Rules and match periods automatically tailored for Football, Basketball (+1/+2/+3 pts & quarters), Futsal (5 fouls), Handball (2 min), and Volleyball (Sets).',
        c3Title: 'Real-Time Timeline (No Refresh)',
        c3Text: "Goals, baskets, cards, and substitutions logged by the operator appear instantly in the viewers' live timeline without reloading the page.",
        c4Title: '5 TV Themes & Pre-Live Video Spot',
        c4Text: 'Choose from Glassmorphism, TV Broadcast, Minimal, Digital LED, or Ticker Bar. Loop promotional MP4 spots automatically before your OBS broadcast goes live.',
        c5Title: 'WooCommerce Pay-Per-View',
        c5Text: 'Monetize single matches or Season Passes with anti-sharing cryptographic tokens, supporting 100+ local and international payment gateways.',
        c6Title: 'VPS Media Server in 60 Seconds',
        c6Text: "Run our 1-command installer on any $5/mo Ubuntu/Debian VPS to get Docker, MediaMTX, Nginx Keepalive, and Let's Encrypt SSL ready to broadcast.",
      },
      compare: {
        desc: 'Start free with the community edition or unlock broadcast TV graphics, multi-sport rules, and monetization with zero monthly streaming fees.',
        caption: 'Feature comparison between YetuStream Lite and YetuStream PRO',
        colFeature: 'Feature',
        r1Label: 'Low-Latency HLS Player (LL-HLS)',
        r1Lite: 'Yes',
        r1Pro: 'Yes (Optimized + WebRTC)',
        r2Label: 'Simultaneous Live Channels / Matches',
        r2Lite: '1 Channel',
        r2Pro: 'Unlimited',
        r3Label: 'Supported Sports',
        r3Lite: 'Football (Soccer)',
        r3Pro: 'Football, Basketball, Futsal, Handball & Volleyball',
        r4Label: 'Mobile Operator Console (Thumb Dock & Token)',
        r4Lite: 'Basic',
        r4Pro: 'Full (Passwordless, Web Audio API, Sets, Undo)',
        r5Label: 'Scoreboard Themes & White-Label',
        r5Lite: 'Default Theme (With Attribution)',
        r5Pro: '5 TV Themes + 100% White-Label + Custom Watermark',
        r6Label: 'Pre-Live Video Spot (No OBS Needed)',
        r6Lite: 'No',
        r6Pro: 'Yes (Auto transition without refresh)',
        r7Label: 'Pay-Per-View & Season Pass Ticketing',
        r7Lite: 'No',
        r7Pro: 'Yes (Native WooCommerce integration)',
      },
      contact: {
        kicker: 'Direct Support • Fast Response',
        heading: 'Talk to Us on WhatsApp',
        desc1: 'Need a quote for a ',
        desc2: ' license, help setting up your MediaMTX VPS server, or custom branding for your club, federation, or media network? Chat directly with our team.',
        chk1: 'Quotes for PRO licenses, multi-domain, and season-pass packages',
        chk2: 'Technical guidance on Ubuntu/Debian VPS and SSL configuration',
        chk3: 'Answers on WooCommerce Pay-Per-View ticketing and broadcast TV themes',
        directLabel: 'Sales & Quotes WhatsApp',
        directBtn: 'Chat Now on WhatsApp ↗',
        directText:
          'Hello! I would like to request a quote and more information about the YetuStream plugin.',
        formTitle: 'Request a Quote or Information',
        formIntro:
          'Fill in the details below to automatically generate a structured message on WhatsApp.',
        nameLabel: 'Full name',
        nameHint: 'How we should address you in our reply.',
        nameError: 'Please enter your name (at least 2 characters).',
        nameShort: 'Your name must be at least 2 characters long.',
        orgLabel: 'Club, organization, or website',
        optional: '(optional)',
        orgHint: 'E.g., Sports Club, YouTube/Web Channel, or your WordPress URL.',
        topicLegend: 'Inquiry topic',
        tPro: 'YetuStream PRO License Quote',
        tVps: 'VPS & Media Engine (MediaMTX) Setup',
        tCustom: 'Custom Project / White-Label',
        tInfo: 'Other Information & Technical Questions',
        msgLabel: 'Project details or questions',
        msgHint:
          'Describe what you plan to stream, sports, or any questions about the plugin (min. 10 characters).',
        msgError: 'Please write a message with at least 10 characters.',
        msgMissing: 'Please write your message or quote request (at least 10 characters).',
        msgShort: 'Your message must be at least 10 characters so we can assist you properly.',
        errorIcon: 'Error',
        submitBtn: 'Send Request via WhatsApp ➔',
        waIntro: 'Hello YetuStream! I would like to get in touch.',
        waName: 'Name',
        waOrg: 'Club / Organization',
        waTopic: 'Topic',
        waDetails: 'Request details',
        feedbackPrefix:
          'Ready! Opening WhatsApp (+244 955 583 402). If the window did not open automatically, ',
        feedbackLink: 'click here to send on WhatsApp',
      },
      footer: {
        copyPrefix: '© 2026 ',
        copyMid: ' • Ecosystem ',
        docs: 'Online Documentation',
        installer: 'VPS Installer (install.sh)',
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
