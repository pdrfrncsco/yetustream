(function () {
  'use strict';

  const copyBtn = document.getElementById('copy-installer-btn');
  const installerCmd = document.getElementById('installer-command');
  const copyStatus = document.getElementById('copy-status');

  if (copyBtn && installerCmd) {
    copyBtn.addEventListener('click', async () => {
      const cmdText = installerCmd.textContent.trim();
      const originalLabel = copyBtn.dataset.labelDefault || 'Copiar Comando';

      try {
        await navigator.clipboard.writeText(cmdText);
        copyBtn.textContent = '✓ Copiado!';
        if (copyStatus) {
          copyStatus.textContent = 'Comando do instalador copiado para a área de transferência.';
        }
      } catch (_err) {
        const range = document.createRange();
        range.selectNodeContents(installerCmd);
        const selection = window.getSelection();
        if (selection) {
          selection.removeAllRanges();
          selection.addRange(range);
        }
        copyBtn.textContent = 'Selecionado (Ctrl+C)';
      }

      window.setTimeout(() => {
        copyBtn.textContent = originalLabel;
        if (copyStatus) {
          copyStatus.textContent = '';
        }
      }, 2400);
    });
  }

  // Simulação leve de relógio no mockup respeitando prefers-reduced-motion
  const clockEl = document.getElementById('mockup-clock');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (clockEl && !reducedMotion) {
    let seconds = 42 * 60 + 18;
    window.setInterval(() => {
      seconds += 1;
      const mins = String(Math.floor(seconds / 60)).padStart(2, '0');
      const secs = String(seconds % 60).padStart(2, '0');
      clockEl.textContent = `${mins}:${secs}`;
    }, 1000);
  }
})();
