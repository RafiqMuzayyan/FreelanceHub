document.addEventListener('DOMContentLoaded', function () {
  const zones = document.querySelectorAll('[data-dropzone]');

  zones.forEach(function (zone) {
    const input = zone.querySelector('[data-dropzone-input]');
    const statusText = zone.querySelector('[data-dropzone-status]');
    if (!input || !statusText) return;

    const defaultText = statusText.textContent;

    function formatSize(bytes) {
      if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
      if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
      return bytes + ' B';
    }

    function updateStatus(files) {
      if (files && files.length > 0) {
        const file = files[0];
        statusText.innerHTML = '';
        const strong = document.createElement('strong');
        strong.textContent = 'File terpilih: ' + file.name + ' (' + formatSize(file.size) + ')';
        statusText.appendChild(strong);
      } else {
        statusText.textContent = defaultText;
      }
    }

    function setDragging(isDragging) {
      zone.style.borderColor = isDragging ? 'var(--color-primary, #3f4e37)' : '';
      zone.style.backgroundColor = isDragging ? 'rgba(63, 78, 55, 0.05)' : '';
    }

    // Klik di mana saja pada kotak dropzone untuk membuka file picker
    zone.addEventListener('click', function (e) {
      if (e.target !== input) {
        input.click();
      }
    });

    // Dukung tekan Enter / Spasi untuk aksesibilitas
    zone.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        input.click();
      }
    });

    input.addEventListener('change', function () {
      updateStatus(input.files);
    });

    ['dragenter', 'dragover'].forEach(function (eventName) {
      zone.addEventListener(eventName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        setDragging(true);
      });
    });

    ['dragleave', 'drop'].forEach(function (eventName) {
      zone.addEventListener(eventName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        setDragging(false);
      });
    });

    zone.addEventListener('drop', function (e) {
      const droppedFiles = e.dataTransfer && e.dataTransfer.files;
      if (!droppedFiles || droppedFiles.length === 0) return;

      const dt = new DataTransfer();
      dt.items.add(droppedFiles[0]);
      input.files = dt.files;
      updateStatus(input.files);
    });
  });
});