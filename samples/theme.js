(() => {
    'use strict';
    // v5: 黒＋金に統一。配色切替は廃止し、常にダークで表示する。
    // 以前保存された白寄りの設定があっても、ダークに戻す。
    const storageKey = 'qualificationQuestColorMode';
    function applyDark() {
        document.body.dataset.colorMode = 'dark';
        try { localStorage.setItem(storageKey, 'dark'); } catch (_) {}
    }
    applyDark();
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-color-mode-toggle]');
        if (!button) return;
        applyDark();
    });
})();
