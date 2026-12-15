(function () {
  'use strict';
  var form = document.querySelector('.dvx-evidence-form');
  var kind = form ? form.querySelector('[data-evidence-kind]') : null;
  function fields() {
    if (!form) return;
    form.querySelectorAll('[data-evidence-for]').forEach(function (label) {
      var show = label.dataset.evidenceFor.split(' ').includes(kind.value);
      label.hidden = !show; label.querySelectorAll('input,select').forEach(function (input) { input.disabled = !show; });
    });
    var select = form.querySelector('[data-evidence-category]'); select.replaceChildren();
    var categories = { healing: { auto:'Automated fix', manual:'Manual fix' }, refactor: {legacy:'Legacy code removed',modularized:'Components modularized',upgraded:'Stack upgraded'}, deployment:{production:'Production',staging:'Staging',development:'Development'} };
    Object.entries(categories[kind.value] || {}).forEach(function (entry) { select.add(new Option(entry[1],entry[0])); });
  }
  if (kind) kind.addEventListener('change', fields); fields();
  document.addEventListener('click', function (event) {
    var button=event.target.closest('[data-control-record]'); if (!button || !form) return;
    form.elements.record_key.value=button.dataset.controlRecord;
    form.elements.title.value=button.dataset.controlTitle;
    document.getElementById('record-evidence').open=true;
    form.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'auto':'smooth'});
    form.elements.owner.focus();
  });
  var filter=document.querySelector('[data-control-search]');
  function applyFilter(){
    if (!filter) return;
    document.querySelectorAll('[data-control-row]').forEach(function(row){ row.hidden=!row.textContent.toLowerCase().includes(filter.value.toLowerCase()); });
  }
  if (filter) filter.addEventListener('input',applyFilter);
  document.querySelector('.dvx-body').addEventListener('workspace:updated',applyFilter);
})();
