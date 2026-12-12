document.addEventListener('DOMContentLoaded', function () {
  const totalInput = document.getElementById('ag-total');
  const dpInput = document.getElementById('ag-dp');
  const remInput = document.getElementById('ag-rem');
  const dpHint = document.getElementById('ag-dp-hint');

  if (!totalInput || !dpInput || !remInput) return;

  function updateCalculation() {
    const total = parseFloat(totalInput.value) || 0;
    const dp = parseFloat(dpInput.value) || 0;
    const remaining = Math.max(0, total - dp);
    const maxDp = Math.floor(total * 0.5);
    const isOverLimit = total > 0 && dp > maxDp;

    remInput.value = 'Rp' + remaining.toLocaleString('id-ID');
    dpInput.max = maxDp > 0 ? String(maxDp) : '';
    dpInput.classList.toggle('is-error', isOverLimit);

    if (dpHint) {
      if (isOverLimit) {
        dpHint.className = 'form-error';
        dpHint.textContent = 'Besaran DP melebihi 50% dari harga total (maks. Rp' + maxDp.toLocaleString('id-ID') + ').';
      } else {
        dpHint.className = 'form-hint';
        dpHint.textContent = maxDp > 0
          ? 'Maksimal 50% dari total (Rp' + maxDp.toLocaleString('id-ID') + ').'
          : 'Maksimal 50% dari harga total.';
      }
    }
  }

  totalInput.addEventListener('input', updateCalculation);
  dpInput.addEventListener('input', updateCalculation);

  updateCalculation();
});