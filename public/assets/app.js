document.addEventListener('click', (e)=>{
  const el = e.target.closest('[data-confirm]');
  if(!el) return;
  if(el.matches('form')) return;
  const msg = el.getAttribute('data-confirm') || 'Are you sure?';
  if(!confirm(msg)) e.preventDefault();
});

document.addEventListener('submit', (e)=>{
  const form = e.target.closest('form[data-confirm]');
  if(!form) return;
  const msg = form.getAttribute('data-confirm') || 'Are you sure?';
  if(!confirm(msg)) e.preventDefault();
});

(function(){
  const tables = document.querySelectorAll('.table-wrap table.table');

  tables.forEach(function(table){
    const headers = Array.from(table.querySelectorAll('thead th')).map(function(th){
      return (th.textContent || '').replace(/\s+/g, ' ').trim();
    });

    if (!headers.length) {
      return;
    }

    table.classList.add('responsive-table');

    table.querySelectorAll('tbody tr').forEach(function(row){
      let columnIndex = 0;

      Array.from(row.children).forEach(function(cell){
        if (!(cell instanceof HTMLTableCellElement) || cell.tagName !== 'TD') {
          return;
        }

        const colspan = Math.max(parseInt(cell.getAttribute('colspan') || '1', 10) || 1, 1);

        if (!cell.hasAttribute('data-label') && !cell.hasAttribute('colspan')) {
          const label = headers[columnIndex] || '';
          if (label !== '') {
            cell.setAttribute('data-label', label);
          }
        }

        columnIndex += colspan;
      });
    });
  });
})();

(function(){
  const modalSelector = '.modal-overlay';
  const modalState = new WeakMap();
  const returnFocus = new WeakMap();

  function isModalOpen(modal){
    return !!modal && (modal.classList.contains('is-open') || modal.classList.contains('open'));
  }

  function getOpenModals(){
    return Array.from(document.querySelectorAll(modalSelector)).filter(isModalOpen);
  }

  function getTopModal(){
    const openModals = getOpenModals();
    return openModals.length ? openModals[openModals.length - 1] : null;
  }

  function getModalPanel(modal){
    return modal ? modal.querySelector('.modal') : null;
  }

  function isStaticModal(modal){
    return !!modal && modal.getAttribute('data-modal-static') !== 'false';
  }

  function bumpStaticModal(modal){
    const panel = getModalPanel(modal);
    if(!panel) return;
    panel.classList.remove('modal-static-bump');
    void panel.offsetWidth;
    panel.classList.add('modal-static-bump');
    setTimeout(function(){
      panel.classList.remove('modal-static-bump');
    }, 220);
  }

  function getFocusableElements(modal){
    if(!modal) return [];
    return Array.from(modal.querySelectorAll(
      'a[href], area[href], input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), button:not([disabled]), iframe, object, embed, [contenteditable], [tabindex]:not([tabindex="-1"])'
    )).filter(function(el){
      return el.offsetParent !== null || el === document.activeElement;
    });
  }

  function focusModal(modal){
    if(!isModalOpen(modal)) return;
    const preferred = modal.querySelector('[autofocus]');
    const focusTarget = preferred || getFocusableElements(modal)[0] || getModalPanel(modal) || modal;
    if(focusTarget && typeof focusTarget.focus === 'function'){
      setTimeout(function(){
        focusTarget.focus({ preventScroll: true });
      }, 0);
    }
  }

  function syncBodyScroll(){
    document.body.classList.toggle('modal-open', getOpenModals().length > 0);
  }

  function handleModalStateChange(modal){
    if(!modal || !modal.matches(modalSelector)) return;

    const wasOpen = modalState.get(modal) === true;
    const isOpen = isModalOpen(modal);
    modalState.set(modal, isOpen);
    const nextAriaHidden = isOpen ? 'false' : 'true';
    if(modal.getAttribute('aria-hidden') !== nextAriaHidden){
      modal.setAttribute('aria-hidden', nextAriaHidden);
    }

    const panel = getModalPanel(modal);
    if(panel && !panel.hasAttribute('tabindex')){
      panel.setAttribute('tabindex', '-1');
    }

    if(isOpen && !wasOpen){
      if(!returnFocus.has(modal) && document.activeElement && !modal.contains(document.activeElement)){
        returnFocus.set(modal, document.activeElement);
      }
      focusModal(modal);
    }

    if(!isOpen && wasOpen){
      const trigger = returnFocus.get(modal);
      if(trigger && document.contains(trigger) && typeof trigger.focus === 'function'){
        setTimeout(function(){
          trigger.focus({ preventScroll: true });
        }, 0);
      }
      returnFocus.delete(modal);
    }

    syncBodyScroll();
  }

  function initModal(modal){
    if(!modal || !modal.matches(modalSelector)) return;
    modalState.set(modal, isModalOpen(modal));
    const panel = getModalPanel(modal);
    if(panel && !panel.hasAttribute('tabindex')){
      panel.setAttribute('tabindex', '-1');
    }
    handleModalStateChange(modal);
  }

  function openModal(modal, trigger){
    if(!modal || !modal.matches(modalSelector)) return;
    if(trigger){
      returnFocus.set(modal, trigger);
    }
    modal.classList.add('is-open');
    modal.setAttribute('aria-hidden', 'false');
    handleModalStateChange(modal);
  }

  function closeModal(modal){
    if(!modal || !modal.matches(modalSelector)) return;
    modal.classList.remove('is-open', 'open');
    modal.setAttribute('aria-hidden', 'true');
    handleModalStateChange(modal);
  }

  document.querySelectorAll(modalSelector).forEach(initModal);
  syncBodyScroll();

  document.addEventListener('click', function(e){
    const overlay = e.target.closest(modalSelector);
    if(overlay && e.target === overlay && isModalOpen(overlay) && isStaticModal(overlay)){
      e.preventDefault();
      e.stopPropagation();
      bumpStaticModal(overlay);
    }
  }, true);

  document.addEventListener('keydown', function(e){
    if(e.key !== 'Escape') return;
    const modal = getTopModal();
    if(!modal || !isStaticModal(modal)) return;
    e.preventDefault();
    e.stopPropagation();
    bumpStaticModal(modal);
  }, true);

  document.addEventListener('click', function(e){
    const openBtn = e.target.closest('[data-open-modal]');
    if(openBtn){
      const modal = document.getElementById(openBtn.getAttribute('data-open-modal') || '');
      if(modal){
        openModal(modal, openBtn);
      }
      return;
    }

    const closeBtn = e.target.closest('[data-close-modal]');
    if(closeBtn){
      const modal = closeBtn.closest(modalSelector);
      if(modal){
        closeModal(modal);
      }
      return;
    }

    const overlay = e.target.closest(modalSelector);
    if(overlay && e.target === overlay){
      if(!isStaticModal(overlay)){
        closeModal(overlay);
      } else {
        handleModalStateChange(overlay);
      }
    }
  });

  document.addEventListener('keydown', function(e){
    if(e.key === 'Escape'){
      const modal = getTopModal();
      if(!modal || isStaticModal(modal)) return;
      e.preventDefault();
      closeModal(modal);
      return;
    }

    if(e.key !== 'Tab') return;
    const modal = getTopModal();
    if(!modal) return;

    const focusable = getFocusableElements(modal);
    if(!focusable.length){
      const panel = getModalPanel(modal) || modal;
      if(panel && typeof panel.focus === 'function'){
        e.preventDefault();
        panel.focus({ preventScroll: true });
      }
      return;
    }

    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    const active = document.activeElement;

    if(e.shiftKey){
      if(active === first || !modal.contains(active)){
        e.preventDefault();
        last.focus({ preventScroll: true });
      }
      return;
    }

    if(active === last){
      e.preventDefault();
      first.focus({ preventScroll: true });
    }
  });

  const observer = new MutationObserver(function(mutations){
    mutations.forEach(function(mutation){
      const target = mutation.target;
      if(target instanceof HTMLElement && target.matches(modalSelector)){
        handleModalStateChange(target);
      }
    });
  });

  if(document.body){
    observer.observe(document.body, {
      subtree: true,
      childList: true,
      attributes: true,
      attributeFilter: ['class']
    });
  }
})();
