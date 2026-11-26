/* Только для прототипа: формы никуда не отправляются */
(function () {
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || form.hasAttribute('data-proto-skip')) return;
    e.preventDefault();
    var box = document.createElement('div');
    box.className = 'notice notice--ok';
    box.setAttribute('role', 'status');
    box.textContent = form.dataset.success || 'Спасибо! Заявка отправлена, менеджер свяжется с вами в течение рабочего дня.';
    form.replaceWith(box);
    if (window.tropaGoal) window.tropaGoal('lead_sent');
  });
})();
