(function () {
  var stage = document.getElementById('fh-error-stage');
  var mascot = document.getElementById('fh-mascot-anim');
  var mascotImg = document.getElementById('fh-mascot-img');

  if (mascotImg) {
    mascotImg.addEventListener('error', function () {
      mascotImg.style.display = 'none';
      if (mascotImg.nextElementSibling) {
        mascotImg.nextElementSibling.style.display = 'inline';
      }
    });
  }

  document.querySelectorAll('[data-fh-back]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (window.history.length > 1) {
        window.history.back();
      } else {
        window.location.href = btn.getAttribute('data-fh-back') || '/';
      }
    });
  });

  if (!stage || !mascot) return;

  function replayAnimation() {
    mascot.classList.remove('is-entering', 'is-replaying');
    mascot.style.animation = 'none';
    void mascot.offsetWidth;
    mascot.style.animation = '';
    mascot.classList.add('is-replaying');
  }

  mascot.addEventListener('animationend', function (event) {
    if (
      event.animationName === 'fhMascotNope' ||
      event.animationName === 'fhMascotWobble'
    ) {
      mascot.classList.remove('is-entering', 'is-replaying');
    } else if (
      event.animationName === 'fhMascotHopLook' ||
      event.animationName === 'fhMascotHopTilt'
    ) {
      mascot.classList.remove('is-replaying');
    }
  });

  stage.addEventListener('click', replayAnimation);
  stage.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' || event.key === ' ') {
      event.preventDefault();
      replayAnimation();
    }
  });
})();